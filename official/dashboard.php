<?php
session_start();
require_once '../config/database.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'official') { header('Location: ../auth/login.php'); exit; }

$uid      = $_SESSION['user_id'];
$name     = $_SESSION['name'];
$position = $_SESSION['position'] ?? 'Official';

// Stats
$assigned_blotters = $pdo->prepare("SELECT COUNT(*) FROM blotters WHERE assigned_to=? AND status NOT IN ('Resolved','Dismissed')"); $assigned_blotters->execute([$uid]); $assigned_blotters = $assigned_blotters->fetchColumn();
$resolved_blotters = $pdo->prepare("SELECT COUNT(*) FROM blotters WHERE assigned_to=? AND status='Resolved'"); $resolved_blotters->execute([$uid]); $resolved_blotters = $resolved_blotters->fetchColumn();
$total_residents   = $pdo->query("SELECT COUNT(*) FROM residents WHERE is_active=1")->fetchColumn();
$pending_docs      = $pdo->query("SELECT COUNT(*) FROM document_requests WHERE status='Pending'")->fetchColumn();

// My assigned blotters
$my_blotters = $pdo->prepare("SELECT b.* FROM blotters b WHERE b.assigned_to=? ORDER BY b.filed_at DESC LIMIT 8");
$my_blotters->execute([$uid]); $my_blotters = $my_blotters->fetchAll();

// Announcements
$announcements = $pdo->query("SELECT * FROM announcements ORDER BY is_pinned DESC, posted_at DESC LIMIT 4")->fetchAll();

$page_title = 'Official Dashboard';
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
        <a href="dashboard.php" class="active">Dashboard</a>
        <a href="my_blotters.php">My Blotters</a>
        <a href="residents.php">Residents</a>
        <a href="announcements.php">Announcements</a>
        <a href="profile.php">Profile</a>
        <a href="../auth/logout.php" class="btn-logout">Logout</a>
    </div>
</nav>
<div class="dash-layout">
    <aside class="sidebar">
        <div class="sidebar-user">
            <div class="sidebar-avatar"><?= strtoupper(substr($name,0,1)) ?></div>
            <div class="user-name"><?= htmlspecialchars($name) ?></div>
            <div class="user-role"><?= htmlspecialchars($position) ?></div>
        </div>
        <nav class="sidebar-nav">
            <div class="nav-section">Main</div>
            <a href="dashboard.php" class="active"><span class="nav-icon">📊</span> Dashboard</a>
            <div class="nav-section">Tasks</div>
            <a href="my_blotters.php"><span class="nav-icon">📋</span> Assigned Blotters</a>
            <a href="residents.php"><span class="nav-icon">👥</span> Residents Directory</a>
            <a href="announcements.php"><span class="nav-icon">📢</span> Announcements</a>
            <div class="nav-section">Account</div>
            <a href="profile.php"><span class="nav-icon">👤</span> My Profile</a>
            <a href="../auth/logout.php"><span class="nav-icon">🚪</span> Logout</a>
        </nav>
    </aside>
    <main class="main-content">
        <div class="page-header">
            <h1>Welcome, <?= htmlspecialchars(explode(' ',$name)[0]) ?>!</h1>
            <p><?= htmlspecialchars($position) ?> — Barangay Management Portal</p>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon red">📋</div>
                <div class="stat-info">
                    <div class="stat-number"><?= $assigned_blotters ?></div>
                    <div class="stat-label">Active Assignments</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green">✅</div>
                <div class="stat-info">
                    <div class="stat-number"><?= $resolved_blotters ?></div>
                    <div class="stat-label">Resolved Cases</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon blue">👥</div>
                <div class="stat-info">
                    <div class="stat-number"><?= number_format($total_residents) ?></div>
                    <div class="stat-label">Total Residents</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon gold">📄</div>
                <div class="stat-info">
                    <div class="stat-number"><?= $pending_docs ?></div>
                    <div class="stat-label">Pending Documents</div>
                </div>
            </div>
        </div>

        <div class="two-col" style="margin-top:8px;">
            <div class="card">
                <div class="card-header">
                    <h2>My Assigned Blotters</h2>
                    <a href="my_blotters.php" class="btn btn-sm btn-outline">View All</a>
                </div>
                <?php if (empty($my_blotters)): ?>
                <div class="empty-state" style="padding:40px;">
                    <div class="es-icon">📋</div>
                    <h3>No assigned blotters yet.</h3>
                </div>
                <?php else: ?>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Complainant</th><th>Type</th><th>Status</th><th>Date</th></tr></thead>
                        <tbody>
                            <?php foreach ($my_blotters as $b): ?>
                            <tr>
                                <td><?= htmlspecialchars($b['complainant_name']) ?></td>
                                <td class="text-sm"><?= $b['incident_type'] ?></td>
                                <td><span class="badge badge-<?= strtolower(str_replace(' ','',$b['status'])) ?>"><?= $b['status'] ?></span></td>
                                <td class="text-sm text-muted"><?= date('M j, Y', strtotime($b['filed_at'])) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2>Announcements</h2>
                    <a href="announcements.php" class="btn btn-sm btn-outline">View All</a>
                </div>
                <div style="padding:16px;">
                    <?php foreach ($announcements as $ann): ?>
                    <div style="padding:10px 0;border-bottom:1px solid var(--border);">
                        <?php if ($ann['is_pinned']): ?><span style="font-size:0.72rem;color:var(--gold);font-weight:700;">📌 &nbsp;</span><?php endif; ?>
                        <div style="font-weight:600;font-size:0.88rem;"><?= htmlspecialchars($ann['title']) ?></div>
                        <div style="font-size:0.78rem;color:var(--gray);margin-top:2px;"><?= date('M j, Y', strtotime($ann['posted_at'])) ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </main>
</div>
<?php include '../config/footer.php'; ?>
</body>
</html>
