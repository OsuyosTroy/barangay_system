<?php
session_start();
require_once '../config/database.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { header('Location: ../auth/login.php'); exit; }

$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_official'])) {
        $name     = trim($_POST['name']);
        $email    = trim($_POST['email']);
        $phone    = trim($_POST['phone']);
        $position = $_POST['position'];
        $ts       = $_POST['term_start'];
        $te       = $_POST['term_end'];
        $pw       = $_POST['password'];
        if (empty($name)||empty($email)||empty($position)||empty($pw)) {
            $error = 'Please fill in all required fields.';
        } else {
            try {
                $hash = password_hash($pw, PASSWORD_DEFAULT);
                $pdo->prepare("INSERT INTO officials (name,email,phone,position,term_start,term_end,password) VALUES (?,?,?,?,?,?,?)")
                    ->execute([$name,$email,$phone,$position,$ts,$te,$hash]);
                $success = 'Official added successfully.';
            } catch (Exception $e) { $error = 'Email already exists.'; }
        }
    }
    if (isset($_POST['toggle_official'])) {
        $pdo->prepare("UPDATE officials SET is_active=NOT is_active WHERE official_id=?")->execute([(int)$_POST['official_id']]);
        $success = 'Official status updated.';
    }
}

$officials = $pdo->query("SELECT * FROM officials ORDER BY is_active DESC, position")->fetchAll();

$page_title = 'Manage Officials';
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
        <a href="manage_residents.php">Residents</a>
        <a href="manage_officials.php" class="active">Officials</a>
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
            <a href="dashboard.php"><span class="nav-icon">📊</span> Dashboard</a>
            <a href="manage_residents.php"><span class="nav-icon">👥</span> Residents</a>
            <a href="manage_officials.php" class="active"><span class="nav-icon">🏛️</span> Officials</a>
            <a href="manage_documents.php"><span class="nav-icon">📄</span> Documents</a>
            <a href="manage_blotters.php"><span class="nav-icon">📋</span> Blotters</a>
            <a href="manage_projects.php"><span class="nav-icon">🏗️</span> Projects</a>
            <a href="manage_announcements.php"><span class="nav-icon">📢</span> Announcements</a>
            <a href="../auth/logout.php"><span class="nav-icon">🚪</span> Logout</a>
        </nav>
    </aside>
    <main class="main-content">
        <div class="page-header flex-between">
            <div>
                <h1>Barangay Officials</h1>
                <p>Manage elected and appointed barangay officials.</p>
            </div>
            <button class="btn btn-primary" onclick="document.getElementById('add-modal').style.display='flex'">+ Add Official</button>
        </div>

        <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-error"><?= $error ?></div><?php endif; ?>

        <div class="card">
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Name</th><th>Position</th><th>Email</th><th>Phone</th><th>Term</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                        <?php if (empty($officials)): ?>
                        <tr><td colspan="7" class="text-center text-muted" style="padding:40px;">No officials added yet.</td></tr>
                        <?php else: foreach ($officials as $off): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($off['name']) ?></strong></td>
                            <td><?= $off['position'] ?></td>
                            <td class="text-sm"><?= htmlspecialchars($off['email']) ?></td>
                            <td class="text-sm"><?= htmlspecialchars($off['phone'] ?? '—') ?></td>
                            <td class="text-sm text-muted">
                                <?= $off['term_start'] ? date('Y', strtotime($off['term_start'])) . '–' . date('Y', strtotime($off['term_end'])) : '—' ?>
                            </td>
                            <td><span class="badge <?= $off['is_active'] ? 'badge-active' : 'badge-rejected' ?>"><?= $off['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                            <td>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="official_id" value="<?= $off['official_id'] ?>">
                                    <button name="toggle_official" class="btn btn-sm btn-outline" onclick="return confirm('Toggle official status?')"><?= $off['is_active'] ? 'Deactivate' : 'Activate' ?></button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<!-- Add Official Modal -->
<div id="add-modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:999;align-items:center;justify-content:center;">
    <div style="background:var(--white);border-radius:var(--radius-lg);padding:32px;width:100%;max-width:540px;box-shadow:var(--shadow-lg);max-height:90vh;overflow-y:auto;">
        <h3 style="font-family:'Syne',sans-serif;margin-bottom:20px;">Add Barangay Official</h3>
        <form method="POST">
            <div class="form-row">
                <div class="form-group">
                    <label>Full Name *</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Position *</label>
                    <select name="position" class="form-control" required>
                        <option value="">Select</option>
                        <?php foreach (['Barangay Captain','Barangay Secretary','Barangay Treasurer','Kagawad','SK Chairman','SK Kagawad','Lupon Member'] as $p): ?>
                        <option value="<?= $p ?>"><?= $p ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Email *</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Phone</label>
                    <input type="text" name="phone" class="form-control">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Term Start</label>
                    <input type="date" name="term_start" class="form-control">
                </div>
                <div class="form-group">
                    <label>Term End</label>
                    <input type="date" name="term_end" class="form-control">
                </div>
            </div>
            <div class="form-group">
                <label>Password *</label>
                <input type="password" name="password" class="form-control" placeholder="Temporary password" required>
            </div>
            <div style="display:flex;gap:10px;justify-content:flex-end;">
                <button type="button" class="btn btn-outline" onclick="document.getElementById('add-modal').style.display='none'">Cancel</button>
                <button type="submit" name="add_official" class="btn btn-primary">Add Official</button>
            </div>
        </form>
    </div>
</div>
<script>
document.getElementById('add-modal').addEventListener('click', function(e){ if(e.target===this) this.style.display='none'; });
</script>
<?php include '../config/footer.php'; ?>
</body>
</html>
