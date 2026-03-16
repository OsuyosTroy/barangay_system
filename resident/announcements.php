<?php
session_start();
require_once '../config/database.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'resident') { header('Location: ../auth/login.php'); exit; }

$cat = $_GET['cat'] ?? '';
$sql = "SELECT * FROM announcements WHERE 1=1";
$params = [];
if ($cat) { $sql .= " AND category=?"; $params[] = $cat; }
$sql .= " ORDER BY is_pinned DESC, posted_at DESC";
$stmt = $pdo->prepare($sql); $stmt->execute($params);
$announcements = $stmt->fetchAll();

$page_title = 'Announcements';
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
        <a href="my_blotters.php">My Blotters</a>
        <a href="announcements.php" class="active">Announcements</a>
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
            <a href="my_blotters.php"><span class="nav-icon">📝</span> My Blotters</a>
            <a href="announcements.php" class="active"><span class="nav-icon">📢</span> Announcements</a>
            <a href="projects.php"><span class="nav-icon">🏗️</span> Projects</a>
            <a href="profile.php"><span class="nav-icon">👤</span> My Profile</a>
            <a href="../auth/logout.php"><span class="nav-icon">🚪</span> Logout</a>
        </nav>
    </aside>
    <main class="main-content">
        <div class="page-header">
            <h1>Barangay Announcements</h1>
            <p>Stay updated with the latest news, events, and advisories from your barangay.</p>
        </div>

        <!-- Category Filter -->
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:20px;">
            <?php foreach ([''=>'All','Announcement'=>'Announcements','Event'=>'Events','Health'=>'Health','Safety'=>'Safety','Emergency'=>'Emergency'] as $val=>$lbl): ?>
            <a href="?cat=<?= $val ?>" class="btn btn-sm <?= $cat===$val?'btn-primary':'btn-outline' ?>"><?= $lbl ?></a>
            <?php endforeach; ?>
        </div>

        <?php if (empty($announcements)): ?>
        <div class="empty-state"><div class="es-icon">📢</div><h3>No announcements found.</h3></div>
        <?php else: ?>
        <div class="announcement-grid">
            <?php foreach ($announcements as $ann):
                $cls = strtolower($ann['category']);
                $cardCls = $ann['is_pinned'] ? 'pinned' : ($cls === 'emergency' ? 'emergency' : ($cls === 'health' ? 'health' : ''));
            ?>
            <div class="announcement-card <?= $cardCls ?>">
                <?php if ($ann['is_pinned']): ?>
                    <span class="badge" style="background:#FDF3D0;color:#92400E;margin-bottom:8px;display:inline-block;">📌 Pinned</span>
                <?php endif; ?>
                <h3><?= htmlspecialchars($ann['title']) ?></h3>
                <p style="margin-top:8px;"><?= nl2br(htmlspecialchars($ann['content'])) ?></p>
                <div class="announcement-meta" style="margin-top:12px;">
                    <span class="badge" style="background:var(--bg2);color:var(--text-light);"><?= $ann['category'] ?></span>
                    <span><?= date('F j, Y g:i A', strtotime($ann['posted_at'])) ?></span>
                    <?php if ($ann['expires_at']): ?>
                        <span style="color:var(--red);font-size:0.78rem;">Expires: <?= date('M j, Y', strtotime($ann['expires_at'])) ?></span>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </main>
</div>
<?php include '../config/footer.php'; ?>
</body>
</html>
