<?php
session_start();
require_once '../config/database.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'official') { header('Location: ../auth/login.php'); exit; }

$announcements = $pdo->query("SELECT * FROM announcements ORDER BY is_pinned DESC, posted_at DESC")->fetchAll();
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
        <a href="my_blotters.php">My Blotters</a>
        <a href="residents.php">Residents</a>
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
            <div class="user-role"><?= htmlspecialchars($_SESSION['position'] ?? 'Official') ?></div>
        </div>
        <nav class="sidebar-nav">
            <a href="dashboard.php"><span class="nav-icon">📊</span> Dashboard</a>
            <a href="my_blotters.php"><span class="nav-icon">📋</span> Assigned Blotters</a>
            <a href="residents.php"><span class="nav-icon">👥</span> Residents Directory</a>
            <a href="announcements.php" class="active"><span class="nav-icon">📢</span> Announcements</a>
            <a href="profile.php"><span class="nav-icon">👤</span> My Profile</a>
            <a href="../auth/logout.php"><span class="nav-icon">🚪</span> Logout</a>
        </nav>
    </aside>
    <main class="main-content">
        <div class="page-header">
            <h1>Barangay Announcements</h1>
        </div>
        <?php if (empty($announcements)): ?>
        <div class="empty-state"><div class="es-icon">📢</div><h3>No announcements.</h3></div>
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
                <p style="margin-top:6px;"><?= nl2br(htmlspecialchars($ann['content'])) ?></p>
                <div class="announcement-meta" style="margin-top:10px;">
                    <span class="badge" style="background:var(--bg2);color:var(--text-light);"><?= $ann['category'] ?></span>
                    <span><?= date('M j, Y g:i A', strtotime($ann['posted_at'])) ?></span>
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
