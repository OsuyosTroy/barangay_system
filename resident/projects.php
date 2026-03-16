<?php
session_start();
require_once '../config/database.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'resident') { header('Location: ../auth/login.php'); exit; }

$projects = $pdo->query("SELECT * FROM projects ORDER BY FIELD(status,'Ongoing','Planned','Completed','Suspended'), start_date DESC")->fetchAll();
$page_title = 'Barangay Projects';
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
            <a href="my_blotters.php"><span class="nav-icon">📝</span> My Blotters</a>
            <a href="announcements.php"><span class="nav-icon">📢</span> Announcements</a>
            <a href="projects.php" class="active"><span class="nav-icon">🏗️</span> Projects</a>
            <a href="profile.php"><span class="nav-icon">👤</span> My Profile</a>
            <a href="../auth/logout.php"><span class="nav-icon">🚪</span> Logout</a>
        </nav>
    </aside>
    <main class="main-content">
        <div class="page-header">
            <h1>Barangay Projects</h1>
            <p>View ongoing, planned, and completed projects in your community.</p>
        </div>

        <?php if (empty($projects)): ?>
        <div class="empty-state"><div class="es-icon">🏗️</div><h3>No projects posted yet.</h3></div>
        <?php else: ?>
        <div style="display:grid;gap:16px;">
            <?php foreach ($projects as $p): ?>
            <div class="card">
                <div class="card-body" style="display:flex;align-items:flex-start;justify-content:space-between;gap:20px;flex-wrap:wrap;">
                    <div style="flex:1;">
                        <div style="display:flex;align-items:center;gap:10px;margin-bottom:8px;flex-wrap:wrap;">
                            <h3 style="font-size:1.05rem;"><?= htmlspecialchars($p['title']) ?></h3>
                            <span class="badge badge-<?= strtolower($p['status']) ?>"><?= $p['status'] ?></span>
                        </div>
                        <p style="color:var(--text-light);font-size:0.9rem;line-height:1.6;"><?= htmlspecialchars($p['description'] ?? '') ?></p>
                        <div style="display:flex;gap:20px;margin-top:12px;flex-wrap:wrap;font-size:0.85rem;color:var(--gray);">
                            <?php if ($p['budget']): ?>
                            <span>💰 Budget: <strong style="color:var(--text);">₱<?= number_format($p['budget'],2) ?></strong></span>
                            <?php endif; ?>
                            <?php if ($p['start_date']): ?>
                            <span>📅 Start: <strong style="color:var(--text);"><?= date('M j, Y', strtotime($p['start_date'])) ?></strong></span>
                            <?php endif; ?>
                            <?php if ($p['end_date']): ?>
                            <span>🏁 Target End: <strong style="color:var(--text);"><?= date('M j, Y', strtotime($p['end_date'])) ?></strong></span>
                            <?php endif; ?>
                        </div>
                    </div>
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
