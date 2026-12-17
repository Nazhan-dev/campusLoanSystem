<?php
require_once 'config/db.php';
include 'includes/header.php';

[$totalBorrowers, $totalEquip, $availEquip, $activeLoans, $overdueCount, $recentLoans] = withRepeatableRead($pdo, function (PDO $pdo) {
    $totalBorrowers = $pdo->query("SELECT COUNT(*) FROM BORROWER")->fetchColumn();
    $totalEquip     = $pdo->query("SELECT COUNT(*) FROM EQUIPMENT")->fetchColumn();
    $availEquip     = $pdo->query("SELECT COUNT(*) FROM EQUIPMENT WHERE AvailabilityStatus = 'Available'")->fetchColumn();
    $activeLoans    = $pdo->query("SELECT COUNT(*) FROM LOAN_ITEM WHERE ReturnDate IS NULL")->fetchColumn();
    $overdueCount   = $pdo->query("SELECT COUNT(*) FROM LOAN_ITEM WHERE ReturnDate IS NULL AND DueDate < CURDATE()")->fetchColumn();

    $recentLoans = $pdo->query("
        SELECT l.LoanID, l.LoanDate, b.BorrowerName, b.BorrowerType, o.OfficerName,
               COUNT(li.EquipmentID) AS ItemCount,
               SUM(CASE WHEN li.ReturnDate IS NULL THEN 1 ELSE 0 END) AS UnreturnedCount
        FROM LOAN l
        JOIN BORROWER b ON l.BorrowerID = b.BorrowerID
        JOIN OFFICER o ON l.OfficerID = o.OfficerID
        LEFT JOIN LOAN_ITEM li ON l.LoanID = li.LoanID
        GROUP BY l.LoanID, l.LoanDate, b.BorrowerName, b.BorrowerType, o.OfficerName
        ORDER BY l.LoanDate DESC, l.LoanID DESC
        LIMIT 6
    ")->fetchAll();

    return [$totalBorrowers, $totalEquip, $availEquip, $activeLoans, $overdueCount, $recentLoans];
}, true);
?>

<div class="page-header">
    <h2>Dashboard Overview</h2>
    <a href="loans.php" class="btn btn-primary">+ Issue New Loan</a>
</div>

<?php if ($overdueCount > 0): ?>
    <div class="alert alert-danger">
        <strong>Overdue Alert:</strong> There are currently <strong><?= (int)$overdueCount ?></strong> overdue equipment item(s).
        <a href="reports.php#overdue" style="color:inherit;font-weight:700;margin-left:8px;">View Overdue Report &rarr;</a>
    </div>
<?php endif; ?>

<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-label">Registered Borrowers</div>
        <div class="kpi-value"><?= (int)$totalBorrowers ?></div>
    </div>
    <div class="kpi-card gold">
        <div class="kpi-label">Available / Total Equipment</div>
        <div class="kpi-value"><?= (int)$availEquip ?> / <?= (int)$totalEquip ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Active Borrowed Items</div>
        <div class="kpi-value"><?= (int)$activeLoans ?></div>
    </div>
    <div class="kpi-card red">
        <div class="kpi-label">Overdue Items</div>
        <div class="kpi-value"><?= (int)$overdueCount ?></div>
    </div>
</div>

<div class="card">
    <h3>Recent Loan Transactions</h3>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Loan ID</th>
                    <th>Loan Date</th>
                    <th>Borrower</th>
                    <th>Type</th>
                    <th>Processed By</th>
                    <th>Items</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($recentLoans as $row): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($row['LoanID']) ?></strong></td>
                    <td><?= htmlspecialchars($row['LoanDate']) ?></td>
                    <td><?= htmlspecialchars($row['BorrowerName']) ?></td>
                    <td><span class="badge badge-<?= strtolower($row['BorrowerType']) ?>"><?= htmlspecialchars($row['BorrowerType']) ?></span></td>
                    <td><?= htmlspecialchars($row['OfficerName']) ?></td>
                    <td><?= (int)$row['ItemCount'] ?></td>
                    <td>
                        <?php if ($row['UnreturnedCount'] > 0): ?>
                            <span class="badge badge-onloan"><?= (int)$row['UnreturnedCount'] ?> Active</span>
                        <?php else: ?>
                            <span class="badge badge-available">Completed</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
