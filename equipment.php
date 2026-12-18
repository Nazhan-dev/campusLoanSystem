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
                $stmt = $pdo->prepare("INSERT INTO EQUIPMENT (EquipmentID, SerialNumber, Model, ConditionStatus, AvailabilityStatus, TypeID) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    trim($_POST['EquipmentID']),
                    trim($_POST['SerialNumber']),
                    trim($_POST['Model']),
                    $_POST['ConditionStatus'],
                    $_POST['AvailabilityStatus'],
                    $_POST['TypeID']
                ]);
            });
            $msg = "Equipment item added.";
        } elseif ($action === 'update') {
            $equipId = trim($_POST['EquipmentID']);
            withRepeatableRead($pdo, function (PDO $pdo) use ($equipId) {
                // Pessimistic row-level lock prevents lost updates against concurrent loan/return transactions
                $stmtLock = $pdo->prepare("SELECT AvailabilityStatus FROM EQUIPMENT WHERE EquipmentID = ? FOR UPDATE");
                $stmtLock->execute([$equipId]);
                if (!$stmtLock->fetch()) {
                    throw new Exception("Equipment item not found.");
                }
                // Updating EQUIPMENT fires trigger -> logs to EQUIPMENT_HIST
                $stmt = $pdo->prepare("UPDATE EQUIPMENT SET ConditionStatus = ?, AvailabilityStatus = ? WHERE EquipmentID = ?");
                $stmt->execute([$_POST['ConditionStatus'], $_POST['AvailabilityStatus'], $equipId]);
            });
            $msg = "Equipment updated (previous values automatically logged to EQUIPMENT_HIST).";
        } elseif ($action === 'delete') {
            $equipId = trim($_POST['EquipmentID']);
            withRepeatableRead($pdo, function (PDO $pdo) use ($equipId) {
                $stmtLock = $pdo->prepare("SELECT AvailabilityStatus FROM EQUIPMENT WHERE EquipmentID = ? FOR UPDATE");
                $stmtLock->execute([$equipId]);
                $eq = $stmtLock->fetch();
                if (!$eq) {
                    throw new Exception("Equipment item not found.");
                }
                if ($eq['AvailabilityStatus'] === 'On Loan') {
                    throw new Exception("Cannot delete equipment while it is currently On Loan.");
                }
                $stmt = $pdo->prepare("DELETE FROM EQUIPMENT WHERE EquipmentID = ?");
                $stmt->execute([$equipId]);
            });
            $msg = "Equipment deleted.";
        } elseif ($action === 'add_type') {
            withRepeatableRead($pdo, function (PDO $pdo) {
                $stmt = $pdo->prepare("INSERT INTO EQUIPMENT_TYPE (TypeID, TypeName, StandardLoanDays) VALUES (?, ?, ?)");
                $stmt->execute([
                    trim($_POST['TypeID']),
                    trim($_POST['TypeName']),
                    (int)$_POST['StandardLoanDays']
                ]);
            });
            $msg = "Equipment type added.";
        } elseif ($action === 'update_type') {
            $typeId = trim($_POST['TypeID']);
            withRepeatableRead($pdo, function (PDO $pdo) use ($typeId) {
                $stmtLock = $pdo->prepare("SELECT TypeID FROM EQUIPMENT_TYPE WHERE TypeID = ? FOR UPDATE");
                $stmtLock->execute([$typeId]);
                if (!$stmtLock->fetch()) {
                    throw new Exception("Equipment type not found.");
                }
                $stmt = $pdo->prepare("UPDATE EQUIPMENT_TYPE SET TypeName = ?, StandardLoanDays = ? WHERE TypeID = ?");
                $stmt->execute([
                    trim($_POST['TypeName']),
                    (int)$_POST['StandardLoanDays'],
                    $typeId
                ]);
            });
            $msg = "Equipment type updated.";
        } elseif ($action === 'delete_type') {
            $typeId = trim($_POST['TypeID']);
            withRepeatableRead($pdo, function (PDO $pdo) use ($typeId) {
                $stmtLock = $pdo->prepare("SELECT TypeID FROM EQUIPMENT_TYPE WHERE TypeID = ? FOR UPDATE");
                $stmtLock->execute([$typeId]);
                if (!$stmtLock->fetch()) {
                    throw new Exception("Equipment type not found.");
                }
                $stmt = $pdo->prepare("DELETE FROM EQUIPMENT_TYPE WHERE TypeID = ?");
                $stmt->execute([$typeId]);
            });
            $msg = "Equipment type deleted.";
        }
    } catch (Exception $e) {
        $err = "Operation failed: " . $e->getMessage();
    }
}

