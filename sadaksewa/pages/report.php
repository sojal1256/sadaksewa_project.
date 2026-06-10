<?php
require_once '../config/db.php';
if (!isLoggedIn()) redirect('../pages/login.php');

$success = ''; $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $uid         = $_SESSION['user_id'];
    $plate       = strtoupper(clean($conn, $_POST['plate_number']));
    $report_type = clean($conn, $_POST['report_type']);
    $description = clean($conn, $_POST['description']);
    $location    = clean($conn, $_POST['location']);

    // Handle image upload
    $image_path = '';
    if (!empty($_FILES['evidence']['name'])) {
        $upload_dir = '../assets/uploads/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
        $ext = pathinfo($_FILES['evidence']['name'], PATHINFO_EXTENSION);
        $filename = 'report_' . time() . '_' . $uid . '.' . $ext;
        if (move_uploaded_file($_FILES['evidence']['tmp_name'], $upload_dir . $filename)) {
            $image_path = $filename;
        }
    }

    $conn->query("INSERT INTO public_reports (reporter_id, plate_number, report_type, description, location, evidence_image)
                  VALUES ($uid, '$plate', '$report_type', '$description', '$location', '$image_path')");

    $success = "✅ Report submitted successfully! It will be reviewed by police. You'll earn merit points once verified.";
}

require_once '../includes/header.php';
?>
<div class="container" style="max-width:680px;">
    <h1 class="page-title">📸 Report a Violation</h1>
    <p class="page-subtitle">Spot a stolen vehicle or traffic violation? Report it and earn merit points!</p>

    <div class="merit-display" style="margin-bottom:28px;">
        <div class="merit-box good" style="text-align:left;padding:14px 20px;">
            <strong style="color:var(--green)">⭐ Your Current Merit Points</strong>
            <div class="merit-num"><?= $_SESSION['merit'] ?? 0 ?></div>
        </div>
        <div class="card" style="flex:2;padding:16px;margin-bottom:0;">
            <strong>How merits work:</strong>
            <ul style="color:var(--muted);font-size:0.85rem;margin-top:8px;padding-left:18px;">
                <li>Verified stolen vehicle report → <span style="color:var(--green)">+5 merits</span></li>
                <li>Verified violation report → <span style="color:var(--green)">+2 merits</span></li>
                <li>50 merits = 10% road tax discount</li>
                <li>100 merits = toll fee exemption</li>
            </ul>
        </div>
    </div>

    <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
    <?php if ($error):   ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

    <div class="card">
        <form method="POST" enctype="multipart/form-data">
            <div class="form-row">
                <div class="form-group">
                    <label>Vehicle Plate Number *</label>
                    <input type="text" name="plate_number" placeholder="BA 1 CHA 2345" required style="text-transform:uppercase">
                </div>
                <div class="form-group">
                    <label>Report Type *</label>
                    <select name="report_type" required>
                        <option value="">-- Select --</option>
                        <option value="stolen">🚨 Stolen Vehicle</option>
                        <option value="violation">⚠️ Traffic Violation</option>
                        <option value="suspicious">🔍 Suspicious Activity</option>
                        <option value="accident">🚗 Accident</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label>Location *</label>
                <input type="text" name="location" placeholder="e.g. Traffic Chowk, Biratnagar" required>
            </div>
            <div class="form-group">
                <label>Description *</label>
                <textarea name="description" placeholder="Describe what you observed in detail..." required></textarea>
            </div>
            <div class="form-group">
                <label>Evidence Photo (optional)</label>
                <input type="file" name="evidence" accept="image/*" style="background:var(--surface2);border:1px dashed var(--border);padding:12px;border-radius:8px;">
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;padding:14px;">Submit Report</button>
        </form>
    </div>
</div>
<?php require_once '../includes/footer.php'; ?>
