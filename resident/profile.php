<?php
session_start();
require_once '../config/database.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'resident') { header('Location: ../auth/login.php'); exit; }

$uid = $_SESSION['user_id'];
$success = $error = '';

$resident = $pdo->prepare("SELECT * FROM residents WHERE resident_id=?");
$resident->execute([$uid]); $resident = $resident->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $phone = trim($_POST['phone'] ?? '');
        $purok = trim($_POST['purok'] ?? '');
        $addr  = trim($_POST['address'] ?? '');
        $cs    = $_POST['civil_status'] ?? 'Single';
        $voter = isset($_POST['is_voter']) ? 1 : 0;
        $pwd   = isset($_POST['is_pwd']) ? 1 : 0;
        $sr    = isset($_POST['is_senior']) ? 1 : 0;
        $pdo->prepare("UPDATE residents SET phone=?,purok=?,address=?,civil_status=?,is_voter=?,is_pwd=?,is_senior=? WHERE resident_id=?")
            ->execute([$phone,$purok,$addr,$cs,$voter,$pwd,$sr,$uid]);
        $resident = $pdo->prepare("SELECT * FROM residents WHERE resident_id=?");
        $resident->execute([$uid]); $resident = $resident->fetch();
        $_SESSION['name'] = $resident['first_name'] . ' ' . $resident['last_name'];
        $success = 'Profile updated successfully.';
    }
    if (isset($_POST['change_password'])) {
        $old = $_POST['old_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $con = $_POST['confirm_password'] ?? '';
        if (!password_verify($old, $resident['password'])) {
            $error = 'Current password is incorrect.';
        } elseif (strlen($new) < 6) {
            $error = 'New password must be at least 6 characters.';
        } elseif ($new !== $con) {
            $error = 'New passwords do not match.';
        } else {
            $pdo->prepare("UPDATE residents SET password=? WHERE resident_id=?")->execute([password_hash($new, PASSWORD_DEFAULT), $uid]);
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
        <a href="request_document.php">Request Document</a>
        <a href="my_documents.php">My Documents</a>
        <a href="file_blotter.php">File Blotter</a>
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
            <div class="user-role">Resident</div>
        </div>
        <nav class="sidebar-nav">
            <a href="dashboard.php"><span class="nav-icon">📊</span> Dashboard</a>
            <a href="request_document.php"><span class="nav-icon">📄</span> Request Document</a>
            <a href="my_documents.php"><span class="nav-icon">📋</span> My Requests</a>
            <a href="file_blotter.php"><span class="nav-icon">⚠️</span> File a Blotter</a>
            <a href="my_blotters.php"><span class="nav-icon">📝</span> My Blotters</a>
            <a href="announcements.php"><span class="nav-icon">📢</span> Announcements</a>
            <a href="projects.php"><span class="nav-icon">🏗️</span> Projects</a>
            <a href="profile.php" class="active"><span class="nav-icon">👤</span> My Profile</a>
            <a href="../auth/logout.php"><span class="nav-icon">🚪</span> Logout</a>
        </nav>
    </aside>
    <main class="main-content">
        <div class="page-header">
            <h1>My Profile</h1>
            <p>Update your personal information and account settings.</p>
        </div>

        <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-error"><?= $error ?></div><?php endif; ?>

        <div class="two-col">
            <!-- Profile Info -->
            <div class="card">
                <div class="card-header"><h2>Personal Information</h2></div>
                <div class="card-body">
                    <form method="POST">
                        <div class="form-row">
                            <div class="form-group">
                                <label>First Name</label>
                                <input type="text" class="form-control" value="<?= htmlspecialchars($resident['first_name']) ?>" disabled style="background:var(--bg);cursor:not-allowed;">
                            </div>
                            <div class="form-group">
                                <label>Last Name</label>
                                <input type="text" class="form-control" value="<?= htmlspecialchars($resident['last_name']) ?>" disabled style="background:var(--bg);cursor:not-allowed;">
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Email</label>
                                <input type="email" class="form-control" value="<?= htmlspecialchars($resident['email']) ?>" disabled style="background:var(--bg);cursor:not-allowed;">
                            </div>
                            <div class="form-group">
                                <label>Phone Number</label>
                                <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($resident['phone'] ?? '') ?>" placeholder="09XXXXXXXXX">
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Civil Status</label>
                                <select name="civil_status" class="form-control">
                                    <?php foreach (['Single','Married','Widowed','Separated','Divorced'] as $cs): ?>
                                    <option value="<?= $cs ?>" <?= $resident['civil_status']===$cs?'selected':'' ?>><?= $cs ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Purok / Zone</label>
                                <input type="text" name="purok" class="form-control" value="<?= htmlspecialchars($resident['purok'] ?? '') ?>" placeholder="e.g. Purok 1">
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Complete Address</label>
                            <input type="text" name="address" class="form-control" value="<?= htmlspecialchars($resident['address'] ?? '') ?>">
                        </div>
                        <div style="margin-bottom:16px;">
                            <label style="font-size:0.85rem;font-weight:500;color:var(--text-light);display:block;margin-bottom:8px;">Special Classifications</label>
                            <div class="form-check"><input type="checkbox" name="is_voter" id="voter" <?= $resident['is_voter']?'checked':'' ?>><label for="voter">Registered Voter</label></div>
                            <div class="form-check"><input type="checkbox" name="is_pwd" id="pwd" <?= $resident['is_pwd']?'checked':'' ?>><label for="pwd">PWD</label></div>
                            <div class="form-check"><input type="checkbox" name="is_senior" id="senior" <?= $resident['is_senior']?'checked':'' ?>><label for="senior">Senior Citizen</label></div>
                        </div>
                        <button type="submit" name="update_profile" class="btn btn-primary btn-full">Update Profile</button>
                    </form>
                </div>
            </div>

            <!-- Change Password -->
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
                                <input type="password" name="new_password" id="pw2" class="form-control" placeholder="Min. 6 characters" required>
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

                    <!-- Resident Info Card -->
                    <div style="margin-top:24px;padding:16px;background:var(--bg);border-radius:var(--radius);border:1px solid var(--border);">
                        <div style="font-size:0.8rem;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:var(--gray);margin-bottom:10px;">Account Info</div>
                        <div style="font-size:0.85rem;color:var(--text-light);line-height:2;">
                            <div>📅 Registered: <strong><?= date('F j, Y', strtotime($resident['registered_at'])) ?></strong></div>
                            <div>🎂 Birthdate: <strong><?= $resident['birthdate'] ? date('F j, Y', strtotime($resident['birthdate'])) : '—' ?></strong></div>
                            <div>⚧ Gender: <strong><?= $resident['gender'] ?? '—' ?></strong></div>
                            <div>💍 Civil Status: <strong><?= $resident['civil_status'] ?></strong></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>
<script>
function eyeOpen() { return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>`; }
function eyeClosed() { return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><line x1="1" y1="1" x2="23" y2="23"/></svg>`; }
function togglePw(id, btn) {
    const input = document.getElementById(id);
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    btn.innerHTML = show ? eyeClosed() : eyeOpen();
    btn.style.color = show ? 'var(--blue-light)' : '';
}
document.querySelectorAll('.pw-eye').forEach(btn => btn.innerHTML = eyeOpen());
</script>
<?php include '../config/footer.php'; ?>
</body>
</html>