$types = $pdo->query("SELECT * FROM EQUIPMENT_TYPE ORDER BY TypeName")->fetchAll();
$items = $pdo->query("
    SELECT e.EquipmentID, e.SerialNumber, e.Model, e.ConditionStatus, e.AvailabilityStatus,
           et.TypeName, et.StandardLoanDays
    FROM EQUIPMENT e
    JOIN EQUIPMENT_TYPE et ON e.TypeID = et.TypeID
    ORDER BY e.EquipmentID
")->fetchAll();

$history = $pdo->query("
    SELECT h.*, et.TypeName
    FROM EQUIPMENT_HIST h
    JOIN EQUIPMENT_TYPE et ON h.PrevTypeID = et.TypeID
    ORDER BY h.ChangedAt DESC, h.HistID DESC
    LIMIT 15
")->fetchAll();
?>

<div class="page-header">
    <h2>Equipment Inventory &amp; Change History</h2>
</div>

<?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger"><?= htmlspecialchars($err) ?></div><?php endif; ?>

<div class="card">
    <h3>Add New Equipment Item</h3>
    <form method="post">
        <input type="hidden" name="action" value="add">
        <div class="form-grid">
            <div class="form-group">
                <label>Equipment ID</label>
                <input type="text" name="EquipmentID" placeholder="e.g. E012" required>
            </div>
            <div class="form-group">
                <label>Serial Number</label>
                <input type="text" name="SerialNumber" placeholder="e.g. SN-PLW-003" required>
            </div>
            <div class="form-group">
                <label>Model / Item Name</label>
                <input type="text" name="Model" placeholder="e.g. Ergonomic Bolster Pillow" required>
            </div>
            <div class="form-group">
                <label>Equipment Type</label>
                <select name="TypeID" required>
                    <?php foreach ($types as $t): ?>
                        <option value="<?= htmlspecialchars($t['TypeID']) ?>">
                            <?= htmlspecialchars($t['TypeName']) ?> (<?= (int)$t['StandardLoanDays'] ?> days)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Condition</label>
                <select name="ConditionStatus">
                    <option value="Good">Good</option>
                    <option value="Fair">Fair</option>
                    <option value="Poor">Poor</option>
                    <option value="Damaged">Damaged</option>
                </select>
            </div>
            <div class="form-group">
                <label>Availability</label>
                <select name="AvailabilityStatus">
                    <option value="Available">Available</option>
                    <option value="Under Maintenance">Under Maintenance</option>
                    <option value="Retired">Retired</option>
                </select>
            </div>
        </div>
        <div style="margin-top:14px;">
            <button type="submit" class="btn btn-primary">Add Equipment</button>
        </div>
    </form>
</div>

<div class="card">
    <h3>All Equipment Items (Requirement 2b-ii)</h3>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Serial No</th>
                    <th>Model</th>
                    <th>Type</th>
                    <th>Loan Days</th>
                    <th>Condition</th>
                    <th>Availability</th>
                    <th>Update Status / Delete</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($items as $it): ?>
                <?php
                    $badgeClass = 'badge-available';
                    if ($it['AvailabilityStatus'] === 'On Loan') $badgeClass = 'badge-onloan';
                    if ($it['AvailabilityStatus'] === 'Under Maintenance') $badgeClass = 'badge-maintenance';
                    if ($it['AvailabilityStatus'] === 'Retired') $badgeClass = 'badge-retired';
                ?>
                <tr>
                    <td><strong><?= htmlspecialchars($it['EquipmentID']) ?></strong></td>
                    <td><?= htmlspecialchars($it['SerialNumber']) ?></td>
                    <td><?= htmlspecialchars($it['Model']) ?></td>
                    <td><?= htmlspecialchars($it['TypeName']) ?></td>
                    <td><?= (int)$it['StandardLoanDays'] ?> days</td>
                    <td><?= htmlspecialchars($it['ConditionStatus']) ?></td>
                    <td><span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($it['AvailabilityStatus']) ?></span></td>
                    <td>
                        <form method="post" style="display:inline-flex;gap:4px;align-items:center;">
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="EquipmentID" value="<?= htmlspecialchars($it['EquipmentID']) ?>">
                            <select name="ConditionStatus" style="padding:4px;font-size:0.8rem;">
                                <?php foreach (['Good', 'Fair', 'Poor', 'Damaged'] as $c): ?>
                                    <option value="<?= $c ?>" <?= $it['ConditionStatus'] === $c ? 'selected' : '' ?>><?= $c ?></option>
                                <?php endforeach; ?>
                            </select>
                            <select name="AvailabilityStatus" style="padding:4px;font-size:0.8rem;">
                                <?php foreach (['Available', 'On Loan', 'Under Maintenance', 'Retired'] as $a): ?>
                                    <option value="<?= $a ?>" <?= $it['AvailabilityStatus'] === $a ? 'selected' : '' ?>><?= $a ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-gold btn-sm">Save</button>
                        </form>
                        <form method="post" style="display:inline;" onsubmit="return confirm('Delete <?= htmlspecialchars($it['EquipmentID']) ?>?');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="EquipmentID" value="<?= htmlspecialchars($it['EquipmentID']) ?>">
                            <button type="submit" class="btn btn-danger btn-sm">Del</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <h3>Equipment Types</h3>
    <form method="post" style="margin-bottom:16px;">
        <input type="hidden" name="action" value="add_type">
        <div class="form-grid">
            <div class="form-group">
                <label>Type ID</label>
                <input type="text" name="TypeID" placeholder="e.g. T012" required>
            </div>
            <div class="form-group">
                <label>Type Name</label>
                <input type="text" name="TypeName" placeholder="e.g. Audio Recorder" required>
            </div>
            <div class="form-group">
                <label>Standard Loan Days</label>
                <input type="number" name="StandardLoanDays" min="1" value="7" required>
            </div>
        </div>
        <div style="margin-top:12px;">
            <button type="submit" class="btn btn-primary">Add Equipment Type</button>
        </div>
    </form>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Type ID</th>
                    <th>Type Name</th>
                    <th>Standard Loan Days</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($types as $t): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($t['TypeID']) ?></strong></td>
                    <td><?= htmlspecialchars($t['TypeName']) ?></td>
                    <td><?= (int)$t['StandardLoanDays'] ?> days</td>
                    <td>
                        <form method="post" style="display:inline-flex;gap:4px;align-items:center;">
                            <input type="hidden" name="action" value="update_type">
                            <input type="hidden" name="TypeID" value="<?= htmlspecialchars($t['TypeID']) ?>">
                            <input type="text" name="TypeName" value="<?= htmlspecialchars($t['TypeName']) ?>" required style="padding:4px 6px;font-size:0.8rem;width:140px;">
                            <input type="number" name="StandardLoanDays" value="<?= (int)$t['StandardLoanDays'] ?>" min="1" required style="padding:4px 6px;font-size:0.8rem;width:70px;">
                            <button type="submit" class="btn btn-gold btn-sm">Save</button>
                        </form>
                        <form method="post" style="display:inline;" onsubmit="return confirm('Delete type <?= htmlspecialchars($t['TypeID']) ?>?');">
                            <input type="hidden" name="action" value="delete_type">
                            <input type="hidden" name="TypeID" value="<?= htmlspecialchars($t['TypeID']) ?>">
                            <button type="submit" class="btn btn-danger btn-sm">Del</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <h3>Equipment Change History (<code>EQUIPMENT_HIST</code> — Requirement 2a Time-Variant Data)</h3>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Hist ID</th>
                    <th>Equipment ID</th>
                    <th>Previous Model</th>
                    <th>Previous Type</th>
                    <th>Previous Condition</th>
                    <th>Previous Availability</th>
                    <th>Changed At</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($history as $h): ?>
                <tr>
                    <td><?= (int)$h['HistID'] ?></td>
                    <td><strong><?= htmlspecialchars($h['EquipmentID'] ?? 'Deleted') ?></strong></td>
                    <td><?= htmlspecialchars($h['PrevModel']) ?></td>
                    <td><?= htmlspecialchars($h['TypeName']) ?></td>
                    <td><?= htmlspecialchars($h['PrevConditionStatus']) ?></td>
                    <td><?= htmlspecialchars($h['PrevAvailabilityStatus']) ?></td>
                    <td><?= htmlspecialchars($h['ChangedAt']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
