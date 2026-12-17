<?php
require_once 'config/db.php';

// Creative Feature: CSV Export for Overdue or Summary Report
if (isset($_GET['export']) && $_GET['export'] === 'overdue') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=unimas_overdue_report.csv');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['LoanID', 'BorrowerName', 'Email', 'Phone', 'EquipmentID', 'Model', 'DueDate', 'DaysOverdue']);
    $rows = $pdo->query("
        SELECT l.LoanID, b.BorrowerName, b.BorrowerEmail, b.BorrowerPhone,
               li.EquipmentID, e.Model, li.DueDate, DATEDIFF(CURDATE(), li.DueDate) AS DaysOverdue
        FROM LOAN_ITEM li
        JOIN LOAN l ON li.LoanID = l.LoanID
        JOIN BORROWER b ON l.BorrowerID = b.BorrowerID
        JOIN EQUIPMENT e ON li.EquipmentID = e.EquipmentID
        WHERE li.ReturnDate IS NULL AND li.DueDate < CURDATE()
        ORDER BY DaysOverdue DESC
    ")->fetchAll(PDO::FETCH_NUM);
    foreach ($rows as $row) fputcsv($out, $row);
    fclose($out);
    exit;
}

include 'includes/header.php';

$startYear = isset($_GET['start_year']) ? (int)$_GET['start_year'] : 2025;
$endYear   = isset($_GET['end_year'])   ? (int)$_GET['end_year']   : 2026;

