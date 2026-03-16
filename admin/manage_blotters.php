<?php
session_start();
require_once '../config/database.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { header('Location: ../auth/login.php'); exit; }

$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_blotter'])) {
    $bid = (int)$_POST['blotter_id'];
    $status = $_POST['status'];
    $notes = trim($_POST['resolution_notes'] ?? '');
    $assigned = !empty($_POST['assigned_to']) ? (int)$_POST['assigned_to'] : null;
    $resolved = in_array($status, ['Resolved','Dismissed']) ? date('Y-m-d H:i:s') : null;
    $pdo->prepare("UPDATE blotters SET status=?, resolution_notes=?, assigned_to=?, resolved_at=? WHERE blotter_id=?")
        ->execute([$status, $notes, $assigned, $resolved, $bid]);
    $success = 'Blotter updated successfully.';
}

$filter = $_GET['status'] ?? '';
$sql = "SELECT b.*, o.name as officer_name FROM blotters b LEFT JOIN officials o ON b.assigned_to=o.official_id WHERE 1=1";
$params = [];
if ($filter) { $sql .= " AND b.status=?"; $params[] = $filter; }
$sql .= " ORDER BY b.filed_at DESC";
$stmt = $pdo->prepare($sql); $stmt->execute($params);
$blotters = $stmt->fetchAll();

$officials = $pdo->query("SELECT official_id, name, position FROM officials WHERE is_active=1 ORDER BY name")->fetchAll();

$page_title = 'Manage Blotters';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $page_title ?></title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:opsz,wght@9..40,400;9..40,500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../style.css">
</head>
<body>
<nav class="navbar">
    <div class="navbar-brand"><div class="brand-icon">🏛️</div><span>Barangay System</span></div>
    <div class="navbar-links">
        <a href="dashboard.php">Dashboard</a>
        <a href="manage_residents.php">Residents</a>
        <a href="manage_officials.php">Officials</a>
        <a href="manage_documents.php">Documents</a>
        <a href="manage_blotters.php" class="active">Blotters</a>
        <a href="manage_projects.php">Projects</a>
        <a href="manage_announcements.php">Announcements</a>
        <a href="../auth/logout.php" class="btn-logout">Logout</a>
    </div>
