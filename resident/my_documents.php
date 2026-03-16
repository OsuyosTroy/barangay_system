<?php
session_start();
require_once '../config/database.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'resident') { header('Location: ../auth/login.php'); exit; }

$uid = $_SESSION['user_id'];

// Cancel request
if (isset($_GET['cancel'])) {
    $stmt = $pdo->prepare("SELECT status FROM document_requests WHERE request_id=? AND resident_id=?");
    $stmt->execute([(int)$_GET['cancel'], $uid]);
    $req = $stmt->fetch();
    if ($req && $req['status'] === 'Pending') {
        $pdo->prepare("UPDATE document_requests SET status='Rejected' WHERE request_id=? AND resident_id=?")->execute([(int)$_GET['cancel'], $uid]);
    }
    header('Location: my_documents.php'); exit;
}

$requests = $pdo->prepare("SELECT * FROM document_requests WHERE resident_id=? ORDER BY requested_at DESC");
$requests->execute([$uid]);
$requests = $requests->fetchAll();

$page_title = 'My Document Requests';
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
        <a href="request_document.php">Request Document</a>
        <a href="my_documents.php" class="active">My Documents</a>
        <a href="file_blotter.php">File Blotter</a>
        <a href="my_blotters.php">My Blotters</a>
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
            <div class="user-role">Resident</div>
        </div>
        <nav class="sidebar-nav">
            <a href="dashboard.php"><span class="nav-icon">📊</span> Dashboard</a>
            <a href="request_document.php"><span class="nav-icon">📄</span> Request Document</a>
            <a href="my_documents.php" class="active"><span class="nav-icon">📋</span> My Requests</a>
            <a href="file_blotter.php"><span class="nav-icon">⚠️</span> File a Blotter</a>
            <a href="my_blotters.php"><span class="nav-icon">📝</span> My Blotters</a>
            <a href="announcements.php"><span class="nav-icon">📢</span> Announcements</a>
            <a href="projects.php"><span class="nav-icon">🏗️</span> Projects</a>
            <a href="profile.php"><span class="nav-icon">👤</span> My Profile</a>
            <a href="../auth/logout.php"><span class="nav-icon">🚪</span> Logout</a>
        </nav>
    </aside>
    <main class="main-content">
        <div class="page-header flex-between">
            <div>
                <h1>My Document Requests</h1>
                <p>Track all your document requests and their current status.</p>
            </div>
            <a href="request_document.php" class="btn btn-primary">+ New Request</a>
        </div>

        <!-- Status Legend -->
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:20px;font-size:0.8rem;">
            <span class="badge badge-pending">Pending – awaiting processing</span>
            <span class="badge badge-processing">Processing – being prepared</span>
            <span class="badge badge-ready">Ready – pick up at barangay hall</span>
            <span class="badge badge-released">Released – already claimed</span>
            <span class="badge badge-rejected">Rejected – see notes</span>
        </div>

        <div class="card">
            <?php if (empty($requests)): ?>
            <div class="empty-state" style="padding:60px;">
                <div class="es-icon">📄</div>
                <h3>No document requests yet</h3>
                <p style="margin-top:8px;"><a href="request_document.php" class="btn btn-primary" style="margin-top:12px;">Request a Document Now</a></p>
            </div>
            <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>#</th><th>Document Type</th><th>Purpose</th><th>Status</th><th>Notes</th><th>Requested</th><th>Released</th><th>Action</th></tr></thead>
                    <tbody>
                        <?php foreach ($requests as $r): ?>
                        <tr>
                            <td class="text-muted text-sm"><?= $r['request_id'] ?></td>
                            <td><strong><?= htmlspecialchars($r['document_type']) ?></strong></td>
                            <td class="text-sm text-muted"><?= htmlspecialchars($r['purpose'] ?? '—') ?></td>
                            <td><span class="badge badge-<?= strtolower($r['status']) ?>"><?= $r['status'] ?></span></td>
                            <td class="text-sm text-muted"><?= htmlspecialchars($r['notes'] ?? '—') ?></td>
                            <td class="text-sm text-muted"><?= date('M j, Y', strtotime($r['requested_at'])) ?></td>
                            <td class="text-sm text-muted"><?= $r['released_at'] ? date('M j, Y', strtotime($r['released_at'])) : '—' ?></td>
                            <td>
                                <?php if ($r['status'] === 'Pending'): ?>
                                <a href="?cancel=<?= $r['request_id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Cancel this request?')">Cancel</a>
                                <?php else: ?>
                                <span class="text-sm text-muted">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </main>
</div>
<?php include '../config/footer.php'; ?>
</body>
</html>