// Read-only REPEATABLE READ snapshot ensures overdue, quarterly, and annual figures are mutually consistent
[$overdueItems, $quarterlyReport, $annualReport] = withRepeatableRead($pdo, function (PDO $pdo) use ($startYear, $endYear) {
    // 2(b)(iv) Overdue Equipment Items
    $overdueItems = $pdo->query("
        SELECT l.LoanID, b.BorrowerName, b.BorrowerEmail, b.BorrowerPhone,
               li.EquipmentID, e.Model, li.DueDate,
               DATEDIFF(CURDATE(), li.DueDate) AS DaysOverdue
        FROM LOAN_ITEM li
        JOIN LOAN l ON li.LoanID = l.LoanID
        JOIN BORROWER b ON l.BorrowerID = b.BorrowerID
        JOIN EQUIPMENT e ON li.EquipmentID = e.EquipmentID
        WHERE li.ReturnDate IS NULL AND li.DueDate < CURDATE()
        ORDER BY DaysOverdue DESC
    ")->fetchAll();

    // 2(b)(v) Quarterly Loans within selected year range
    $stmtQuarter = $pdo->prepare("
        SELECT YEAR(l.LoanDate) AS LoanYear,
               CONCAT('Q', QUARTER(l.LoanDate)) AS LoanQuarter,
               et.TypeName, b.BorrowerType,
               COUNT(DISTINCT l.LoanID) AS TotalLoans,
               COUNT(li.EquipmentID) AS TotalItemsIssued
        FROM LOAN l
        JOIN BORROWER b ON l.BorrowerID = b.BorrowerID
        JOIN LOAN_ITEM li ON l.LoanID = li.LoanID
        JOIN EQUIPMENT e ON li.EquipmentID = e.EquipmentID
        JOIN EQUIPMENT_TYPE et ON e.TypeID = et.TypeID
        WHERE YEAR(l.LoanDate) BETWEEN ? AND ?
        GROUP BY YEAR(l.LoanDate), CONCAT('Q', QUARTER(l.LoanDate)), et.TypeName, b.BorrowerType
        ORDER BY LoanYear DESC, LoanQuarter DESC, et.TypeName, b.BorrowerType
    ");
    $stmtQuarter->execute([$startYear, $endYear]);
    $quarterlyReport = $stmtQuarter->fetchAll();

    // 2(b)(v) Annual Loans within selected year range
    $stmtAnnual = $pdo->prepare("
        SELECT YEAR(l.LoanDate) AS LoanYear,
               et.TypeName, b.BorrowerType,
               COUNT(DISTINCT l.LoanID) AS TotalLoans,
               COUNT(li.EquipmentID) AS TotalItemsIssued
        FROM LOAN l
        JOIN BORROWER b ON l.BorrowerID = b.BorrowerID
        JOIN LOAN_ITEM li ON l.LoanID = li.LoanID
        JOIN EQUIPMENT e ON li.EquipmentID = e.EquipmentID
        JOIN EQUIPMENT_TYPE et ON e.TypeID = et.TypeID
        WHERE YEAR(l.LoanDate) BETWEEN ? AND ?
        GROUP BY YEAR(l.LoanDate), et.TypeName, b.BorrowerType
        ORDER BY LoanYear DESC, et.TypeName, b.BorrowerType
    ");
    $stmtAnnual->execute([$startYear, $endYear]);
    $annualReport = $stmtAnnual->fetchAll();

    return [$overdueItems, $quarterlyReport, $annualReport];
}, true);
?>

<div class="page-header">
    <h2>Analytics &amp; Compliance Reports</h2>
    <a href="reports.php?export=overdue" class="btn btn-gold">Export Overdue CSV</a>
</div>

<div class="card" id="overdue">
    <h3>Overdue Equipment Items (Requirement 2b-iv)</h3>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Loan ID</th>
                    <th>Borrower Name</th>
                    <th>Contact Details</th>
                    <th>Equipment ID</th>
                    <th>Model</th>
                    <th>Due Date</th>
                    <th>Days Overdue</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($overdueItems)): ?>
                <tr><td colspan="7" style="text-align:center;color:var(--muted);">No overdue items found.</td></tr>
            <?php else: ?>
                <?php foreach ($overdueItems as $ov): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($ov['LoanID']) ?></strong></td>
                        <td><?= htmlspecialchars($ov['BorrowerName']) ?></td>
                        <td>
                            <?= htmlspecialchars($ov['BorrowerEmail']) ?><br>
                            <small style="color:var(--muted)"><?= htmlspecialchars($ov['BorrowerPhone']) ?></small>
                        </td>
                        <td><strong><?= htmlspecialchars($ov['EquipmentID']) ?></strong></td>
                        <td><?= htmlspecialchars($ov['Model']) ?></td>
                        <td><?= htmlspecialchars($ov['DueDate']) ?></td>
                        <td><span class="badge badge-maintenance"><?= (int)$ov['DaysOverdue'] ?> day(s)</span></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <h3>Quarterly &amp; Annual Loan Summary (Requirement 2b-v)</h3>
    <form method="get" style="display:flex;gap:12px;align-items:flex-end;margin-bottom:18px;flex-wrap:wrap;">
        <div class="form-group">
            <label>From Year</label>
            <input type="number" name="start_year" value="<?= $startYear ?>" min="2020" max="2030">
        </div>
        <div class="form-group">
            <label>To Year</label>
            <input type="number" name="end_year" value="<?= $endYear ?>" min="2020" max="2030">
        </div>
        <button type="submit" class="btn btn-primary">Filter Range</button>
    </form>

    <h4 style="margin-bottom:10px;color:var(--unimas-blue);">Quarterly Breakdown</h4>
    <div class="table-wrap" style="margin-bottom:22px;">
        <table>
            <thead>
                <tr>
                    <th>Year</th>
                    <th>Quarter</th>
                    <th>Equipment Type</th>
                    <th>Borrower Type</th>
                    <th>Total Loans</th>
                    <th>Equipment Items Issued</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($quarterlyReport as $q): ?>
                <tr>
                    <td><?= (int)$q['LoanYear'] ?></td>
                    <td><strong><?= htmlspecialchars($q['LoanQuarter']) ?></strong></td>
                    <td><?= htmlspecialchars($q['TypeName']) ?></td>
                    <td><span class="badge badge-<?= strtolower($q['BorrowerType']) ?>"><?= htmlspecialchars($q['BorrowerType']) ?></span></td>
                    <td><?= (int)$q['TotalLoans'] ?></td>
                    <td><strong><?= (int)$q['TotalItemsIssued'] ?></strong></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <h4 style="margin-bottom:10px;color:var(--unimas-blue);">Annual Breakdown</h4>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Year</th>
                    <th>Equipment Type</th>
                    <th>Borrower Type</th>
                    <th>Total Loans</th>
                    <th>Equipment Items Issued</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($annualReport as $a): ?>
                <tr>
                    <td><strong><?= (int)$a['LoanYear'] ?></strong></td>
                    <td><?= htmlspecialchars($a['TypeName']) ?></td>
                    <td><span class="badge badge-<?= strtolower($a['BorrowerType']) ?>"><?= htmlspecialchars($a['BorrowerType']) ?></span></td>
                    <td><?= (int)$a['TotalLoans'] ?></td>
                    <td><strong><?= (int)$a['TotalItemsIssued'] ?></strong></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
