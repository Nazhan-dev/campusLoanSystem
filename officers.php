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
                $stmt = $pdo->prepare("INSERT INTO OFFICER (OfficerID, OfficerName, OfficerEmail) VALUES (?, ?, ?)");
                $stmt->execute([trim($_POST['OfficerID']), trim($_POST['OfficerName']), trim($_POST['OfficerEmail'])]);
            });
            $msg = "Officer added successfully.";
        } elseif ($action === 'update') {
            $officerId = trim($_POST['OfficerID']);
            withRepeatableRead($pdo, function (PDO $pdo) use ($officerId) {
                $stmtLock = $pdo->prepare("SELECT OfficerID FROM OFFICER WHERE OfficerID = ? FOR UPDATE");
                $stmtLock->execute([$officerId]);
                if (!$stmtLock->fetch()) {
                    throw new Exception("Officer not found.");
                }
                $stmt = $pdo->prepare("UPDATE OFFICER SET OfficerName = ?, OfficerEmail = ? WHERE OfficerID = ?");
                $stmt->execute([trim($_POST['OfficerName']), trim($_POST['OfficerEmail']), $officerId]);
            });
            $msg = "Officer updated successfully.";
        } elseif ($action === 'delete') {
            $officerId = trim($_POST['OfficerID']);
            withRepeatableRead($pdo, function (PDO $pdo) use ($officerId) {
                $stmtLock = $pdo->prepare("SELECT OfficerID FROM OFFICER WHERE OfficerID = ? FOR UPDATE");
                $stmtLock->execute([$officerId]);
                if (!$stmtLock->fetch()) {
                    throw new Exception("Officer not found.");
                }
                $stmt = $pdo->prepare("DELETE FROM OFFICER WHERE OfficerID = ?");
                $stmt->execute([$officerId]);
            });
            $msg = "Officer deleted successfully.";
        }
    } catch (Exception $e) {
        $err = "Operation failed: " . $e->getMessage();
    }
}

$officers = $pdo->query("
    SELECT o.*, COUNT(l.LoanID) AS HandledLoans
    FROM OFFICER o
    LEFT JOIN LOAN l ON o.OfficerID = l.OfficerID
    GROUP BY o.OfficerID, o.OfficerName, o.OfficerEmail
    ORDER BY o.OfficerID
")->fetchAll();

$editOfficer = null;
if (isset($_GET['edit']) && trim($_GET['edit']) !== '') {
    $stmtEdit = $pdo->prepare("SELECT OfficerID, OfficerName, OfficerEmail FROM OFFICER WHERE OfficerID = ?");
    $stmtEdit->execute([trim($_GET['edit'])]);
    $editOfficer = $stmtEdit->fetch() ?: null;
}
?>

<div class="page-header">
    <h2>Loan Officers Management</h2>
</div>

<?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger"><?= htmlspecialchars($err) ?></div><?php endif; ?>

<?php if ($editOfficer): ?>
<div class="card">
    <h3>Edit Officer — <?= htmlspecialchars($editOfficer['OfficerID']) ?></h3>
    <form method="post">
        <input type="hidden" name="action" value="update">
        <div class="form-grid">
            <div class="form-group">
                <label>Officer ID</label>
                <input type="text" name="OfficerID" value="<?= htmlspecialchars($editOfficer['OfficerID']) ?>" readonly>
            </div>
            <div class="form-group">
                <label>Officer Name</label>
                <input type="text" name="OfficerName" value="<?= htmlspecialchars($editOfficer['OfficerName']) ?>" required>
            </div>
            <div class="form-group">
                <label>UNIMAS Email</label>
                <input type="email" name="OfficerEmail" value="<?= htmlspecialchars($editOfficer['OfficerEmail']) ?>" required>
            </div>
        </div>
        <div style="margin-top:14px;display:flex;gap:8px;">
            <button type="submit" class="btn btn-primary">Save Changes</button>
            <a href="officers.php" class="btn btn-gold">Cancel</a>
        </div>
    </form>
</div>
<?php else: ?>
<div class="card">
    <h3>Add New Officer</h3>
    <form method="post">
        <input type="hidden" name="action" value="add">
        <div class="form-grid">
            <div class="form-group">
                <label>Officer ID</label>
                <input type="text" name="OfficerID" placeholder="e.g. OF006" required>
            </div>
            <div class="form-group">
                <label>Officer Name</label>
                <input type="text" name="OfficerName" placeholder="Full Name" required>
            </div>
            <div class="form-group">
                <label>UNIMAS Email</label>
                <input type="email" name="OfficerEmail" placeholder="name@unimas.my" required>
            </div>
        </div>
        <div style="margin-top:14px;">
            <button type="submit" class="btn btn-primary">Add Officer</button>
        </div>
    </form>
</div>
<?php endif; ?>

<div class="card">
    <h3>Registered Officers</h3>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Officer ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Loans Processed</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($officers as $o): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($o['OfficerID']) ?></strong></td>
                    <td><?= htmlspecialchars($o['OfficerName']) ?></td>
                    <td><?= htmlspecialchars($o['OfficerEmail']) ?></td>
                    <td><?= (int)$o['HandledLoans'] ?></td>
                    <td>
                        <a href="officers.php?edit=<?= urlencode($o['OfficerID']) ?>" class="btn btn-gold btn-sm">Edit</a>
                        <form method="post" style="display:inline;" onsubmit="return confirm('Delete officer <?= htmlspecialchars($o['OfficerID']) ?>?');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="OfficerID" value="<?= htmlspecialchars($o['OfficerID']) ?>">
                            <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
