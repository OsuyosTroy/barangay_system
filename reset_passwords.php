<?php
/**
 * RESET PASSWORDS UTILITY
 * Sets all accounts to password: password123
 * DELETE THIS FILE AFTER USE!
 */
require_once 'config/database.php';

$hash = password_hash('password123', PASSWORD_DEFAULT);

$pdo->prepare("UPDATE admins SET password=?")->execute([$hash]);
$pdo->prepare("UPDATE officials SET password=?")->execute([$hash]);
$pdo->prepare("UPDATE residents SET password=?")->execute([$hash]);

echo '<div style="font-family:sans-serif;padding:40px;max-width:500px;margin:60px auto;border:2px solid #1A3A6B;border-radius:12px;text-align:center;">
    <h2 style="color:#1A3A6B;">✅ Passwords Reset!</h2>
    <p style="color:#5A6480;margin:16px 0;">All accounts have been reset to: <strong>password123</strong></p>
    <table style="width:100%;border-collapse:collapse;margin:20px 0;font-size:0.9rem;text-align:left;">
        <tr style="background:#F2F5FA;"><th style="padding:10px;">Role</th><th style="padding:10px;">Email</th><th style="padding:10px;">Password</th></tr>
        <tr><td style="padding:10px;">Admin</td><td style="padding:10px;">admin@barangay.gov.ph</td><td style="padding:10px;">password123</td></tr>
        <tr style="background:#F2F5FA;"><td style="padding:10px;">Official</td><td style="padding:10px;">kapitan@barangay.gov.ph</td><td style="padding:10px;">password123</td></tr>
        <tr><td style="padding:10px;">Resident</td><td style="padding:10px;">resident@barangay.gov.ph</td><td style="padding:10px;">password123</td></tr>
    </table>
    <p style="color:#C0392B;font-size:0.85rem;font-weight:600;">⚠️ Please delete this file immediately after use!</p>
    <a href="auth/login.php" style="display:inline-block;margin-top:16px;background:#1A3A6B;color:#fff;padding:10px 24px;border-radius:8px;text-decoration:none;font-weight:600;">Go to Login</a>
</div>';
?>
