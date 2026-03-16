<?php
session_start();
require_once '../config/database.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'official') { header('Location: ../auth/login.php'); exit; }

$uid = $_SESSION['user_id'];
$success = '';

// Update blotter status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_blotter'])) {
    $bid    = (int)$_POST['blotter_id'];
    $status = $_POST['status'];
    $notes  = trim($_POST['resolution_notes'] ?? '');
    $resolved = in_array($status,['Resolved','Dismissed']) ? date('Y-m-d H:i:s') : null;
    $pdo->prepare("UPDATE blotters SET status=?,resolution_notes=?,resolved_at=? WHERE blotter_id=? AND assigned_to=?")
        ->execute([$status,$notes,$resolved,$bid,$uid]);
    $success = 'Blotter updated.';
}

$filter = $_GET['filter'] ?? 'active';
$sql = "SELECT * FROM blotters WHERE assigned_to=?";
if ($filter === 'active') $sql .= " AND status NOT IN ('Resolved','Dismissed')";
elseif ($filter === 'resolved') $sql .= " AND status IN ('Resolved','Dismissed')";
$sql .= " ORDER BY filed_at DESC";
$stmt = $pdo->prepare($sql); $stmt->execute([$uid]);
$blotters = $stmt->fetchAll();

$page_title = 'Assigned Blotters';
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
    <div class="navbar-brand"><div class="brand-icon">🏛️</div><span>Barangay Portal</span></div>
    <div class="navbar-links">
        <a href="dashboard.php">Dashboard</a>
        <a href="my_blotters.php" class="active">My Blotters</a>
        <a href="residents.php">Residents</a>
        <a href="announcements.php">Announcements</a>
        <a href="profile.php">Profile</a>
        <a href="../auth/logout.php" class="btn-logout">Logout</a>
    </div>
</nav>
<div class="dash-layout">
    <aside class="sidebar">
        <div class="sidebar-user">
            <div class="sidebar-avatar"><?= strtoupper(substr($_SESSION['name'],0,1)) ?></div>
            <div class="user-name"><?= htmlspecialchars($_SESSION['name']) ?></div>
            <div class="user-role"><?= htmlspecialchars($_SESSION['position'] ?? 'Official') ?></div>
        </div>
        <nav class="sidebar-nav">
            <a href="dashboard.php"><span class="nav-icon">📊</span> Dashboard</a>
            <a href="my_blotters.php" class="active"><span class="nav-icon">📋</span> Assigned Blotters</a>
            <a href="residents.php"><span class="nav-icon">👥</span> Residents Directory</a>
            <a href="announcements.php"><span class="nav-icon">📢</span> Announcements</a>
            <a href="profile.php"><span class="nav-icon">👤</span> My Profile</a>
            <a href="../auth/logout.php"><span class="nav-icon">🚪</span> Logout</a>
        </nav>
    </aside>
    <main class="main-content">
        <div class="page-header">
            <h1>Assigned Blotter Cases</h1>
            <p>Manage and update the blotter cases assigned to you.</p>
        </div>

        <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>

        <div style="display:flex;gap:8px;margin-bottom:20px;">
            <a href="?filter=all" class="btn btn-sm <?= $filter==='all'?'btn-primary':'btn-outline' ?>">All Cases</a>
            <a href="?filter=active" class="btn btn-sm <?= $filter==='active'?'btn-primary':'btn-outline' ?>">Active</a>
            <a href="?filter=resolved" class="btn btn-sm <?= $filter==='resolved'?'btn-primary':'btn-outline' ?>">Resolved</a>
        </div>

        <div class="card">
            <?php if (empty($blotters)): ?>
            <div class="empty-state" style="padding:50px;">
                <div class="es-icon">📋</div>
                <h3>No cases found.</h3>
            </div>
            <?php else: ?>
            <div style="display:grid;gap:0;">
                <?php foreach ($blotters as $b): ?>
                <div style="padding:18px 24px;border-bottom:1px solid var(--border);">
                    <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:16px;flex-wrap:wrap;">
                        <div style="flex:1;">
                            <div style="display:flex;align-items:center;gap:10px;margin-bottom:6px;flex-wrap:wrap;">
                                <strong style="font-size:0.95rem;"><?= htmlspecialchars($b['complainant_name']) ?> vs. <?= htmlspecialchars($b['respondent_name']) ?></strong>
                                <span class="badge badge-<?= strtolower(str_replace(' ','',$b['status'])) ?>"><?= $b['status'] ?></span>
                                <span class="badge" style="background:var(--bg2);color:var(--text-light);"><?= $b['incident_type'] ?></span>
                            </div>
                            <div style="font-size:0.85rem;color:var(--text-light);">
                                📅 Incident: <?= date('M j, Y', strtotime($b['incident_date'])) ?>
                                <?= $b['incident_location'] ? ' &nbsp;📍 ' . htmlspecialchars($b['incident_location']) : '' ?>
                            </div>
                            <div style="font-size:0.85rem;color:var(--text-light);margin-top:4px;line-height:1.5;"><?= htmlspecialchars(substr($b['description'],0,180)) ?>...</div>
                            <?php if ($b['resolution_notes']): ?>
                            <div style="font-size:0.82rem;color:var(--blue-mid);margin-top:6px;">📝 <?= htmlspecialchars($b['resolution_notes']) ?></div>
                            <?php endif; ?>
                        </div>
                        <button class="btn btn-sm btn-outline" onclick="openBModal(<?= $b['blotter_id'] ?>,'<?= addslashes($b['status']) ?>','<?= addslashes($b['resolution_notes']??'') ?>')">Update</button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<div id="b-modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:999;align-items:center;justify-content:center;">
    <div style="background:var(--white);border-radius:var(--radius-lg);padding:32px;width:100%;max-width:460px;box-shadow:var(--shadow-lg);">
        <h3 style="font-family:'Syne',sans-serif;margin-bottom:20px;">Update Blotter Status</h3>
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
                <label>Resolution / Notes</label>
                <textarea name="resolution_notes" id="bm-notes" class="form-control" rows="3"></textarea>
            </div>
            <div style="display:flex;gap:10px;justify-content:flex-end;">
                <button type="button" class="btn btn-outline" onclick="document.getElementById('b-modal').style.display='none'">Cancel</button>
                <button type="submit" name="update_blotter" class="btn btn-primary">Save</button>
            </div>
        </form>
    </div>
</div>
<script>
function openBModal(id, status, notes) {
    document.getElementById('bm-id').value = id;
    document.getElementById('bm-status').value = status;
    document.getElementById('bm-notes').value = notes;
    document.getElementById('b-modal').style.display = 'flex';
}
document.getElementById('b-modal').addEventListener('click', function(e){ if(e.target===this) this.style.display='none'; });
</script>
<?php include '../config/footer.php'; ?>
</body>
</html>
