<?php
session_start();
require_once '../config/database.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'official') { header('Location: ../auth/login.php'); exit; }

$uid = $_SESSION['user_id'];
$success = $error = '';

$official = $pdo->prepare("SELECT * FROM officials WHERE official_id=?");
$official->execute([$uid]); $official = $official->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $phone = trim($_POST['phone'] ?? '');
        $pdo->prepare("UPDATE officials SET phone=? WHERE official_id=?")->execute([$phone, $uid]);
        $success = 'Profile updated.';
        $official['phone'] = $phone;
    }
    if (isset($_POST['change_password'])) {
        $old = $_POST['old_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $con = $_POST['confirm_password'] ?? '';
        if (!password_verify($old, $official['password'])) { $error = 'Current password is incorrect.'; }
        elseif (strlen($new) < 6) { $error = 'New password must be at least 6 characters.'; }
        elseif ($new !== $con) { $error = 'Passwords do not match.'; }
        else {
            $pdo->prepare("UPDATE officials SET password=? WHERE official_id=?")->execute([password_hash($new, PASSWORD_DEFAULT), $uid]);
            $success = 'Password changed successfully.';
        }
    }
}

$page_title = 'My Profile';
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
        <a href="announcements.php">Announcements</a>
        <a href="profile.php" class="active">Profile</a>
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
            <a href="announcements.php"><span class="nav-icon">📢</span> Announcements</a>
            <a href="profile.php" class="active"><span class="nav-icon">👤</span> My Profile</a>
            <a href="../auth/logout.php"><span class="nav-icon">🚪</span> Logout</a>
        </nav>
    </aside>
    <main class="main-content">
        <div class="page-header">
            <h1>My Profile</h1>
            <p>Manage your official account information.</p>
        </div>

        <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-error"><?= $error ?></div><?php endif; ?>

        <div class="two-col">
            <div class="card">
                <div class="card-header"><h2>Official Information</h2></div>
                <div class="card-body">
                    <form method="POST">
                        <div class="form-group">
                            <label>Full Name</label>
                            <input type="text" class="form-control" value="<?= htmlspecialchars($official['name']) ?>" disabled style="background:var(--bg);cursor:not-allowed;">
                        </div>
                        <div class="form-group">
                            <label>Position</label>
                            <input type="text" class="form-control" value="<?= htmlspecialchars($official['position']) ?>" disabled style="background:var(--bg);cursor:not-allowed;">
                        </div>
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" class="form-control" value="<?= htmlspecialchars($official['email']) ?>" disabled style="background:var(--bg);cursor:not-allowed;">
                        </div>
                        <div class="form-group">
                            <label>Phone Number</label>
                            <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($official['phone'] ?? '') ?>">
                        </div>
                        <div style="padding:14px;background:var(--bg);border-radius:var(--radius);font-size:0.85rem;margin-bottom:16px;">
                            <div style="color:var(--gray);font-weight:700;font-size:0.75rem;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:8px;">Term of Office</div>
                            <div><?= $official['term_start'] ? date('F j, Y', strtotime($official['term_start'])) . ' → ' . date('F j, Y', strtotime($official['term_end'])) : 'Not specified' ?></div>
                        </div>
                        <button type="submit" name="update_profile" class="btn btn-primary btn-full">Update Profile</button>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h2>Change Password</h2></div>
                <div class="card-body">
                    <form method="POST">
                        <div class="form-group">
                            <label>Current Password</label>
                            <div class="pw-wrap">
                                <input type="password" name="old_password" id="pw1" class="form-control" required>
                                <button type="button" class="pw-eye" onclick="togglePw('pw1',this)" tabindex="-1"></button>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>New Password</label>
                            <div class="pw-wrap">
                                <input type="password" name="new_password" id="pw2" class="form-control" required>
                                <button type="button" class="pw-eye" onclick="togglePw('pw2',this)" tabindex="-1"></button>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Confirm New Password</label>
                            <div class="pw-wrap">
                                <input type="password" name="confirm_password" id="pw3" class="form-control" required>
                                <button type="button" class="pw-eye" onclick="togglePw('pw3',this)" tabindex="-1"></button>
                            </div>
                        </div>
                        <button type="submit" name="change_password" class="btn btn-primary btn-full">Change Password</button>
                    </form>
                </div>
            </div>
        </div>
    </main>
</div>
<script>
function eyeOpen() { return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>`; }
function eyeClosed() { return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><line x1="1" y1="1" x2="23" y2="23"/></svg>`; }
function togglePw(id, btn) {
    const input = document.getElementById(id); const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    btn.innerHTML = show ? eyeClosed() : eyeOpen();
    btn.style.color = show ? 'var(--blue-light)' : '';
}
document.querySelectorAll('.pw-eye').forEach(btn => btn.innerHTML = eyeOpen());
</script>
<?php include '../config/footer.php'; ?>
</body>
</html>
