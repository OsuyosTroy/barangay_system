<?php
session_start();
require_once '../config/database.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { header('Location: ../auth/login.php'); exit; }

$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save_project'])) {
        $pid    = (int)($_POST['project_id'] ?? 0);
        $title  = trim($_POST['title']);
        $desc   = trim($_POST['description'] ?? '');
        $budget = (float)($_POST['budget'] ?? 0);
        $status = $_POST['status'];
        $sd     = $_POST['start_date'];
        $ed     = $_POST['end_date'];
        if (empty($title)) { $error = 'Title is required.'; }
        elseif ($pid) {
            $pdo->prepare("UPDATE projects SET title=?,description=?,budget=?,status=?,start_date=?,end_date=? WHERE project_id=?")
                ->execute([$title,$desc,$budget,$status,$sd,$ed,$pid]);
            $success = 'Project updated.';
        } else {
            $pdo->prepare("INSERT INTO projects (title,description,budget,status,start_date,end_date,created_by) VALUES (?,?,?,?,?,?,?)")
                ->execute([$title,$desc,$budget,$status,$sd,$ed,$_SESSION['user_id']]);
            $success = 'Project added.';
        }
    }
    if (isset($_POST['delete_project'])) {
        $pdo->prepare("DELETE FROM projects WHERE project_id=?")->execute([(int)$_POST['project_id']]);
        $success = 'Project deleted.';
    }
}

$projects = $pdo->query("SELECT * FROM projects ORDER BY created_at DESC")->fetchAll();
$page_title = 'Manage Projects';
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
        <a href="manage_officials.php">Officials</a>
        <a href="manage_documents.php">Documents</a>
        <a href="manage_blotters.php">Blotters</a>
        <a href="manage_projects.php" class="active">Projects</a>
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
            <a href="manage_officials.php"><span class="nav-icon">🏛️</span> Officials</a>
            <a href="manage_documents.php"><span class="nav-icon">📄</span> Documents</a>
            <a href="manage_blotters.php"><span class="nav-icon">📋</span> Blotters</a>
            <a href="manage_projects.php" class="active"><span class="nav-icon">🏗️</span> Projects</a>
            <a href="manage_announcements.php"><span class="nav-icon">📢</span> Announcements</a>
            <a href="../auth/logout.php"><span class="nav-icon">🚪</span> Logout</a>
        </nav>
    </aside>
    <main class="main-content">
        <div class="page-header flex-between">
            <div>
                <h1>Barangay Projects</h1>
                <p>Track infrastructure projects and community programs.</p>
            </div>
            <button class="btn btn-primary" onclick="openProjectModal()">+ Add Project</button>
        </div>

        <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-error"><?= $error ?></div><?php endif; ?>

        <div class="card">
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Project</th><th>Budget</th><th>Status</th><th>Duration</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php if (empty($projects)): ?>
                        <tr><td colspan="5" class="text-center text-muted" style="padding:40px;">No projects added yet.</td></tr>
                        <?php else: foreach ($projects as $p): ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($p['title']) ?></strong><br>
                                <span class="text-sm text-muted"><?= htmlspecialchars(substr($p['description']??'',0,60)) ?>...</span>
                            </td>
                            <td><?= $p['budget'] ? '₱ ' . number_format($p['budget'],2) : '—' ?></td>
                            <td><span class="badge badge-<?= strtolower($p['status']) ?>"><?= $p['status'] ?></span></td>
                            <td class="text-sm text-muted">
                                <?= $p['start_date'] ? date('M j, Y', strtotime($p['start_date'])) : '—' ?>
                                <?= $p['end_date'] ? ' → ' . date('M j, Y', strtotime($p['end_date'])) : '' ?>
                            </td>
                            <td>
                                <button class="btn btn-sm btn-outline" onclick='editProject(<?= json_encode($p) ?>)'>Edit</button>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this project?')">
                                    <input type="hidden" name="project_id" value="<?= $p['project_id'] ?>">
                                    <button name="delete_project" class="btn btn-sm btn-danger">Delete</button>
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

<div id="project-modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:999;align-items:center;justify-content:center;">
    <div style="background:var(--white);border-radius:var(--radius-lg);padding:32px;width:100%;max-width:540px;box-shadow:var(--shadow-lg);">
        <h3 id="pm-title" style="font-family:'Syne',sans-serif;margin-bottom:20px;">Add Project</h3>
        <form method="POST">
            <input type="hidden" name="project_id" id="pm-id" value="0">
            <div class="form-group">
                <label>Project Title *</label>
                <input type="text" name="title" id="pm-name" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" id="pm-desc" class="form-control" rows="3"></textarea>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Budget (₱)</label>
                    <input type="number" name="budget" id="pm-budget" class="form-control" step="0.01" min="0">
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" id="pm-status" class="form-control">
                        <option value="Planned">Planned</option>
                        <option value="Ongoing">Ongoing</option>
                        <option value="Completed">Completed</option>
                        <option value="Suspended">Suspended</option>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Start Date</label>
                    <input type="date" name="start_date" id="pm-sd" class="form-control">
                </div>
                <div class="form-group">
                    <label>End Date</label>
                    <input type="date" name="end_date" id="pm-ed" class="form-control">
                </div>
            </div>
            <div style="display:flex;gap:10px;justify-content:flex-end;">
                <button type="button" class="btn btn-outline" onclick="document.getElementById('project-modal').style.display='none'">Cancel</button>
                <button type="submit" name="save_project" class="btn btn-primary">Save Project</button>
            </div>
        </form>
    </div>
</div>
<script>
function openProjectModal(p) {
    document.getElementById('pm-title').textContent = 'Add Project';
    document.getElementById('pm-id').value = 0;
    ['pm-name','pm-desc','pm-budget','pm-sd','pm-ed'].forEach(id => document.getElementById(id).value = '');
    document.getElementById('pm-status').value = 'Planned';
    document.getElementById('project-modal').style.display = 'flex';
}
function editProject(p) {
    document.getElementById('pm-title').textContent = 'Edit Project';
    document.getElementById('pm-id').value = p.project_id;
    document.getElementById('pm-name').value = p.title;
    document.getElementById('pm-desc').value = p.description || '';
    document.getElementById('pm-budget').value = p.budget || '';
    document.getElementById('pm-status').value = p.status;
    document.getElementById('pm-sd').value = p.start_date || '';
    document.getElementById('pm-ed').value = p.end_date || '';
    document.getElementById('project-modal').style.display = 'flex';
}
document.getElementById('project-modal').addEventListener('click', function(e){ if(e.target===this) this.style.display='none'; });
</script>
<?php include '../config/footer.php'; ?>
</body>
</html>
