<?php
require_once 'config/db.php';
include 'includes/header.php';

$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'add') {
            $stmt = $pdo->prepare("INSERT INTO OFFICER (OfficerID, OfficerName, OfficerEmail) VALUES (?, ?, ?)");
            $stmt->execute([trim($_POST['OfficerID']), trim($_POST['OfficerName']), trim($_POST['OfficerEmail'])]);
            $msg = "Officer added successfully.";
        } elseif ($action === 'update') {
            $stmt = $pdo->prepare("UPDATE OFFICER SET OfficerName = ?, OfficerEmail = ? WHERE OfficerID = ?");
            $stmt->execute([trim($_POST['OfficerName']), trim($_POST['OfficerEmail']), trim($_POST['OfficerID'])]);
            $msg = "Officer updated successfully.";
        } elseif ($action === 'delete') {
            $stmt = $pdo->prepare("DELETE FROM OFFICER WHERE OfficerID = ?");
            $stmt->execute([trim($_POST['OfficerID'])]);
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
?>

<div class="page-header">
    <h2>Loan Officers Management</h2>
</div>

<?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger"><?= htmlspecialchars($err) ?></div><?php endif; ?>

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
