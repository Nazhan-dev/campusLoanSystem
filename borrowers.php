<?php
require_once 'config/db.php';
include 'includes/header.php';

$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'add') {
            withRepeatableRead($pdo, function (PDO $pdo) {
                $stmt = $pdo->prepare("INSERT INTO BORROWER (BorrowerID, BorrowerName, BorrowerEmail, BorrowerPhone, BorrowerType) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([
                    trim($_POST['BorrowerID']),
                    trim($_POST['BorrowerName']),
                    trim($_POST['BorrowerEmail']),
                    trim($_POST['BorrowerPhone']),
                    $_POST['BorrowerType']
                ]);
                if ($_POST['BorrowerType'] === 'Student') {
                    $stmt2 = $pdo->prepare("INSERT INTO STUDENT (BorrowerID, Programme, StudyYear) VALUES (?, ?, ?)");
                    $stmt2->execute([trim($_POST['BorrowerID']), trim($_POST['Programme']), (int)$_POST['StudyYear']]);
                } else {
                    $stmt2 = $pdo->prepare("INSERT INTO STAFF (BorrowerID, Department, OfficeExtension) VALUES (?, ?, ?)");
                    $stmt2->execute([trim($_POST['BorrowerID']), trim($_POST['Department']), trim($_POST['OfficeExtension'])]);
                }
            });
            $msg = "Borrower added successfully.";
        } elseif ($action === 'update') {
            $borrowerId = trim($_POST['BorrowerID']);
            withRepeatableRead($pdo, function (PDO $pdo) use ($borrowerId) {
                $stmtLock = $pdo->prepare("SELECT BorrowerID, BorrowerType FROM BORROWER WHERE BorrowerID = ? FOR UPDATE");
                $stmtLock->execute([$borrowerId]);
                $existing = $stmtLock->fetch();
                if (!$existing) {
                    throw new Exception("Borrower not found.");
                }
                $stmt = $pdo->prepare("UPDATE BORROWER SET BorrowerName = ?, BorrowerEmail = ?, BorrowerPhone = ? WHERE BorrowerID = ?");
                $stmt->execute([
                    trim($_POST['BorrowerName']),
                    trim($_POST['BorrowerEmail']),
                    trim($_POST['BorrowerPhone']),
                    $borrowerId
                ]);
                if ($existing['BorrowerType'] === 'Student') {
                    $stmt2 = $pdo->prepare("UPDATE STUDENT SET Programme = ?, StudyYear = ? WHERE BorrowerID = ?");
                    $stmt2->execute([trim($_POST['Programme']), (int)$_POST['StudyYear'], $borrowerId]);
                } else {
                    $stmt2 = $pdo->prepare("UPDATE STAFF SET Department = ?, OfficeExtension = ? WHERE BorrowerID = ?");
                    $stmt2->execute([trim($_POST['Department']), trim($_POST['OfficeExtension']), $borrowerId]);
                }
            });
            $msg = "Borrower updated successfully.";
        } elseif ($action === 'delete') {
            $borrowerId = trim($_POST['BorrowerID']);
            withRepeatableRead($pdo, function (PDO $pdo) use ($borrowerId) {
                $stmtLock = $pdo->prepare("SELECT BorrowerID FROM BORROWER WHERE BorrowerID = ? FOR UPDATE");
                $stmtLock->execute([$borrowerId]);
                if (!$stmtLock->fetch()) {
                    throw new Exception("Borrower not found.");
                }
                $stmt = $pdo->prepare("DELETE FROM BORROWER WHERE BorrowerID = ?");
                $stmt->execute([$borrowerId]);
            });
            $msg = "Borrower deleted successfully.";
        }
    } catch (Exception $e) {
        $err = "Operation failed: " . $e->getMessage();
    }
}

$filterType = $_GET['type'] ?? 'All';
$sql = "
    SELECT b.BorrowerID, b.BorrowerName, b.BorrowerEmail, b.BorrowerPhone, b.BorrowerType,
           s.Programme, s.StudyYear, st.Department, st.OfficeExtension,
           COUNT(DISTINCT l.LoanID) AS TotalLoans,
           SUM(CASE WHEN li.ReturnDate IS NULL AND li.EquipmentID IS NOT NULL THEN 1 ELSE 0 END) AS CurrentlyBorrowed
    FROM BORROWER b
    LEFT JOIN STUDENT s ON b.BorrowerID = s.BorrowerID
    LEFT JOIN STAFF st ON b.BorrowerID = st.BorrowerID
    LEFT JOIN LOAN l ON b.BorrowerID = l.BorrowerID
    LEFT JOIN LOAN_ITEM li ON l.LoanID = li.LoanID
