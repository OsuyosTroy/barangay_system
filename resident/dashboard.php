<?php
session_start();
require_once '../config/database.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'resident') { header('Location: ../auth/login.php'); exit; }

$uid  = $_SESSION['user_id'];
$name = $_SESSION['name'];

// Resident info
$resident = $pdo->prepare("SELECT * FROM residents WHERE resident_id=?");
$resident->execute([$uid]);
$resident = $resident->fetch();

// Stats
$my_docs     = $pdo->prepare("SELECT COUNT(*) FROM document_requests WHERE resident_id=?"); $my_docs->execute([$uid]); $my_docs = $my_docs->fetchColumn();
$pending_docs= $pdo->prepare("SELECT COUNT(*) FROM document_requests WHERE resident_id=? AND status='Pending'"); $pending_docs->execute([$uid]); $pending_docs = $pending_docs->fetchColumn();
$my_blotters = $pdo->prepare("SELECT COUNT(*) FROM blotters WHERE complainant_id=?"); $my_blotters->execute([$uid]); $my_blotters = $my_blotters->fetchColumn();

// Recent requests
$recent_reqs = $pdo->prepare("SELECT * FROM document_requests WHERE resident_id=? ORDER BY requested_at DESC LIMIT 4");
$recent_reqs->execute([$uid]); $recent_reqs = $recent_reqs->fetchAll();

// Announcements
$announcements = $pdo->query("SELECT * FROM announcements ORDER BY is_pinned DESC, posted_at DESC LIMIT 5")->fetchAll();

$page_title = 'My Dashboard';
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
            <div class="sidebar-avatar"><?= strtoupper(substr($name,0,1)) ?></div>
            <div class="user-name"><?= htmlspecialchars($name) ?></div>
            <div class="user-role">Resident <?= $resident['purok'] ? '· ' . $resident['purok'] : '' ?></div>
        </div>
        <nav class="sidebar-nav">
            <div class="nav-section">Main</div>
            <a href="dashboard.php" class="active"><span class="nav-icon">📊</span> Dashboard</a>
            <div class="nav-section">Services</div>
            <a href="request_document.php"><span class="nav-icon">📄</span> Request Document</a>
            <a href="my_documents.php"><span class="nav-icon">📋</span> My Document Requests</a>
            <a href="file_blotter.php"><span class="nav-icon">⚠️</span> File a Blotter</a>
            <a href="my_blotters.php"><span class="nav-icon">📝</span> My Blotter Reports</a>
            <div class="nav-section">Community</div>
            <a href="announcements.php"><span class="nav-icon">📢</span> Announcements</a>
            <a href="projects.php"><span class="nav-icon">🏗️</span> Barangay Projects</a>
            <div class="nav-section">Account</div>
            <a href="profile.php"><span class="nav-icon">👤</span> My Profile</a>
            <a href="../auth/logout.php"><span class="nav-icon">🚪</span> Logout</a>
        </nav>
    </aside>
    <main class="main-content">
        <div class="page-header">
            <h1>Welcome, <?= htmlspecialchars(explode(' ',$name)[0]) ?>! 👋</h1>
            <p>Here's a summary of your barangay services.</p>
        </div>

        <!-- Classification badges -->
        <?php if ($resident['is_voter'] || $resident['is_pwd'] || $resident['is_senior']): ?>
        <div style="display:flex;gap:8px;margin-bottom:20px;flex-wrap:wrap;">
            <?php if ($resident['is_voter']): ?><span class="badge" style="background:#DBEAFE;color:#1E40AF;padding:6px 14px;">🗳️ Registered Voter</span><?php endif; ?>
            <?php if ($resident['is_pwd']): ?><span class="badge" style="background:#EDE9FE;color:#5B21B6;padding:6px 14px;">♿ PWD</span><?php endif; ?>
            <?php if ($resident['is_senior']): ?><span class="badge" style="background:#FEF3C7;color:#92400E;padding:6px 14px;">👴 Senior Citizen</span><?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon blue">📄</div>
                <div class="stat-info">
                    <div class="stat-number"><?= $my_docs ?></div>
                    <div class="stat-label">Total Requests</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon gold">⏳</div>
                <div class="stat-info">
                    <div class="stat-number"><?= $pending_docs ?></div>
                    <div class="stat-label">Pending Requests</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon purple">📋</div>
                <div class="stat-info">
                    <div class="stat-number"><?= $my_blotters ?></div>
                    <div class="stat-label">Blotter Reports</div>
                </div>
            </div>
        </div>

        <div class="two-col" style="margin-top:8px;">
            <!-- Recent Requests -->
            <div class="card">
                <div class="card-header">
                    <h2>My Recent Requests</h2>
                    <a href="request_document.php" class="btn btn-sm btn-primary">+ New Request</a>
                </div>
                <?php if (empty($recent_reqs)): ?>
                <div class="empty-state" style="padding:30px;">
                    <div class="es-icon">📄</div>
                    <h3>No requests yet</h3>
                    <p><a href="request_document.php">Request your first document</a></p>
                </div>
                <?php else: ?>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Document</th><th>Status</th><th>Date</th></tr></thead>
                        <tbody>
                            <?php foreach ($recent_reqs as $r): ?>
                            <tr>
                                <td style="font-size:0.88rem;"><?= htmlspecialchars($r['document_type']) ?></td>
                                <td><span class="badge badge-<?= strtolower($r['status']) ?>"><?= $r['status'] ?></span></td>
                                <td class="text-sm text-muted"><?= date('M j, Y', strtotime($r['requested_at'])) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div style="padding:12px 20px;border-top:1px solid var(--border);">
                    <a href="my_documents.php" class="text-sm" style="color:var(--blue-light);">View all requests →</a>
                </div>
                <?php endif; ?>
            </div>

            <!-- Announcements -->
            <div class="card">
                <div class="card-header">
                    <h2>Barangay Announcements</h2>
                    <a href="announcements.php" class="btn btn-sm btn-outline">View All</a>
                </div>
                <div style="padding:16px;">
                    <?php if (empty($announcements)): ?>
                    <div class="empty-state" style="padding:20px;"><h3>No announcements.</h3></div>
                    <?php else: foreach ($announcements as $ann): ?>
                    <div style="padding:12px 0;border-bottom:1px solid var(--border);">
                        <?php if ($ann['is_pinned']): ?><span style="font-size:0.75rem;color:var(--gold);font-weight:600;">📌 PINNED &nbsp;</span><?php endif; ?>
                        <div style="font-weight:600;font-size:0.9rem;color:var(--dark);"><?= htmlspecialchars($ann['title']) ?></div>
                        <div style="font-size:0.82rem;color:var(--text-light);margin-top:2px;"><?= htmlspecialchars(substr($ann['content'],0,80)) ?>...</div>
                        <div style="font-size:0.75rem;color:var(--gray);margin-top:4px;"><?= date('M j, Y', strtotime($ann['posted_at'])) ?></div>
                    </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="card" style="margin-top:20px;">
            <div class="card-header"><h2>Quick Actions</h2></div>
            <div class="card-body" style="display:flex;gap:12px;flex-wrap:wrap;">
                <a href="request_document.php" class="btn btn-primary">📄 Request Document</a>
                <a href="file_blotter.php" class="btn btn-outline">⚠️ File a Blotter</a>
                <a href="projects.php" class="btn btn-outline">🏗️ View Projects</a>
                <a href="profile.php" class="btn btn-outline">👤 Update Profile</a>
            </div>
        </div>
    </main>
</div>
<?php include '../config/footer.php'; ?>
</body>
</html>
