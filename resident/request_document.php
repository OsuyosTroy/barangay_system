<?php
session_start();
require_once '../config/database.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'resident') { header('Location: ../auth/login.php'); exit; }

$uid = $_SESSION['user_id'];
$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $doc_type = $_POST['document_type'] ?? '';
    $purpose  = trim($_POST['purpose'] ?? '');
    if (empty($doc_type)) {
        $error = 'Please select a document type.';
    } elseif (empty($purpose)) {
        $error = 'Please state your purpose.';
    } else {
        $pdo->prepare("INSERT INTO document_requests (resident_id, document_type, purpose) VALUES (?,?,?)")
            ->execute([$uid, $doc_type, $purpose]);
        $success = 'Your document request has been submitted! You will be notified once it is ready.';
    }
}

$page_title = 'Request Document';
$doc_types = ['Barangay Clearance','Certificate of Residency','Certificate of Indigency','Business Permit','Certificate of Good Moral Character','Barangay ID'];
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
        <a href="request_document.php" class="active">Request Document</a>
        <a href="my_documents.php">My Documents</a>
        <a href="file_blotter.php">File Blotter</a>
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
            <a href="request_document.php" class="active"><span class="nav-icon">📄</span> Request Document</a>
            <a href="my_documents.php"><span class="nav-icon">📋</span> My Requests</a>
            <a href="file_blotter.php"><span class="nav-icon">⚠️</span> File a Blotter</a>
            <a href="my_blotters.php"><span class="nav-icon">📝</span> My Blotters</a>
            <a href="announcements.php"><span class="nav-icon">📢</span> Announcements</a>
            <a href="projects.php"><span class="nav-icon">🏗️</span> Projects</a>
            <a href="profile.php"><span class="nav-icon">👤</span> My Profile</a>
            <a href="../auth/logout.php"><span class="nav-icon">🚪</span> Logout</a>
        </nav>
    </aside>
    <main class="main-content">
        <div class="page-header">
            <h1>Request a Document</h1>
            <p>Submit a request for official barangay documents online.</p>
        </div>

        <?php if ($success): ?>
        <div class="alert alert-success"><?= $success ?> <a href="my_documents.php">View my requests →</a></div>
        <?php endif; ?>
        <?php if ($error): ?>
        <div class="alert alert-error"><?= $error ?></div>
        <?php endif; ?>

        <!-- Document type cards -->
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px;margin-bottom:28px;">
            <?php
            $doc_info = [
                'Barangay Clearance'                  => ['icon'=>'✅','desc'=>'General purpose clearance for employment, travel, or legal use.'],
                'Certificate of Residency'            => ['icon'=>'🏠','desc'=>'Proves you are a resident of this barangay.'],
                'Certificate of Indigency'            => ['icon'=>'🤝','desc'=>'For those needing assistance programs or medical aid.'],
                'Business Permit'                     => ['icon'=>'🏪','desc'=>'Required for businesses operating in the barangay.'],
                'Certificate of Good Moral Character' => ['icon'=>'⭐','desc'=>'For employment, scholarship, or school applications.'],
                'Barangay ID'                         => ['icon'=>'🪪','desc'=>'Official barangay identification card for residents.'],
            ];
            foreach ($doc_info as $type => $info):
            ?>
            <div class="feature-card" style="cursor:pointer;text-align:left;padding:18px 20px;" onclick="selectDoc('<?= addslashes($type) ?>', this)">
                <div style="font-size:1.8rem;margin-bottom:8px;"><?= $info['icon'] ?></div>
                <div style="font-weight:700;font-size:0.9rem;color:var(--dark);margin-bottom:4px;"><?= $type ?></div>
                <div style="font-size:0.8rem;color:var(--text-light);"><?= $info['desc'] ?></div>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="card" style="max-width:600px;">
            <div class="card-header"><h2>Request Form</h2></div>
            <div class="card-body">
                <form method="POST">
                    <div class="form-group">
                        <label>Document Type *</label>
                        <select name="document_type" id="doc-type-select" class="form-control" required>
                            <option value="">-- Select Document --</option>
                            <?php foreach ($doc_types as $dt): ?>
                            <option value="<?= $dt ?>" <?= (($_POST['document_type']??'')===$dt)?'selected':'' ?>><?= $dt ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Purpose / Reason *</label>
                        <textarea name="purpose" class="form-control" rows="3" placeholder="State the purpose for requesting this document (e.g., for employment, scholarship application, etc.)" required><?= htmlspecialchars($_POST['purpose'] ?? '') ?></textarea>
                    </div>
                    <div class="alert alert-info" style="font-size:0.85rem;">
                        ℹ️ Processing typically takes 1–3 business days. You will be notified once your document is ready for pickup at the barangay hall.
                    </div>
                    <button type="submit" class="btn btn-primary btn-full">Submit Request</button>
                </form>
            </div>
        </div>
    </main>
</div>
<script>
function selectDoc(type, card) {
    document.getElementById('doc-type-select').value = type;
    document.querySelectorAll('.feature-card').forEach(c => {
        c.style.borderColor = 'var(--border)';
        c.style.background = 'var(--white)';
    });
    card.style.borderColor = 'var(--blue-mid)';
    card.style.background = '#EBF0FB';
}
</script>
<?php include '../config/footer.php'; ?>
</body>
</html>
