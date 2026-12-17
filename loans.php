<?php
require_once 'config/db.php';
include 'includes/header.php';

$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'issue_loan') {
            $loanId     = trim($_POST['LoanID']);
            $loanDate   = $_POST['LoanDate'];
            $borrowerId = $_POST['BorrowerID'];
            $officerId  = $_POST['OfficerID'];
            $equipIds   = $_POST['EquipmentIDs'] ?? [];

            if (empty($equipIds)) {
                throw new Exception("Please select at least one equipment item.");
            }

            // Transaction + Row-Level Locking to prevent double active loans
            $pdo->beginTransaction();

            $stmtLoan = $pdo->prepare("INSERT INTO LOAN (LoanID, LoanDate, BorrowerID, OfficerID) VALUES (?, ?, ?, ?)");
            $stmtLoan->execute([$loanId, $loanDate, $borrowerId, $officerId]);

            $stmtLock = $pdo->prepare("
                SELECT e.EquipmentID, e.Model, e.AvailabilityStatus, et.StandardLoanDays
                FROM EQUIPMENT e
                JOIN EQUIPMENT_TYPE et ON e.TypeID = et.TypeID
                WHERE e.EquipmentID = ?
                FOR UPDATE
            ");
            $stmtItem = $pdo->prepare("INSERT INTO LOAN_ITEM (LoanID, EquipmentID, DueDate) VALUES (?, ?, DATE_ADD(?, INTERVAL ? DAY))");
            $stmtUpd  = $pdo->prepare("UPDATE EQUIPMENT SET AvailabilityStatus = 'On Loan' WHERE EquipmentID = ?");

            foreach ($equipIds as $eqId) {
                $stmtLock->execute([$eqId]);
                $eq = $stmtLock->fetch();
                if (!$eq || $eq['AvailabilityStatus'] !== 'Available') {
                    throw new Exception("Item $eqId is not available (Status: " . ($eq['AvailabilityStatus'] ?? 'Unknown') . "). Transaction rolled back.");
                }
                $stmtItem->execute([$loanId, $eqId, $loanDate, (int)$eq['StandardLoanDays']]);
                $stmtUpd->execute([$eqId]);
            }

            $pdo->commit();
            $msg = "Loan $loanId issued successfully with " . count($equipIds) . " item(s).";

        } elseif ($action === 'return_item') {
            $loanId    = $_POST['LoanID'];
            $equipId   = $_POST['EquipmentID'];
            $retDate   = $_POST['ReturnDate'];
            $retCond   = $_POST['ReturnCondition'];

            $pdo->beginTransaction();
            $stmtRet = $pdo->prepare("UPDATE LOAN_ITEM SET ReturnDate = ?, ReturnCondition = ? WHERE LoanID = ? AND EquipmentID = ? AND ReturnDate IS NULL");
            $stmtRet->execute([$retDate, $retCond, $loanId, $equipId]);

            $newAvail = ($retCond === 'Damaged') ? 'Maintenance' : 'Available';
            $stmtEq  = $pdo->prepare("UPDATE EQUIPMENT SET ConditionStatus = ?, AvailabilityStatus = ? WHERE EquipmentID = ?");
            $stmtEq->execute([$retCond, $newAvail, $equipId]);

            $pdo->commit();
            $msg = "Item $equipId from Loan $loanId returned separately.";
        }
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $err = $e->getMessage();
    }
}

