<?php
session_start();
require_once '../config/database.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'official') { header('Location: ../auth/login.php'); exit; }

$search = trim($_GET['search'] ?? '');
$sql = "SELECT * FROM residents WHERE is_active=1";
$params = [];
if ($search) {
    $sql .= " AND (first_name LIKE ? OR last_name LIKE ? OR purok LIKE ? OR address LIKE ?)";
    $params = array_fill(0, 4, "%$search%");
}
$sql .= " ORDER BY last_name, first_name";
$stmt = $pdo->prepare($sql); $stmt->execute($params);
$residents = $stmt->fetchAll();

$page_title = 'Residents Directory';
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
        <a href="residents.php" class="active">Residents</a>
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
            <a href="my_blotters.php"><span class="nav-icon">📋</span> Assigned Blotters</a>
            <a href="residents.php" class="active"><span class="nav-icon">👥</span> Residents Directory</a>
            <a href="announcements.php"><span class="nav-icon">📢</span> Announcements</a>
            <a href="profile.php"><span class="nav-icon">👤</span> My Profile</a>
            <a href="../auth/logout.php"><span class="nav-icon">🚪</span> Logout</a>
        </nav>
    </aside>
    <main class="main-content">
        <div class="page-header">
            <h1>Residents Directory</h1>
            <p>Browse all registered residents of the barangay.</p>
        </div>

        <div class="card mb-6" style="margin-bottom:20px;">
            <div class="card-body" style="padding:14px 20px;">
                <form method="GET" style="display:flex;gap:10px;align-items:center;">
                    <input type="text" name="search" class="form-control" placeholder="Search by name, purok, address..." value="<?= htmlspecialchars($search) ?>" style="max-width:360px;">
                    <button type="submit" class="btn btn-primary">Search</button>
                    <?php if ($search): ?><a href="residents.php" class="btn btn-outline">Clear</a><?php endif; ?>
                    <span class="text-sm text-muted" style="margin-left:auto;"><?= count($residents) ?> resident(s)</span>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Name</th><th>Contact</th><th>Purok</th><th>Gender</th><th>Civil Status</th><th>Classifications</th></tr></thead>
                    <tbody>
                        <?php if (empty($residents)): ?>
                        <tr><td colspan="6" class="text-center text-muted" style="padding:40px;">No residents found.</td></tr>
                        <?php else: foreach ($residents as $r): ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($r['last_name'] . ', ' . $r['first_name'] . ($r['middle_name'] ? ' ' . substr($r['middle_name'],0,1).'.' : '')) ?></strong><br>
                                <span class="text-sm text-muted"><?= htmlspecialchars($r['email']) ?></span>
                            </td>
                            <td class="text-sm"><?= htmlspecialchars($r['phone'] ?? '—') ?></td>
                            <td class="text-sm"><?= htmlspecialchars($r['purok'] ?? '—') ?></td>
                            <td class="text-sm"><?= $r['gender'] ?? '—' ?></td>
                            <td class="text-sm"><?= $r['civil_status'] ?></td>
                            <td>
                                <?php if ($r['is_voter']): ?><span class="badge" style="background:#DBEAFE;color:#1E40AF;margin:1px;">Voter</span><?php endif; ?>
                                <?php if ($r['is_pwd']): ?><span class="badge" style="background:#EDE9FE;color:#5B21B6;margin:1px;">PWD</span><?php endif; ?>
                                <?php if ($r['is_senior']): ?><span class="badge" style="background:#FEF3C7;color:#92400E;margin:1px;">Senior</span><?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>
<?php include '../config/footer.php'; ?>
</body>
</html>
