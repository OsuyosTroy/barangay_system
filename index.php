<?php
session_start();
require 'config/database.php';

// Redirect logged-in users
if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['role'];
    if ($role === 'admin')    header('Location: admin/dashboard.php');
    elseif ($role === 'official') header('Location: official/dashboard.php');
    else header('Location: resident/dashboard.php');
    exit;
}

// Fetch officials for display
$officials = $pdo->query("SELECT name, position FROM officials 
WHERE is_active = 1 
ORDER BY FIELD(position,'Barangay Captain','Barangay Secretary','Barangay Treasurer','Kagawad') 
LIMIT 6")->fetchAll(PDO::FETCH_ASSOC);

// Fetch pinned/recent announcements
$announcements = $pdo->query("SELECT * FROM announcements 
ORDER BY is_pinned DESC, posted_at DESC 
LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);

$page_title = 'Barangay Management System';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $page_title ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
</head>
<body>

<!-- HERO -->
<section class="hero">
    <div class="hero-content">
        <div class="hero-seal">🏛️</div>
        <h1>Barangay <span>Digital</span> Portal</h1>
        <p>Request documents, file blotter reports, stay updated — all in one place. Your barangay services, now online.</p>
        <div class="hero-buttons">
            <a href="auth/register.php" class="btn-hero-primary">Register as Resident</a>
            <a href="auth/login.php" class="btn-hero-outline">Login to Your Account</a>
        </div>
    </div>
</section>

<!-- FEATURES -->
<section class="features-section">
    <div class="features-inner">
        <h2 class="section-title">What You Can Do Here</h2>
        <p class="section-sub">A complete digital barangay experience for all residents.</p>
        <div class="feature-cards">
            <div class="feature-card">
                <span class="fc-icon">📄</span>
                <h3>Document Requests</h3>
                <p>Request Barangay Clearance, Certificates of Residency, Indigency, Good Moral, and more — tracked online.</p>
            </div>
            <div class="feature-card">
                <span class="fc-icon">📋</span>
                <h3>Blotter Filing</h3>
                <p>File and monitor incident reports and complaints directly through the portal with status updates.</p>
            </div>
            <div class="feature-card">
                <span class="fc-icon">📢</span>
                <h3>Announcements</h3>
                <p>Stay informed about barangay events, health advisories, safety notices, and community updates.</p>
            </div>
            <div class="feature-card">
                <span class="fc-icon">🏗️</span>
                <h3>Projects & Programs</h3>
                <p>Track barangay infrastructure projects and community programs with progress and budget information.</p>
            </div>
            <div class="feature-card">
                <span class="fc-icon">👤</span>
                <h3>Resident Registry</h3>
                <p>Maintain your residency information, voter status, and special classification records.</p>
            </div>
            <div class="feature-card">
                <span class="fc-icon">🛡️</span>
                <h3>Secure & Verified</h3>
                <p>All requests are reviewed and processed by authorized barangay officials for authenticity.</p>
            </div>
        </div>
    </div>
</section>

<!-- ANNOUNCEMENTS -->
<?php if (!empty($announcements)): ?>
<section style="padding: 60px 24px; background: var(--white);">
    <div style="max-width:1100px; margin:0 auto;">
        <h2 class="section-title">Latest Announcements</h2>
        <p class="section-sub" style="margin-bottom:32px;">News and updates from your barangay.</p>
        <div class="announcement-grid">
            <?php foreach ($announcements as $ann): 
                $cls = strtolower($ann['category']);
                $cardCls = $ann['is_pinned'] ? 'pinned' : ($cls === 'emergency' ? 'emergency' : ($cls === 'health' ? 'health' : ''));
            ?>
            <div class="announcement-card <?= $cardCls ?>">
                <?php if ($ann['is_pinned']): ?>
                    <span class="badge" style="background:#FDF3D0;color:#92400E;margin-bottom:8px;">📌 Pinned</span>
                <?php endif; ?>
                <h3><?= htmlspecialchars($ann['title']) ?></h3>
                <p><?= htmlspecialchars($ann['content']) ?></p>
                <div class="announcement-meta">
                    <span class="badge badge-<?= $cls ?>" style="background:var(--bg2);color:var(--text-light);"><?= $ann['category'] ?></span>
                    <span><?= date('M j, Y', strtotime($ann['posted_at'])) ?></span>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- OFFICIALS -->
<?php if (!empty($officials)): ?>
<section class="officials-section">
    <div class="officials-inner">
        <h2 class="section-title">Your Barangay Officials</h2>
        <p class="section-sub">Meet the elected and appointed officials serving your community.</p>
        <div class="officials-grid">
            <?php foreach ($officials as $off): 
                $initials = strtoupper(substr($off['name'],0,1) . (strpos($off['name'],' ') ? substr($off['name'],strpos($off['name'],' ')+1, 1) : ''));
            ?>
            <div class="official-card">
                <div class="official-avatar"><?= $initials ?></div>
                <h4><?= htmlspecialchars($off['name']) ?></h4>
                <p><?= htmlspecialchars($off['position']) ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- FOOTER -->
<footer class="site-footer">
    <p>© <?= date('Y') ?> Barangay Management System &mdash; Powered by Digital Governance</p>
</footer>
</body>
</html>