$borrowers = $pdo->query("SELECT BorrowerID, BorrowerName, BorrowerType FROM BORROWER ORDER BY BorrowerName")->fetchAll();
$officers  = $pdo->query("SELECT OfficerID, OfficerName FROM OFFICER ORDER BY OfficerName")->fetchAll();
$availItems = $pdo->query("
    SELECT e.EquipmentID, e.Model, et.TypeName, et.StandardLoanDays
    FROM EQUIPMENT e
    JOIN EQUIPMENT_TYPE et ON e.TypeID = et.TypeID
    WHERE e.AvailabilityStatus = 'Available'
    ORDER BY e.EquipmentID
")->fetchAll();

$loanRecords = $pdo->query("
    SELECT l.LoanID, l.LoanDate, b.BorrowerName, b.BorrowerType, o.OfficerName,
           li.EquipmentID, e.Model, li.DueDate, li.ReturnDate, li.ReturnCondition
    FROM LOAN l
    JOIN BORROWER b ON l.BorrowerID = b.BorrowerID
    JOIN OFFICER o ON l.OfficerID = o.OfficerID
    JOIN LOAN_ITEM li ON l.LoanID = li.LoanID
    JOIN EQUIPMENT e ON li.EquipmentID = e.EquipmentID
    ORDER BY l.LoanDate DESC, l.LoanID DESC, li.EquipmentID
")->fetchAll();
?>

<div class="page-header">
    <h2>Equipment Loans &amp; Separate Returns</h2>
</div>

<?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger"><?= htmlspecialchars($err) ?></div><?php endif; ?>

<div class="card">
    <h3>Issue New Loan (Auto-calculates Due Date &amp; Locks Selected Equipment)</h3>
    <form method="post">
        <input type="hidden" name="action" value="issue_loan">
        <div class="form-grid">
            <div class="form-group">
                <label>Loan ID</label>
                <input type="text" name="LoanID" placeholder="e.g. L012" required>
            </div>
            <div class="form-group">
                <label>Loan Date</label>
                <input type="date" name="LoanDate" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="form-group">
                <label>Borrower</label>
                <select name="BorrowerID" required>
                    <?php foreach ($borrowers as $b): ?>
                        <option value="<?= htmlspecialchars($b['BorrowerID']) ?>">
                            <?= htmlspecialchars($b['BorrowerID'] . ' - ' . $b['BorrowerName'] . ' (' . $b['BorrowerType'] . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Processing Officer</label>
                <select name="OfficerID" required>
                    <?php foreach ($officers as $o): ?>
                        <option value="<?= htmlspecialchars($o['OfficerID']) ?>">
                            <?= htmlspecialchars($o['OfficerID'] . ' - ' . $o['OfficerName']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-group" style="margin-top:14px;">
            <label>Select Available Equipment Item(s) — Hold Ctrl/Cmd to select multiple</label>
            <select name="EquipmentIDs[]" multiple size="5" required>
                <?php foreach ($availItems as $a): ?>
                    <option value="<?= htmlspecialchars($a['EquipmentID']) ?>">
                        <?= htmlspecialchars($a['EquipmentID'] . ' | ' . $a['Model'] . ' (' . $a['TypeName'] . ', ' . $a['StandardLoanDays'] . ' days)') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div style="margin-top:14px;">
            <button type="submit" class="btn btn-primary">Issue Loan (Transaction + Row Lock)</button>
        </div>
    </form>
</div>

<div class="card">
    <h3>All Loan Records &amp; Item Details (Requirement 2b-iii)</h3>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Loan ID</th>
                    <th>Loan Date</th>
                    <th>Borrower</th>
                    <th>Officer</th>
                    <th>Equipment</th>
                    <th>Due Date</th>
                    <th>Return Date</th>
                    <th>Return Condition / Action</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($loanRecords as $r): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($r['LoanID']) ?></strong></td>
                    <td><?= htmlspecialchars($r['LoanDate']) ?></td>
                    <td><?= htmlspecialchars($r['BorrowerName']) ?></td>
                    <td><?= htmlspecialchars($r['OfficerName']) ?></td>
                    <td><strong><?= htmlspecialchars($r['EquipmentID']) ?></strong> - <?= htmlspecialchars($r['Model']) ?></td>
                    <td><?= htmlspecialchars($r['DueDate']) ?></td>
                    <td>
                        <?php if ($r['ReturnDate']): ?>
                            <span class="badge badge-available"><?= htmlspecialchars($r['ReturnDate']) ?></span>
                        <?php else: ?>
                            <span class="badge badge-onloan">Not Returned</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($r['ReturnDate']): ?>
                            <?= htmlspecialchars($r['ReturnCondition']) ?>
                        <?php else: ?>
                            <form method="post" style="display:inline-flex;gap:4px;align-items:center;">
                                <input type="hidden" name="action" value="return_item">
                                <input type="hidden" name="LoanID" value="<?= htmlspecialchars($r['LoanID']) ?>">
                                <input type="hidden" name="EquipmentID" value="<?= htmlspecialchars($r['EquipmentID']) ?>">
                                <input type="date" name="ReturnDate" value="<?= date('Y-m-d') ?>" style="padding:3px;font-size:0.78rem;">
                                <select name="ReturnCondition" style="padding:3px;font-size:0.78rem;">
                                    <option value="Good">Good</option>
                                    <option value="Fair">Fair</option>
                                    <option value="Damaged">Damaged</option>
                                </select>
                                <button type="submit" class="btn btn-primary btn-sm">Return</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