";
if ($filterType === 'Student' || $filterType === 'Staff') {
    $sql .= " WHERE b.BorrowerType = " . $pdo->quote($filterType);
}
$sql .= "
    GROUP BY b.BorrowerID, b.BorrowerName, b.BorrowerEmail, b.BorrowerPhone, b.BorrowerType,
             s.Programme, s.StudyYear, st.Department, st.OfficeExtension
    ORDER BY b.BorrowerType, b.BorrowerID
";
$borrowers = $pdo->query($sql)->fetchAll();

$editBorrower = null;
if (isset($_GET['edit']) && trim($_GET['edit']) !== '') {
    $stmtEdit = $pdo->prepare("
        SELECT b.BorrowerID, b.BorrowerName, b.BorrowerEmail, b.BorrowerPhone, b.BorrowerType,
               s.Programme, s.StudyYear, st.Department, st.OfficeExtension
        FROM BORROWER b
        LEFT JOIN STUDENT s ON b.BorrowerID = s.BorrowerID
        LEFT JOIN STAFF st ON b.BorrowerID = st.BorrowerID
        WHERE b.BorrowerID = ?
    ");
    $stmtEdit->execute([trim($_GET['edit'])]);
    $editBorrower = $stmtEdit->fetch() ?: null;
}
?>

<div class="page-header">
    <h2>Borrowers Management &amp; Summary</h2>
    <div>
        <a href="borrowers.php?type=All" class="btn btn-sm <?= $filterType === 'All' ? 'btn-primary' : 'btn-gold' ?>">All</a>
        <a href="borrowers.php?type=Student" class="btn btn-sm <?= $filterType === 'Student' ? 'btn-primary' : 'btn-gold' ?>">Students</a>
        <a href="borrowers.php?type=Staff" class="btn btn-sm <?= $filterType === 'Staff' ? 'btn-primary' : 'btn-gold' ?>">Staff</a>
    </div>
</div>

<?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger"><?= htmlspecialchars($err) ?></div><?php endif; ?>

<?php if ($editBorrower): ?>
<div class="card">
    <h3>Edit Borrower — <?= htmlspecialchars($editBorrower['BorrowerID']) ?></h3>
    <form method="post">
        <input type="hidden" name="action" value="update">
        <div class="form-grid">
            <div class="form-group">
                <label>Borrower ID</label>
                <input type="text" name="BorrowerID" value="<?= htmlspecialchars($editBorrower['BorrowerID']) ?>" readonly>
            </div>
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="BorrowerName" value="<?= htmlspecialchars($editBorrower['BorrowerName']) ?>" required>
            </div>
            <div class="form-group">
                <label>UNIMAS Email</label>
                <input type="email" name="BorrowerEmail" value="<?= htmlspecialchars($editBorrower['BorrowerEmail']) ?>" required>
            </div>
            <div class="form-group">
                <label>Phone</label>
                <input type="text" name="BorrowerPhone" value="<?= htmlspecialchars($editBorrower['BorrowerPhone']) ?>" required>
            </div>
            <div class="form-group">
                <label>Borrower Type</label>
                <input type="text" value="<?= htmlspecialchars($editBorrower['BorrowerType']) ?>" readonly>
            </div>
            <?php if ($editBorrower['BorrowerType'] === 'Student'): ?>
                <div class="form-group">
                    <label>Programme (Student)</label>
                    <input type="text" name="Programme" value="<?= htmlspecialchars($editBorrower['Programme'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Study Year (1-6)</label>
                    <input type="number" name="StudyYear" min="1" max="6" value="<?= (int)($editBorrower['StudyYear'] ?? 1) ?>" required>
                </div>
            <?php else: ?>
                <div class="form-group">
                    <label>Faculty / Department (Staff)</label>
                    <input type="text" name="Department" value="<?= htmlspecialchars($editBorrower['Department'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Office Extension (Staff)</label>
                    <input type="text" name="OfficeExtension" value="<?= htmlspecialchars($editBorrower['OfficeExtension'] ?? '') ?>" required>
                </div>
            <?php endif; ?>
        </div>
        <div style="margin-top:14px;display:flex;gap:8px;">
            <button type="submit" class="btn btn-primary">Save Changes</button>
            <a href="borrowers.php" class="btn btn-gold">Cancel</a>
        </div>
    </form>
</div>
<?php else: ?>
<div class="card">
    <h3>Add New Borrower</h3>
    <form method="post">
        <input type="hidden" name="action" value="add">
        <div class="form-grid">
            <div class="form-group">
                <label>Borrower ID</label>
                <input type="text" name="BorrowerID" placeholder="e.g. B011" required>
            </div>
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="BorrowerName" placeholder="Full Name" required>
            </div>
            <div class="form-group">
                <label>UNIMAS Email</label>
                <input type="email" name="BorrowerEmail" placeholder="123456@siswa.unimas.my" required>
            </div>
            <div class="form-group">
                <label>Phone</label>
                <input type="text" name="BorrowerPhone" placeholder="0123456789" required>
            </div>
            <div class="form-group">
                <label>Borrower Type</label>
                <select name="BorrowerType" id="borrowerTypeSelect" onchange="toggleSubtype()" required>
                    <option value="Student">Student</option>
                    <option value="Staff">Staff</option>
                </select>
            </div>
            <div class="form-group subtype-student">
                <label>Programme (Student)</label>
                <input type="text" name="Programme" placeholder="e.g. Software Engineering">
            </div>
            <div class="form-group subtype-student">
                <label>Study Year (1-6)</label>
                <input type="number" name="StudyYear" min="1" max="6" value="2">
            </div>
            <div class="form-group subtype-staff" style="display:none;">
                <label>Faculty / Department (Staff)</label>
                <input type="text" name="Department" placeholder="e.g. Faculty Engineering">
            </div>
            <div class="form-group subtype-staff" style="display:none;">
                <label>Office Extension (Staff)</label>
                <input type="text" name="OfficeExtension" placeholder="e.g. 2106">
            </div>
        </div>
        <div style="margin-top:14px;">
            <button type="submit" class="btn btn-primary">Add Borrower</button>
        </div>
    </form>
</div>
<?php endif; ?>

<div class="card">
    <h3>Registered Borrowers (Grouped by Type — Requirement 2b-i)</h3>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Type</th>
                    <th>Borrower ID</th>
                    <th>Name</th>
                    <th>Email / Phone</th>
                    <th>Programme / Faculty</th>
                    <th>Total Loans</th>
                    <th>Currently Borrowed</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($borrowers as $b): ?>
                <tr>
                    <td><span class="badge badge-<?= strtolower($b['BorrowerType']) ?>"><?= htmlspecialchars($b['BorrowerType']) ?></span></td>
                    <td><strong><?= htmlspecialchars($b['BorrowerID']) ?></strong></td>
                    <td><?= htmlspecialchars($b['BorrowerName']) ?></td>
                    <td>
                        <?= htmlspecialchars($b['BorrowerEmail']) ?><br>
                        <small style="color:var(--muted)"><?= htmlspecialchars($b['BorrowerPhone']) ?></small>
                    </td>
                    <td>
                        <?php if ($b['BorrowerType'] === 'Student'): ?>
                            <?= htmlspecialchars($b['Programme'] ?? '-') ?> (Year <?= (int)($b['StudyYear'] ?? 0) ?>)
                        <?php else: ?>
                            <?= htmlspecialchars($b['Department'] ?? '-') ?> (Ext: <?= htmlspecialchars($b['OfficeExtension'] ?? '-') ?>)
                        <?php endif; ?>
                    </td>
                    <td><strong><?= (int)$b['TotalLoans'] ?></strong></td>
                    <td><strong><?= (int)$b['CurrentlyBorrowed'] ?></strong></td>
                    <td>
                        <a href="borrowers.php?edit=<?= urlencode($b['BorrowerID']) ?>" class="btn btn-gold btn-sm">Edit</a>
                        <form method="post" style="display:inline;" onsubmit="return confirm('Delete borrower <?= htmlspecialchars($b['BorrowerID']) ?>?');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="BorrowerID" value="<?= htmlspecialchars($b['BorrowerID']) ?>">
                            <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function toggleSubtype() {
    var type = document.getElementById('borrowerTypeSelect').value;
    document.querySelectorAll('.subtype-student').forEach(el => el.style.display = (type === 'Student') ? 'block' : 'none');
    document.querySelectorAll('.subtype-staff').forEach(el => el.style.display = (type === 'Staff') ? 'block' : 'none');
}
</script>

<?php include 'includes/footer.php'; ?>
