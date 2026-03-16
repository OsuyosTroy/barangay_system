<?php
session_start();
require_once '../config/database.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { header('Location: ../auth/login.php'); exit; }

$success = $error = '';

// Update status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $rid    = (int)$_POST['request_id'];
    $status = $_POST['status'];
    $notes  = trim($_POST['notes'] ?? '');
    $released = ($status === 'Released') ? date('Y-m-d H:i:s') : null;
    $stmt = $pdo->prepare("UPDATE document_requests SET status=?, notes=?, processed_by=?, released_at=? WHERE request_id=?");
    $stmt->execute([$status, $notes, $_SESSION['user_id'], $released, $rid]);
    $success = 'Request updated successfully.';
}

$filter_status = $_GET['status'] ?? '';
$sql = "SELECT dr.*, CONCAT(r.first_name,' ',r.last_name) as resident_name, r.email as resident_email FROM document_requests dr JOIN residents r ON dr.resident_id=r.resident_id WHERE 1=1";
$params = [];
if ($filter_status) { $sql .= " AND dr.status=?"; $params[] = $filter_status; }
$sql .= " ORDER BY dr.requested_at DESC";
$stmt = $pdo->prepare($sql); $stmt->execute($params);
$requests = $stmt->fetchAll();

$page_title = 'Manage Document Requests';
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
        <a href="manage_documents.php" class="active">Documents</a>
        <a href="manage_blotters.php">Blotters</a>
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
            <a href="manage_documents.php" class="active"><span class="nav-icon">📄</span> Documents</a>
            <a href="manage_blotters.php"><span class="nav-icon">📋</span> Blotters</a>
            <a href="manage_projects.php"><span class="nav-icon">🏗️</span> Projects</a>
            <a href="manage_announcements.php"><span class="nav-icon">📢</span> Announcements</a>
            <a href="../auth/logout.php"><span class="nav-icon">🚪</span> Logout</a>
        </nav>
    </aside>
    <main class="main-content">
        <div class="page-header">
            <h1>Document Requests</h1>
            <p>Process and track all resident document requests.</p>
        </div>

        <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>

        <!-- Status Filter -->
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:20px;">
            <?php $statuses = [''=>'All','Pending'=>'Pending','Processing'=>'Processing','Ready'=>'Ready','Released'=>'Released','Rejected'=>'Rejected'];
            foreach ($statuses as $val => $lbl): ?>
            <a href="?status=<?= $val ?>" class="btn btn-sm <?= $filter_status===$val ? 'btn-primary' : 'btn-outline' ?>"><?= $lbl ?></a>
            <?php endforeach; ?>
        </div>

        <div class="card">
            <div class="table-wrap">
                <table>
                    <thead><tr><th>#</th><th>Resident</th><th>Document Type</th><th>Purpose</th><th>Status</th><th>Requested</th><th>Action</th></tr></thead>
                    <tbody>
                        <?php if (empty($requests)): ?>
                        <tr><td colspan="7" class="text-center text-muted" style="padding:40px;">No requests found.</td></tr>
                        <?php else: foreach ($requests as $req): ?>
                        <tr>
                            <td class="text-muted text-sm">#<?= $req['request_id'] ?></td>
                            <td>
                                <strong><?= htmlspecialchars($req['resident_name']) ?></strong><br>
                                <span class="text-sm text-muted"><?= htmlspecialchars($req['resident_email']) ?></span>
                            </td>
                            <td><?= htmlspecialchars($req['document_type']) ?></td>
                            <td class="text-sm text-muted"><?= htmlspecialchars($req['purpose'] ?? '—') ?></td>
                            <td><span class="badge badge-<?= strtolower($req['status']) ?>"><?= $req['status'] ?></span></td>
                            <td class="text-sm text-muted"><?= date('M j, Y', strtotime($req['requested_at'])) ?></td>
                            <td>
                                <button class="btn btn-sm btn-outline" onclick="openModal(<?= $req['request_id'] ?>,'<?= addslashes($req['status']) ?>','<?= addslashes($req['notes']??'') ?>')">Update</button>
                            </td>
                        </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<!-- Update Modal -->
<div id="modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:999;align-items:center;justify-content:center;">
    <div style="background:var(--white);border-radius:var(--radius-lg);padding:32px;width:100%;max-width:460px;box-shadow:var(--shadow-lg);">
        <h3 style="font-family:'Syne',sans-serif;margin-bottom:20px;">Update Document Request</h3>
        <form method="POST">
            <input type="hidden" name="request_id" id="modal-rid">
            <div class="form-group">
                <label>New Status</label>
                <select name="status" id="modal-status" class="form-control">
                    <option value="Pending">Pending</option>
                    <option value="Processing">Processing</option>
                    <option value="Ready">Ready for Pickup</option>
                    <option value="Released">Released</option>
                    <option value="Rejected">Rejected</option>
                </select>
            </div>
            <div class="form-group">
                <label>Notes / Remarks</label>
                <textarea name="notes" id="modal-notes" class="form-control" rows="3" placeholder="Add any notes..."></textarea>
            </div>
            <div style="display:flex;gap:10px;justify-content:flex-end;">
                <button type="button" class="btn btn-outline" onclick="closeModal()">Cancel</button>
                <button type="submit" name="update_status" class="btn btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal(rid, status, notes) {
    document.getElementById('modal-rid').value = rid;
    document.getElementById('modal-status').value = status;
    document.getElementById('modal-notes').value = notes;
    document.getElementById('modal').style.display = 'flex';
}
function closeModal() {
    document.getElementById('modal').style.display = 'none';
}
document.getElementById('modal').addEventListener('click', function(e){
    if(e.target === this) closeModal();
});
</script>
<?php include '../config/footer.php'; ?>
</body>
</html>
