<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../auth/login.php'); exit;
}

$name = $_SESSION['name'];

// Stats
$total_residents = $pdo->query("SELECT COUNT(*) FROM residents WHERE is_active=1")->fetchColumn();
$total_officials = $pdo->query("SELECT COUNT(*) FROM officials WHERE is_active=1")->fetchColumn();
$pending_docs    = $pdo->query("SELECT COUNT(*) FROM document_requests WHERE status='Pending'")->fetchColumn();
$active_blotters = $pdo->query("SELECT COUNT(*) FROM blotters WHERE status NOT IN ('Resolved','Dismissed')")->fetchColumn();
$total_projects  = $pdo->query("SELECT COUNT(*) FROM projects")->fetchColumn();
$voters          = $pdo->query("SELECT COUNT(*) FROM residents WHERE is_voter=1")->fetchColumn();

// Recent doc requests
$recent_docs = $pdo->query("SELECT dr.*, CONCAT(r.first_name,' ',r.last_name) as resident_name FROM document_requests dr JOIN residents r ON dr.resident_id=r.resident_id ORDER BY dr.requested_at DESC LIMIT 5")->fetchAll();

// Recent blotters
$recent_blotters = $pdo->query("SELECT * FROM blotters ORDER BY filed_at DESC LIMIT 5")->fetchAll();

$page_title = 'Admin Dashboard';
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

<!-- Navbar -->
<nav class="navbar">
    <div class="navbar-brand">
        <div class="brand-icon">🏛️</div>
        <span>Barangay System</span>
    </div>
    <div class="navbar-links">
        <a href="dashboard.php" class="active">Dashboard</a>
        <a href="manage_residents.php">Residents</a>
        <a href="manage_officials.php">Officials</a>
        <a href="manage_documents.php">Documents</a>
        <a href="manage_blotters.php">Blotters</a>
        <a href="manage_projects.php">Projects</a>
        <a href="manage_announcements.php">Announcements</a>
        <a href="../auth/logout.php" class="btn-logout">Logout</a>
    </div>
</nav>

<div class="dash-layout">
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-user">
            <div class="sidebar-avatar"><?= strtoupper(substr($name,0,1)) ?></div>
            <div class="user-name"><?= htmlspecialchars($name) ?></div>
            <div class="user-role">System Administrator</div>
        </div>
        <nav class="sidebar-nav">
            <div class="nav-section">Main</div>
            <a href="dashboard.php" class="active"><span class="nav-icon">📊</span> Dashboard</a>
            <div class="nav-section">Management</div>
            <a href="manage_residents.php"><span class="nav-icon">👥</span> Residents</a>
            <a href="manage_officials.php"><span class="nav-icon">🏛️</span> Officials</a>
            <a href="manage_documents.php"><span class="nav-icon">📄</span> Document Requests</a>
            <a href="manage_blotters.php"><span class="nav-icon">📋</span> Blotter Records</a>
            <a href="manage_projects.php"><span class="nav-icon">🏗️</span> Projects</a>
            <a href="manage_announcements.php"><span class="nav-icon">📢</span> Announcements</a>
            <div class="nav-section">Account</div>
            <a href="../auth/logout.php"><span class="nav-icon">🚪</span> Logout</a>
        </nav>
    </aside>

    <!-- Main -->
    <main class="main-content">
        <div class="page-header">
            <h1>Admin Dashboard</h1>
            <p>Welcome back, <?= htmlspecialchars($name) ?>! Here's your barangay overview.</p>
        </div>

        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon blue">👥</div>
                <div class="stat-info">
                    <div class="stat-number"><?= number_format($total_residents) ?></div>
                    <div class="stat-label">Registered Residents</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon gold">🏛️</div>
                <div class="stat-info">
                    <div class="stat-number"><?= $total_officials ?></div>
                    <div class="stat-label">Active Officials</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon red">📄</div>
                <div class="stat-info">
                    <div class="stat-number"><?= $pending_docs ?></div>
                    <div class="stat-label">Pending Documents</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon purple">📋</div>
                <div class="stat-info">
                    <div class="stat-number"><?= $active_blotters ?></div>
                    <div class="stat-label">Active Blotters</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green">🏗️</div>
                <div class="stat-info">
                    <div class="stat-number"><?= $total_projects ?></div>
                    <div class="stat-label">Total Projects</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon blue">🗳️</div>
                <div class="stat-info">
                    <div class="stat-number"><?= $voters ?></div>
                    <div class="stat-label">Registered Voters</div>
                </div>
            </div>
        </div>

        <!-- Recent Documents + Blotters -->
        <div class="two-col" style="margin-top:8px;">
            <div class="card">
                <div class="card-header">
                    <h2>Recent Document Requests</h2>
                    <a href="manage_documents.php" class="btn btn-sm btn-outline">View All</a>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr><th>Resident</th><th>Document</th><th>Status</th><th>Date</th></tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recent_docs)): ?>
                            <tr><td colspan="4" class="text-center text-muted" style="padding:30px;">No requests yet.</td></tr>
                            <?php else: foreach ($recent_docs as $d): ?>
                            <tr>
                                <td><?= htmlspecialchars($d['resident_name']) ?></td>
                                <td style="font-size:0.82rem;"><?= htmlspecialchars($d['document_type']) ?></td>
                                <td><span class="badge badge-<?= strtolower($d['status']) ?>"><?= $d['status'] ?></span></td>
                                <td class="text-sm text-muted"><?= date('M j', strtotime($d['requested_at'])) ?></td>
                            </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2>Recent Blotter Reports</h2>
                    <a href="manage_blotters.php" class="btn btn-sm btn-outline">View All</a>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr><th>Complainant</th><th>Type</th><th>Status</th><th>Date</th></tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recent_blotters)): ?>
                            <tr><td colspan="4" class="text-center text-muted" style="padding:30px;">No blotters filed.</td></tr>
                            <?php else: foreach ($recent_blotters as $b): ?>
                            <tr>
                                <td><?= htmlspecialchars($b['complainant_name']) ?></td>
                                <td style="font-size:0.82rem;"><?= $b['incident_type'] ?></td>
                                <td><span class="badge badge-<?= strtolower(str_replace(' ','',$b['status'])) ?>"><?= $b['status'] ?></span></td>
                                <td class="text-sm text-muted"><?= date('M j', strtotime($b['filed_at'])) ?></td>
                            </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
</div>

<?php include '../config/footer.php'; ?>
</body>
</html>
