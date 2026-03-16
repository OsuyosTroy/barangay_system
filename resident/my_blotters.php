<?php
session_start();
require_once '../config/database.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'resident') { header('Location: ../auth/login.php'); exit; }
$uid = $_SESSION['user_id'];

$blotters = $pdo->prepare("SELECT * FROM blotters WHERE complainant_id=? ORDER BY filed_at DESC");
$blotters->execute([$uid]);
$blotters = $blotters->fetchAll();

$page_title = 'My Blotter Reports';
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
        <a href="my_documents.php">My Documents</a>
        <a href="file_blotter.php">File Blotter</a>
        <a href="my_blotters.php" class="active">My Blotters</a>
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
            <a href="my_documents.php"><span class="nav-icon">📋</span> My Requests</a>
            <a href="file_blotter.php"><span class="nav-icon">⚠️</span> File a Blotter</a>
            <a href="my_blotters.php" class="active"><span class="nav-icon">📝</span> My Blotters</a>
            <a href="announcements.php"><span class="nav-icon">📢</span> Announcements</a>
            <a href="projects.php"><span class="nav-icon">🏗️</span> Projects</a>
            <a href="profile.php"><span class="nav-icon">👤</span> My Profile</a>
            <a href="../auth/logout.php"><span class="nav-icon">🚪</span> Logout</a>
        </nav>
    </aside>
    <main class="main-content">
        <div class="page-header flex-between">
            <div>
                <h1>My Blotter Reports</h1>
                <p>Track the status of your filed incident reports.</p>
            </div>
            <a href="file_blotter.php" class="btn btn-primary">+ File New Report</a>
        </div>

        <div class="card">
            <?php if (empty($blotters)): ?>
            <div class="empty-state" style="padding:60px;">
                <div class="es-icon">📋</div>
                <h3>No blotter reports filed yet</h3>
                <div style="margin-top:12px;"><a href="file_blotter.php" class="btn btn-primary">File a Report</a></div>
            </div>
            <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>#</th><th>Respondent</th><th>Type</th><th>Incident Date</th><th>Status</th><th>Assigned To</th><th>Filed</th></tr></thead>
                    <tbody>
                        <?php foreach ($blotters as $b): ?>
                        <tr>
                            <td class="text-muted text-sm">#<?= $b['blotter_id'] ?></td>
                            <td><strong><?= htmlspecialchars($b['respondent_name']) ?></strong></td>
                            <td class="text-sm"><?= $b['incident_type'] ?></td>
                            <td class="text-sm text-muted"><?= date('M j, Y', strtotime($b['incident_date'])) ?></td>
                            <td><span class="badge badge-<?= strtolower(str_replace(' ','',$b['status'])) ?>"><?= $b['status'] ?></span></td>
                            <td class="text-sm text-muted">
                                <?php
                                if ($b['assigned_to']) {
                                    $off = $pdo->prepare("SELECT name FROM officials WHERE official_id=?");
                                    $off->execute([$b['assigned_to']]);
                                    echo htmlspecialchars($off->fetchColumn() ?: '—');
                                } else { echo '—'; }
                                ?>
                            </td>
                            <td class="text-sm text-muted"><?= date('M j, Y', strtotime($b['filed_at'])) ?></td>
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
