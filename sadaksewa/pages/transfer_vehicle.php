<?php
require_once '../config/db.php';
if (!isLoggedIn()) redirect('../pages/login.php');

$uid = $_SESSION['user_id'];
$user = $conn->query("SELECT * FROM users WHERE id=$uid")->fetch_assoc();
$owner_name = $conn->real_escape_string($user['full_name']);

$plate = clean($conn, $_GET['plate'] ?? '');
$vehicle = null;
if ($plate) {
    $vehicle = $conn->query("SELECT * FROM vehicles WHERE plate_number = '$plate' AND owner_name = '$owner_name'")->fetch_assoc();
}

// Fetch all vehicles owned by this citizen for a dropdown choice if plate is not in GET
$my_vehicles = $conn->query("SELECT plate_number, make, model FROM vehicles WHERE owner_name = '$owner_name'");

$success = ''; $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $plate_input = clean($conn, $_POST['plate']);
    $new_owner = clean($conn, $_POST['new_owner']);
    $notes = clean($conn, $_POST['notes']);
    
    // Double check ownership
    $veh = $conn->query("SELECT id FROM vehicles WHERE plate_number = '$plate_input' AND owner_name = '$owner_name'")->fetch_assoc();
    if ($veh) {
        $vid = $veh['id'];
        
        // Check if there is already a pending transfer request for this vehicle
        $check_pending = $conn->query("SELECT id FROM vehicle_transfers WHERE vehicle_id = $vid AND verified_by_admin = 0");
        if ($check_pending->num_rows > 0) {
            $error = "There is already a pending transfer request for this vehicle.";
        } else {
            $conn->query("INSERT INTO vehicle_transfers (vehicle_id, previous_owner, new_owner, sale_date, verified_by_admin, notes)
                          VALUES ($vid, '$owner_name', '$new_owner', CURDATE(), 0, '$notes')");
            // Set vehicle status to under_observation while transfer is pending
            $conn->query("UPDATE vehicles SET status = 'under_observation' WHERE id = $vid");
            
            $_SESSION['success_flash'] = "Transfer request for $plate_input submitted successfully! It is pending administrator verification.";
            redirect('dashboard.php');
        }
    } else {
        $error = "You do not own this vehicle or invalid plate number.";
    }
}

require_once '../includes/header.php';
?>
<div class="container" style="max-width: 600px;">
    <h1 class="page-title">🔄 Transfer Vehicle Ownership</h1>
    <p class="page-subtitle">Transfer your vehicle registry records to a second-hand buyer</p>

    <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

    <div class="card card-border-cyan">
        <form method="POST">
            <div class="form-group">
                <label>Select Vehicle to Transfer</label>
                <?php if ($vehicle): ?>
                    <input type="text" name="plate" value="<?= htmlspecialchars($vehicle['plate_number']) ?>" readonly style="background: rgba(255,255,255,0.05); font-weight:700;">
                    <div style="font-size:0.85rem; color:var(--muted); margin-top: 6px;">
                        Selected: <strong><?= htmlspecialchars($vehicle['make'] . ' ' . $vehicle['model']) ?></strong> (Color: <?= htmlspecialchars($vehicle['color']) ?>)
                    </div>
                <?php else: ?>
                    <select name="plate" required>
                        <option value="">-- Choose Owned Vehicle --</option>
                        <?php while($v = $my_vehicles->fetch_assoc()): ?>
                            <option value="<?= htmlspecialchars($v['plate_number']) ?>">
                                <?= htmlspecialchars($v['plate_number']) ?> (<?= htmlspecialchars($v['make'] . ' ' . $v['model']) ?>)
                            </option>
                        <?php endwhile; ?>
                    </select>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label>Buyer's Full Name (New Owner)</label>
                <input type="text" name="new_owner" placeholder="Enter Buyer's Full Name exactly as registered" required>
                <small style="color: var(--muted)">The buyer must have a verified SadakSewa account under this exact name to update contact details.</small>
            </div>

            <div class="form-group">
                <label>Transfer Notes / Bill of Sale details</label>
                <textarea name="notes" rows="4" placeholder="Enter details e.g., sold on Biratnagar Auto Market, agreement serial #, etc." required></textarea>
            </div>

            <div style="background: rgba(0, 240, 255, 0.05); padding: 12px; border-radius: 8px; font-size: 0.85rem; border: 1px solid rgba(0, 240, 255, 0.15); margin-bottom: 24px; color: var(--muted);">
                ⚠️ <strong>Important Notice:</strong> Once submitted, the vehicle will be marked <em>"Under Observation"</em>. Registry updates will reflect immediately once the traffic administrator approves the transfer.
            </div>

            <div style="display:flex; gap:12px;">
                <button type="submit" class="btn btn-primary" style="flex:1;">Submit Transfer Request</button>
                <a href="dashboard.php" class="btn btn-outline" style="text-align:center; padding:12px 20px;">Cancel</a>
            </div>
        </form>
    </div>
</div>
<?php require_once '../includes/footer.php'; ?>
