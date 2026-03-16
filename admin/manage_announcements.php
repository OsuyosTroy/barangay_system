<?php
session_start();
require_once '../config/database.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { header('Location: ../auth/login.php'); exit; }

$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save_announcement'])) {
        $aid      = (int)($_POST['announcement_id'] ?? 0);
        $title    = trim($_POST['title']);
        $content  = trim($_POST['content']);
        $category = $_POST['category'];
        $pinned   = isset($_POST['is_pinned']) ? 1 : 0;
        $expires  = !empty($_POST['expires_at']) ? $_POST['expires_at'] : null;

        if (empty($title) || empty($content)) {
            $error = 'Title and content are required.';
        } elseif ($aid) {
            $pdo->prepare("UPDATE announcements SET title=?,content=?,category=?,is_pinned=?,expires_at=? WHERE announcement_id=?")
                ->execute([$title, $content, $category, $pinned, $expires, $aid]);
            $success = 'Announcement updated.';
        } else {
            $pdo->prepare("INSERT INTO announcements (title,content,category,is_pinned,expires_at,posted_by) VALUES (?,?,?,?,?,?)")
                ->execute([$title, $content, $category, $pinned, $expires, $_SESSION['user_id']]);
            $success = 'Announcement posted.';
        }
    }
    if (isset($_POST['delete_ann'])) {
        $pdo->prepare("DELETE FROM announcements WHERE announcement_id=?")->execute([(int)$_POST['announcement_id']]);
        $success = 'Announcement deleted.';
    }
}

$announcements = $pdo->query("SELECT * FROM announcements ORDER BY is_pinned DESC, posted_at DESC")->fetchAll();
$page_title = 'Manage Announcements';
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
        <a href="manage_projects.php">Projects</a>
        <a href="manage_announcements.php" class="active">Announcements</a>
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
            <a href="manage_projects.php"><span class="nav-icon">🏗️</span> Projects</a>
            <a href="manage_announcements.php" class="active"><span class="nav-icon">📢</span> Announcements</a>
            <a href="../auth/logout.php"><span class="nav-icon">🚪</span> Logout</a>
        </nav>
    </aside>
    <main class="main-content">
        <div class="page-header flex-between">
            <div>
                <h1>Announcements</h1>
                <p>Post and manage barangay announcements, events, and advisories.</p>
            </div>
            <button class="btn btn-primary" onclick="openAnnModal()">+ Post Announcement</button>
        </div>

        <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-error"><?= $error ?></div><?php endif; ?>

        <div class="announcement-grid">
            <?php if (empty($announcements)): ?>
            <div class="empty-state"><div class="es-icon">📢</div><h3>No announcements yet.</h3></div>
            <?php else: foreach ($announcements as $ann): 
                $catmap = ['Emergency'=>'emergency','Health'=>'health','Announcement'=>''];
                $cardCls = $ann['is_pinned'] ? 'pinned' : ($catmap[$ann['category']] ?? '');
            ?>
            <div class="announcement-card <?= $cardCls ?>" style="display:flex;justify-content:space-between;align-items:flex-start;gap:16px;">
                <div style="flex:1;">
                    <?php if ($ann['is_pinned']): ?>
                        <span class="badge" style="background:#FDF3D0;color:#92400E;margin-bottom:8px;display:inline-block;">📌 Pinned</span>
                    <?php endif; ?>
                    <h3><?= htmlspecialchars($ann['title']) ?></h3>
                    <p style="margin-top:6px;"><?= htmlspecialchars($ann['content']) ?></p>
                    <div class="announcement-meta" style="margin-top:10px;">
                        <span class="badge" style="background:var(--bg2);color:var(--text-light);"><?= $ann['category'] ?></span>
                        <span><?= date('M j, Y g:i A', strtotime($ann['posted_at'])) ?></span>
                        <?php if ($ann['expires_at']): ?>
                            <span style="color:var(--red);">Expires: <?= date('M j, Y', strtotime($ann['expires_at'])) ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                <div style="display:flex;flex-direction:column;gap:6px;flex-shrink:0;">
                    <button class="btn btn-sm btn-outline" onclick='editAnn(<?= json_encode($ann) ?>)'>Edit</button>
                    <form method="POST" onsubmit="return confirm('Delete this announcement?')">
                        <input type="hidden" name="announcement_id" value="<?= $ann['announcement_id'] ?>">
                        <button name="delete_ann" class="btn btn-sm btn-danger" style="width:100%;">Delete</button>
                    </form>
                </div>
            </div>
            <?php endforeach; endif; ?>
        </div>
    </main>
</div>

<!-- Modal -->
<div id="ann-modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:999;align-items:center;justify-content:center;">
    <div style="background:var(--white);border-radius:var(--radius-lg);padding:32px;width:100%;max-width:560px;box-shadow:var(--shadow-lg);max-height:90vh;overflow-y:auto;">
        <h3 id="am-title" style="font-family:'Syne',sans-serif;margin-bottom:20px;">Post Announcement</h3>
        <form method="POST">
            <input type="hidden" name="announcement_id" id="am-id" value="0">
            <div class="form-group">
                <label>Title *</label>
                <input type="text" name="title" id="am-name" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Content *</label>
                <textarea name="content" id="am-content" class="form-control" rows="4" required></textarea>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Category</label>
                    <select name="category" id="am-cat" class="form-control">
                        <?php foreach (['Announcement','Event','Project','Health','Safety','Emergency'] as $c): ?>
                        <option value="<?= $c ?>"><?= $c ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Expiration Date (optional)</label>
                    <input type="date" name="expires_at" id="am-exp" class="form-control">
                </div>
            </div>
            <div class="form-check" style="margin-bottom:18px;">
                <input type="checkbox" name="is_pinned" id="am-pin">
                <label for="am-pin">📌 Pin this announcement to the top</label>
            </div>
            <div style="display:flex;gap:10px;justify-content:flex-end;">
                <button type="button" class="btn btn-outline" onclick="document.getElementById('ann-modal').style.display='none'">Cancel</button>
                <button type="submit" name="save_announcement" class="btn btn-primary">Publish</button>
            </div>
        </form>
    </div>
</div>
<script>
function openAnnModal() {
    document.getElementById('am-title').textContent = 'Post Announcement';
    document.getElementById('am-id').value = 0;
    ['am-name','am-content','am-exp'].forEach(id => document.getElementById(id).value = '');
    document.getElementById('am-cat').value = 'Announcement';
    document.getElementById('am-pin').checked = false;
    document.getElementById('ann-modal').style.display = 'flex';
}
function editAnn(a) {
    document.getElementById('am-title').textContent = 'Edit Announcement';
    document.getElementById('am-id').value = a.announcement_id;
    document.getElementById('am-name').value = a.title;
    document.getElementById('am-content').value = a.content;
    document.getElementById('am-cat').value = a.category;
    document.getElementById('am-exp').value = a.expires_at || '';
    document.getElementById('am-pin').checked = a.is_pinned == 1;
    document.getElementById('ann-modal').style.display = 'flex';
}
document.getElementById('ann-modal').addEventListener('click', function(e){ if(e.target===this) this.style.display='none'; });
</script>
<?php include '../config/footer.php'; ?>
</body>
</html>
