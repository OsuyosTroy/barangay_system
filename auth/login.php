<?php
session_start();
require_once '../config/database.php';

if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['role'];
    header('Location: ' . ($role === 'admin' ? '../admin/dashboard.php' : ($role === 'official' ? '../official/dashboard.php' : '../resident/dashboard.php')));
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'resident';

    if (empty($email) || empty($password)) {
        $error = 'Please fill in all fields.';
    } else {
        $user = null;
        if ($role === 'admin') {
            $stmt = $pdo->prepare("SELECT * FROM admins WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
        } elseif ($role === 'official') {
            $stmt = $pdo->prepare("SELECT * FROM officials WHERE email = ? AND is_active = 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
        } else {
            $stmt = $pdo->prepare("SELECT * FROM residents WHERE email = ? AND is_active = 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
        }

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user[$role === 'admin' ? 'admin_id' : ($role === 'official' ? 'official_id' : 'resident_id')];
            $_SESSION['role'] = $role;
            $_SESSION['name'] = $user['name'] ?? ($user['first_name'] . ' ' . $user['last_name']);
            $_SESSION['email'] = $user['email'];
            if ($role === 'official') $_SESSION['position'] = $user['position'];

            header('Location: ' . ($role === 'admin' ? '../admin/dashboard.php' : ($role === 'official' ? '../official/dashboard.php' : '../resident/dashboard.php')));
            exit;
        } else {
            $error = 'Invalid email or password.';
        }
    }
}

$page_title = 'Login — Barangay Portal';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $page_title ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../style.css">
</head>
<body>

<div class="auth-wrapper">
    <div class="auth-card">
        <div class="auth-logo">
            <div class="brand-seal">🏛️</div>
            <h2>Barangay Portal</h2>
            <p>Sign in to your account</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" autocomplete="off">
            <!-- Role Selector -->
            <div style="margin-bottom:18px;">
                <label style="font-size:0.85rem;font-weight:500;color:var(--text-light);display:block;margin-bottom:8px;">Login as</label>
                <div class="role-selector">
                    <div class="role-card <?= (($_POST['role']??'resident')==='resident')?'active':'' ?>" onclick="setRole('resident', this)">
                        <div class="role-icon">👤</div>
                        <div class="role-name">Resident</div>
                    </div>
                    <div class="role-card <?= (($_POST['role']??'')==='official')?'active':'' ?>" onclick="setRole('official', this)">
                        <div class="role-icon">🏛️</div>
                        <div class="role-name">Official</div>
                    </div>
                    <div class="role-card <?= (($_POST['role']??'')==='admin')?'active':'' ?>" onclick="setRole('admin', this)">
                        <div class="role-icon">⚙️</div>
                        <div class="role-name">Admin</div>
                    </div>
                </div>
                <input type="hidden" name="role" id="role-input" value="<?= htmlspecialchars($_POST['role'] ?? 'resident') ?>">
            </div>

            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" class="form-control" placeholder="Enter your email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
            </div>

            <div class="form-group">
                <label>Password</label>
                <div class="pw-wrap">
                    <input type="password" name="password" id="pw1" class="form-control" placeholder="Enter your password" required>
                    <button type="button" class="pw-eye" onclick="togglePw('pw1',this)" tabindex="-1"></button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-full" style="margin-top:4px;">Login</button>
        </form>

        <div class="auth-footer">
            Not registered? <a href="register.php">Create an account</a>
            &nbsp;|&nbsp; <a href="../index.php">← Back to Home</a>
        </div>

        <div class="hint-box">
            <strong>🔐 Demo Credentials (password: password123)</strong>
            <div><b>Admin:</b> admin@barangay.gov.ph</div>
            <div><b>Official:</b> kapitan@barangay.gov.ph</div>
            <div><b>Resident:</b> resident@barangay.gov.ph</div>
        </div>
    </div>
</div>

<script>
function eyeOpen() {
    return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>`;
}
function eyeClosed() {
    return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><line x1="1" y1="1" x2="23" y2="23"/></svg>`;
}
function togglePw(id, btn) {
    const input = document.getElementById(id);
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    btn.innerHTML = show ? eyeClosed() : eyeOpen();
    btn.style.color = show ? 'var(--blue-light)' : '';
}
function setRole(role, card) {
    document.getElementById('role-input').value = role;
    document.querySelectorAll('.role-card').forEach(c => c.classList.remove('active'));
    card.classList.add('active');
}
document.querySelectorAll('.pw-eye').forEach(btn => btn.innerHTML = eyeOpen());
</script>
</body>
</html>
