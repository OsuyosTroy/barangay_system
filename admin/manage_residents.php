<?php
session_start();
require_once '../config/database.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { header('Location: ../auth/login.php'); exit; }

// Toggle active status
if (isset($_GET['toggle'])) {
    $stmt = $pdo->prepare("UPDATE residents SET is_active = NOT is_active WHERE resident_id = ?");
    $stmt->execute([(int)$_GET['toggle']]);
    header('Location: manage_residents.php'); exit;
}

// Delete
if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM residents WHERE resident_id = ?")->execute([(int)$_GET['delete']]);
    header('Location: manage_residents.php'); exit;
}

$search = trim($_GET['search'] ?? '');
$filter = $_GET['filter'] ?? '';

$sql = "SELECT * FROM residents WHERE 1=1";
$params = [];

if ($search) {
    $sql .= " AND (first_name LIKE ? OR last_name LIKE ? OR email LIKE ? OR purok LIKE ?)";
    $params = array_fill(0, 4, "%$search%");
}
if ($filter === 'voter') { $sql .= " AND is_voter=1"; }
if ($filter === 'pwd')   { $sql .= " AND is_pwd=1"; }
if ($filter === 'senior'){ $sql .= " AND is_senior=1"; }
$sql .= " ORDER BY registered_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$residents = $stmt->fetchAll();

$page_title = 'Manage Residents';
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
        <a href="manage_residents.php" class="active">Residents</a>
        <a href="manage_officials.php">Officials</a>
        <a href="manage_documents.php">Documents</a>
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
            <div class="nav-section">Management</div>
            <a href="dashboard.php"><span class="nav-icon">📊</span> Dashboard</a>
            <a href="manage_residents.php" class="active"><span class="nav-icon">👥</span> Residents</a>
            <a href="manage_officials.php"><span class="nav-icon">🏛️</span> Officials</a>
            <a href="manage_documents.php"><span class="nav-icon">📄</span> Documents</a>
            <a href="manage_blotters.php"><span class="nav-icon">📋</span> Blotters</a>
            <a href="manage_projects.php"><span class="nav-icon">🏗️</span> Projects</a>
            <a href="manage_announcements.php"><span class="nav-icon">📢</span> Announcements</a>
            <div class="nav-section">Account</div>
            <a href="../auth/logout.php"><span class="nav-icon">🚪</span> Logout</a>
        </nav>
    </aside>
    <main class="main-content">
        <div class="page-header">
            <h1>Manage Residents</h1>
            <p>View and manage all registered residents in the barangay.</p>
        </div>

        <!-- Filters -->
        <div class="card mb-6">
            <div class="card-body" style="padding:16px 24px;">
                <form method="GET" style="display:flex;gap:12px;align-items:center;flex-wrap:wrap;">
                    <input type="text" name="search" class="form-control" placeholder="Search by name, email, purok..." value="<?= htmlspecialchars($search) ?>" style="max-width:300px;">
                    <select name="filter" class="form-control" style="max-width:160px;">
                        <option value="">All Residents</option>
                        <option value="voter" <?= $filter==='voter'?'selected':'' ?>>Registered Voters</option>
                        <option value="pwd" <?= $filter==='pwd'?'selected':'' ?>>PWD</option>
                        <option value="senior" <?= $filter==='senior'?'selected':'' ?>>Senior Citizens</option>
                    </select>
                    <button type="submit" class="btn btn-primary">Search</button>
                    <?php if ($search || $filter): ?>
                    <a href="manage_residents.php" class="btn btn-outline">Clear</a>
                    <?php endif; ?>
                    <span class="text-muted text-sm" style="margin-left:auto;"><?= count($residents) ?> resident(s) found</span>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>#</th><th>Name</th><th>Email</th><th>Phone</th><th>Purok</th>
                            <th>Gender</th><th>Tags</th><th>Status</th><th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($residents)): ?>
                        <tr><td colspan="9" class="text-center text-muted" style="padding:40px;">No residents found.</td></tr>
                        <?php else: foreach ($residents as $r): ?>
                        <tr>
                            <td class="text-muted text-sm"><?= $r['resident_id'] ?></td>
                            <td><strong><?= htmlspecialchars($r['first_name'].' '.$r['last_name']) ?></strong></td>
                            <td class="text-sm"><?= htmlspecialchars($r['email']) ?></td>
                            <td class="text-sm"><?= htmlspecialchars($r['phone'] ?? '—') ?></td>
                            <td class="text-sm"><?= htmlspecialchars($r['purok'] ?? '—') ?></td>
                            <td class="text-sm"><?= $r['gender'] ?? '—' ?></td>
                            <td>
                                <?php if ($r['is_voter']): ?><span class="badge" style="background:#DBEAFE;color:#1E40AF;margin:1px;">Voter</span><?php endif; ?>
                                <?php if ($r['is_pwd']): ?><span class="badge" style="background:#EDE9FE;color:#5B21B6;margin:1px;">PWD</span><?php endif; ?>
                                <?php if ($r['is_senior']): ?><span class="badge" style="background:#FEF3C7;color:#92400E;margin:1px;">Senior</span><?php endif; ?>
                            </td>
                            <td>
                                <span class="badge <?= $r['is_active'] ? 'badge-active' : 'badge-rejected' ?>">
                                    <?= $r['is_active'] ? 'Active' : 'Inactive' ?>
                                </span>
                            </td>
                            <td>
                                <a href="?toggle=<?= $r['resident_id'] ?>" class="btn btn-sm btn-outline" onclick="return confirm('Toggle status?')"><?= $r['is_active'] ? 'Deactivate' : 'Activate' ?></a>
                                <a href="?delete=<?= $r['resident_id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this resident? This cannot be undone.')">Delete</a>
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