</nav>
<div class="dash-layout">
    <aside class="sidebar">
        <div class="sidebar-user">
            <div class="sidebar-avatar"><?= strtoupper(substr($_SESSION['name'],0,1)) ?></div>
            <div class="user-name"><?= htmlspecialchars($_SESSION['name']) ?></div>
            <div class="user-role">Administrator</div>
        </div>
        <nav class="sidebar-nav">
            <a href="dashboard.php"><span class="nav-icon">📊</span> Dashboard</a>
            <a href="manage_residents.php"><span class="nav-icon">👥</span> Residents</a>
            <a href="manage_officials.php"><span class="nav-icon">🏛️</span> Officials</a>
            <a href="manage_documents.php"><span class="nav-icon">📄</span> Documents</a>
            <a href="manage_blotters.php" class="active"><span class="nav-icon">📋</span> Blotters</a>
            <a href="manage_projects.php"><span class="nav-icon">🏗️</span> Projects</a>
            <a href="manage_announcements.php"><span class="nav-icon">📢</span> Announcements</a>
            <a href="../auth/logout.php"><span class="nav-icon">🚪</span> Logout</a>
        </nav>
    </aside>
    <main class="main-content">
        <div class="page-header">
            <h1>Blotter Records</h1>
            <p>Manage incident reports and complaints filed by residents.</p>
        </div>

        <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>

        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:20px;">
            <?php foreach ([''=>'All','Filed'=>'Filed','Under Investigation'=>'Under Investigation','Mediation'=>'Mediation','Resolved'=>'Resolved','Dismissed'=>'Dismissed'] as $val => $lbl): ?>
            <a href="?status=<?= urlencode($val) ?>" class="btn btn-sm <?= $filter===$val?'btn-primary':'btn-outline' ?>"><?= $lbl ?></a>
            <?php endforeach; ?>
        </div>

        <div class="card">
            <div class="table-wrap">
                <table>
                    <thead><tr><th>#</th><th>Complainant</th><th>Respondent</th><th>Type</th><th>Date</th><th>Assigned To</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                        <?php if (empty($blotters)): ?>
                        <tr><td colspan="8" class="text-center text-muted" style="padding:40px;">No blotter records found.</td></tr>
                        <?php else: foreach ($blotters as $b): ?>
                        <tr>
                            <td class="text-muted text-sm">#<?= $b['blotter_id'] ?></td>
                            <td><strong><?= htmlspecialchars($b['complainant_name']) ?></strong></td>
                            <td><?= htmlspecialchars($b['respondent_name']) ?></td>
                            <td class="text-sm"><?= $b['incident_type'] ?></td>
                            <td class="text-sm text-muted"><?= date('M j, Y', strtotime($b['incident_date'])) ?></td>
                            <td class="text-sm"><?= $b['officer_name'] ? htmlspecialchars($b['officer_name']) : '<span class="text-muted">Unassigned</span>' ?></td>
                            <td><span class="badge badge-<?= strtolower(str_replace(' ','',$b['status'])) ?>"><?= $b['status'] ?></span></td>
                            <td>
                                <button class="btn btn-sm btn-outline" onclick="openBlotterModal(<?= $b['blotter_id'] ?>,'<?= addslashes($b['status']) ?>','<?= addslashes($b['resolution_notes']??'') ?>',<?= $b['assigned_to']??'null' ?>)">Update</button>
                            </td>
                        </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<div id="blotter-modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:999;align-items:center;justify-content:center;">
    <div style="background:var(--white);border-radius:var(--radius-lg);padding:32px;width:100%;max-width:480px;box-shadow:var(--shadow-lg);">
        <h3 style="font-family:'Syne',sans-serif;margin-bottom:20px;">Update Blotter Record</h3>
        <form method="POST">
            <input type="hidden" name="blotter_id" id="bm-id">
            <div class="form-group">
                <label>Status</label>
                <select name="status" id="bm-status" class="form-control">
                    <option value="Filed">Filed</option>
                    <option value="Under Investigation">Under Investigation</option>
                    <option value="Mediation">Mediation</option>
                    <option value="Resolved">Resolved</option>
                    <option value="Referred to Court">Referred to Court</option>
                    <option value="Dismissed">Dismissed</option>
                </select>
            </div>
            <div class="form-group">
                <label>Assign to Official</label>
                <select name="assigned_to" id="bm-assigned" class="form-control">
                    <option value="">Unassigned</option>
                    <?php foreach ($officials as $off): ?>
                    <option value="<?= $off['official_id'] ?>"><?= htmlspecialchars($off['name']) ?> (<?= $off['position'] ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Resolution Notes</label>
                <textarea name="resolution_notes" id="bm-notes" class="form-control" rows="3" placeholder="Enter resolution details..."></textarea>
            </div>
            <div style="display:flex;gap:10px;justify-content:flex-end;">
                <button type="button" class="btn btn-outline" onclick="document.getElementById('blotter-modal').style.display='none'">Cancel</button>
                <button type="submit" name="update_blotter" class="btn btn-primary">Save</button>
            </div>
        </form>
    </div>
</div>

<script>
function openBlotterModal(id, status, notes, assigned) {
    document.getElementById('bm-id').value = id;
    document.getElementById('bm-status').value = status;
    document.getElementById('bm-notes').value = notes;
    if (assigned) document.getElementById('bm-assigned').value = assigned;
    document.getElementById('blotter-modal').style.display = 'flex';
}
document.getElementById('blotter-modal').addEventListener('click', function(e){ if(e.target===this) this.style.display='none'; });
</script>
<?php include '../config/footer.php'; ?>
</body>
</html>
