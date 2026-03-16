<?php
session_start();
require_once '../config/database.php';

if (isset($_SESSION['user_id'])) {
    header('Location: ../resident/dashboard.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name  = trim($_POST['first_name'] ?? '');
    $last_name   = trim($_POST['last_name'] ?? '');
    $middle_name = trim($_POST['middle_name'] ?? '');
    $email       = trim($_POST['email'] ?? '');
    $phone       = trim($_POST['phone'] ?? '');
    $birthdate   = $_POST['birthdate'] ?? '';
    $gender      = $_POST['gender'] ?? '';
    $civil_status = $_POST['civil_status'] ?? 'Single';
    $purok       = trim($_POST['purok'] ?? '');
    $address     = trim($_POST['address'] ?? '');
    $password    = $_POST['password'] ?? '';
    $confirm     = $_POST['confirm_password'] ?? '';
    $is_voter    = isset($_POST['is_voter']) ? 1 : 0;
    $is_pwd      = isset($_POST['is_pwd']) ? 1 : 0;
    $is_senior   = isset($_POST['is_senior']) ? 1 : 0;

    if (empty($first_name) || empty($last_name) || empty($email) || empty($password) || empty($address)) {
        $error = 'Please fill in all required fields.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $check = $pdo->prepare("SELECT COUNT(*) FROM residents WHERE email = ?");
        $check->execute([$email]);
        if ($check->fetchColumn() > 0) {
            $error = 'This email is already registered.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO residents (first_name, last_name, middle_name, email, phone, password, birthdate, gender, civil_status, purok, address, is_voter, is_pwd, is_senior) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->execute([$first_name, $last_name, $middle_name, $email, $phone, $hash, $birthdate, $gender, $civil_status, $purok, $address, $is_voter, $is_pwd, $is_senior]);
            $success = 'Registration successful! You can now <a href="login.php">login here</a>.';
        }
    }
}

$page_title = 'Register — Barangay Portal';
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
<style>
.register-wrapper {
    min-height: 100vh;
    background: linear-gradient(135deg, var(--dark) 0%, var(--blue) 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 32px 16px;
}
.register-card {
    background: var(--white);
    border-radius: var(--radius-lg);
    box-shadow: var(--shadow-lg);
    width: 100%;
    max-width: 680px;
    padding: 40px;
}
.reg-header {
    text-align: center;
    margin-bottom: 28px;
}
.reg-header .brand-seal {
    width: 62px; height: 62px;
    background: linear-gradient(135deg, var(--blue) 0%, var(--blue-mid) 100%);
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.7rem;
    margin: 0 auto 12px;
    box-shadow: 0 4px 16px rgba(26,58,107,0.25);
}
.reg-header h2 { font-size: 1.3rem; color: var(--dark); }
.reg-header p  { color: var(--text-light); font-size: 0.88rem; margin-top: 3px; }
.section-label {
    font-size: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: var(--blue-mid);
    border-bottom: 2px solid var(--bg2);
    padding-bottom: 6px;
    margin: 22px 0 16px;
}
</style>
</head>
<body>
<div class="register-wrapper">
    <div class="register-card">
        <div class="reg-header">
            <div class="brand-seal">🏛️</div>
            <h2>Resident Registration</h2>
            <p>Create your Barangay Portal account</p>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success"><?= $success ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if (!$success): ?>
        <form method="POST" autocomplete="off">
            <div class="section-label">Personal Information</div>
            <div class="form-row-3">
                <div class="form-group">
                    <label>First Name *</label>
                    <input type="text" name="first_name" class="form-control" placeholder="Juan" value="<?= htmlspecialchars($_POST['first_name'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Middle Name</label>
                    <input type="text" name="middle_name" class="form-control" placeholder="Optional" value="<?= htmlspecialchars($_POST['middle_name'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Last Name *</label>
                    <input type="text" name="last_name" class="form-control" placeholder="dela Cruz" value="<?= htmlspecialchars($_POST['last_name'] ?? '') ?>" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Birthdate</label>
                    <input type="date" name="birthdate" class="form-control" value="<?= htmlspecialchars($_POST['birthdate'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Gender</label>
                    <select name="gender" class="form-control">
                        <option value="">Select</option>
                        <option value="Male" <?= (($_POST['gender']??'')==='Male')?'selected':'' ?>>Male</option>
                        <option value="Female" <?= (($_POST['gender']??'')==='Female')?'selected':'' ?>>Female</option>
                        <option value="Other" <?= (($_POST['gender']??'')==='Other')?'selected':'' ?>>Other</option>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Civil Status</label>
                    <select name="civil_status" class="form-control">
                        <?php foreach (['Single','Married','Widowed','Separated','Divorced'] as $cs): ?>
                        <option value="<?= $cs ?>" <?= (($_POST['civil_status']??'Single')===$cs)?'selected':'' ?>><?= $cs ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Purok / Zone</label>
                    <input type="text" name="purok" class="form-control" placeholder="e.g. Purok 3" value="<?= htmlspecialchars($_POST['purok'] ?? '') ?>">
                </div>
            </div>
            <div class="form-group">
                <label>Complete Address *</label>
                <input type="text" name="address" class="form-control" placeholder="House No., Street, Barangay" value="<?= htmlspecialchars($_POST['address'] ?? '') ?>" required>
            </div>

            <div class="section-label">Contact & Account</div>
            <div class="form-row">
                <div class="form-group">
                    <label>Email Address *</label>
                    <input type="email" name="email" class="form-control" placeholder="you@email.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="text" name="phone" class="form-control" placeholder="09XXXXXXXXX" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Password *</label>
                    <div class="pw-wrap">
                        <input type="password" name="password" id="pw1" class="form-control" placeholder="Min. 6 characters" required>
                        <button type="button" class="pw-eye" onclick="togglePw('pw1',this)" tabindex="-1"></button>
                    </div>
                </div>
                <div class="form-group">
                    <label>Confirm Password *</label>
                    <div class="pw-wrap">
                        <input type="password" name="confirm_password" id="pw2" class="form-control" placeholder="Repeat password" required>
                        <button type="button" class="pw-eye" onclick="togglePw('pw2',this)" tabindex="-1"></button>
                    </div>
                </div>
            </div>

            <div class="section-label">Special Classifications</div>
            <div style="display:flex; gap:20px; flex-wrap:wrap;">
                <div class="form-check">
                    <input type="checkbox" name="is_voter" id="voter" <?= isset($_POST['is_voter'])?'checked':'' ?>>
                    <label for="voter">Registered Voter</label>
                </div>
                <div class="form-check">
                    <input type="checkbox" name="is_pwd" id="pwd" <?= isset($_POST['is_pwd'])?'checked':'' ?>>
                    <label for="pwd">PWD (Person with Disability)</label>
                </div>
                <div class="form-check">
                    <input type="checkbox" name="is_senior" id="senior" <?= isset($_POST['is_senior'])?'checked':'' ?>>
                    <label for="senior">Senior Citizen</label>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-full" style="margin-top:24px;">Create Account</button>
        </form>
        <?php endif; ?>

        <div class="auth-footer" style="margin-top:18px;">
            Already have an account? <a href="login.php">Login here</a>
            &nbsp;|&nbsp; <a href="../index.php">← Back to Home</a>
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
document.querySelectorAll('.pw-eye').forEach(btn => btn.innerHTML = eyeOpen());
</script>
</body>
</html>
