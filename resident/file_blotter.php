<?php
session_start();
require_once '../config/database.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'resident') { header('Location: ../auth/login.php'); exit; }

$uid = $_SESSION['user_id'];
$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $respondent   = trim($_POST['respondent_name'] ?? '');
    $inc_type     = $_POST['incident_type'] ?? '';
    $inc_date     = $_POST['incident_date'] ?? '';
    $inc_location = trim($_POST['incident_location'] ?? '');
    $description  = trim($_POST['description'] ?? '');

    // Get resident name
    $res = $pdo->prepare("SELECT CONCAT(first_name,' ',last_name) as fullname FROM residents WHERE resident_id=?");
    $res->execute([$uid]); $res = $res->fetch();

    if (empty($respondent) || empty($inc_type) || empty($inc_date) || empty($description)) {
        $error = 'Please fill in all required fields.';
    } else {
        $pdo->prepare("INSERT INTO blotters (complainant_id, complainant_name, respondent_name, incident_type, incident_date, incident_location, description) VALUES (?,?,?,?,?,?,?)")
            ->execute([$uid, $res['fullname'], $respondent, $inc_type, $inc_date, $inc_location, $description]);
        $success = 'Your blotter report has been filed. A barangay official will be assigned to your case.';
    }
}

$page_title = 'File a Blotter';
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
        <a href="file_blotter.php" class="active">File Blotter</a>
        <a href="my_blotters.php">My Blotters</a>
        <a href="announcements.php">Announcements</a>
        <a href="profile.php">Profile</a>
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
            <a href="file_blotter.php" class="active"><span class="nav-icon">⚠️</span> File a Blotter</a>
            <a href="my_blotters.php"><span class="nav-icon">📝</span> My Blotters</a>
            <a href="announcements.php"><span class="nav-icon">📢</span> Announcements</a>
            <a href="projects.php"><span class="nav-icon">🏗️</span> Projects</a>
            <a href="profile.php"><span class="nav-icon">👤</span> My Profile</a>
            <a href="../auth/logout.php"><span class="nav-icon">🚪</span> Logout</a>
        </nav>
    </aside>
    <main class="main-content">
        <div class="page-header">
            <h1>File a Blotter Report</h1>
            <p>Submit an incident or complaint report to the barangay for official action.</p>
        </div>

        <?php if ($success): ?>
        <div class="alert alert-success"><?= $success ?> <a href="my_blotters.php">Track your report →</a></div>
        <?php endif; ?>
        <?php if ($error): ?>
        <div class="alert alert-error"><?= $error ?></div>
        <?php endif; ?>

        <div class="alert alert-info" style="margin-bottom:20px;">
            ⚖️ <strong>Important:</strong> Filing a false report is punishable by law. Provide accurate and truthful information.
        </div>

        <div class="card" style="max-width:700px;">
            <div class="card-header"><h2>Incident Report Form</h2></div>
            <div class="card-body">
                <?php if (!$success): ?>
                <form method="POST">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Respondent's Full Name *</label>
                            <input type="text" name="respondent_name" class="form-control" placeholder="Name of person being complained about" value="<?= htmlspecialchars($_POST['respondent_name'] ?? '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Type of Incident *</label>
                            <select name="incident_type" class="form-control" required>
                                <option value="">-- Select Type --</option>
                                <?php foreach (['Dispute','Noise Complaint','Physical Injury','Theft','Vandalism','Threat','Other'] as $t): ?>
                                <option value="<?= $t ?>" <?= (($_POST['incident_type']??'')===$t)?'selected':'' ?>><?= $t ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Date of Incident *</label>
                            <input type="date" name="incident_date" class="form-control" value="<?= htmlspecialchars($_POST['incident_date'] ?? '') ?>" max="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Location of Incident</label>
                            <input type="text" name="incident_location" class="form-control" placeholder="e.g. Purok 2, near basketball court" value="<?= htmlspecialchars($_POST['incident_location'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Description of Incident *</label>
                        <textarea name="description" class="form-control" rows="5" placeholder="Describe what happened in detail. Include relevant information such as witnesses, property involved, or injuries sustained." required><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-full">Submit Blotter Report</button>
                </form>
                <?php else: ?>
                <div class="text-center" style="padding:20px;">
                    <div style="font-size:3rem;margin-bottom:12px;">✅</div>
                    <a href="file_blotter.php" class="btn btn-outline" style="margin-right:10px;">File Another Report</a>
                    <a href="my_blotters.php" class="btn btn-primary">Track My Reports</a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>
<?php include '../config/footer.php'; ?>
</body>
</html>
