<?php
require_once '../config/db.php';
if (!isLoggedIn() || (userRole() !== 'admin' && userRole() !== 'police')) {
    redirect('../pages/login.php');
}

$success = ''; $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $plate   = strtoupper(clean($conn, $_POST['plate_number']));
    $owner   = clean($conn, $_POST['owner_name']);
    $phone   = clean($conn, $_POST['owner_phone']);
    $address = clean($conn, $_POST['owner_address']);
    $type    = clean($conn, $_POST['vehicle_type']);
    $make    = clean($conn, $_POST['make']);
    $model   = clean($conn, $_POST['model']);
    $color   = clean($conn, $_POST['color']);
    $year    = (int)$_POST['year'];
    $engine  = clean($conn, $_POST['engine_number']);
    $chassis = clean($conn, $_POST['chassis_number']);
    $bluebook= clean($conn, $_POST['bluebook_number']);
    $tax     = clean($conn, $_POST['tax_paid_until']);
    $ins     = clean($conn, $_POST['insurance_valid_until']);

    $check = $conn->query("SELECT id FROM vehicles WHERE plate_number='$plate'");
    if ($check->num_rows > 0) {
        $error = "Vehicle with plate $plate is already registered.";
    } else {
        $conn->query("INSERT INTO vehicles
            (plate_number,owner_name,owner_phone,owner_address,vehicle_type,make,model,color,year,
             engine_number,chassis_number,bluebook_number,tax_paid_until,insurance_valid_until)
            VALUES ('$plate','$owner','$phone','$address','$type','$make','$model','$color',$year,
                    '$engine','$chassis','$bluebook','$tax','$ins')");
        $success = "Vehicle $plate registered successfully!";
    }
}
require_once '../includes/header.php';
?>
<div class="container" style="max-width:700px;">
    <h1 class="page-title">➕ Register Vehicle</h1>
    <p class="page-subtitle">Add a new vehicle to the national registry</p>

    <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
    <?php if ($error):   ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

    <div class="card">
        <form method="POST">
            <div class="card-title">🚗 Vehicle Details</div>
            <div class="form-row">
                <div class="form-group">
                    <label>Plate Number *</label>
                    <input type="text" name="plate_number" placeholder="BA 1 CHA 2345" required style="text-transform:uppercase">
                </div>
                <div class="form-group">
                    <label>Vehicle Type *</label>
                    <select name="vehicle_type" required>
                        <option value="bike">Bike / Motorcycle</option>
                        <option value="car">Car / Jeep</option>
                        <option value="truck">Truck</option>
                        <option value="bus">Bus</option>
                        <option value="other">Other</option>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Make (Brand)</label>
                    <input type="text" name="make" placeholder="Toyota, Hero, Tata...">
                </div>
                <div class="form-group">
                    <label>Model</label>
                    <input type="text" name="model" placeholder="Vigo, Splendor...">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Color</label>
                    <input type="text" name="color" placeholder="White">
                </div>
                <div class="form-group">
                    <label>Year</label>
                    <input type="number" name="year" placeholder="2022" min="1990" max="2026">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Engine Number</label>
                    <input type="text" name="engine_number" placeholder="ENG123456">
                </div>
                <div class="form-group">
                    <label>Chassis Number</label>
                    <input type="text" name="chassis_number" placeholder="CHS123456">
                </div>
            </div>
            <div class="form-group">
                <label>Bluebook Number</label>
                <input type="text" name="bluebook_number" placeholder="BB-12345">
            </div>

            <div class="card-title" style="margin-top:8px;">👤 Owner Details</div>
            <div class="form-row">
                <div class="form-group">
                    <label>Owner Full Name *</label>
                    <input type="text" name="owner_name" placeholder="Ram Sharma" required>
                </div>
                <div class="form-group">
                    <label>Phone</label>
                    <input type="text" name="owner_phone" placeholder="98XXXXXXXX">
                </div>
            </div>
            <div class="form-group">
                <label>Address</label>
                <input type="text" name="owner_address" placeholder="Biratnagar-5, Morang">
            </div>

            <div class="card-title" style="margin-top:8px;">📅 Documents</div>
            <div class="form-row">
                <div class="form-group">
                    <label>Tax Paid Until</label>
                    <input type="date" name="tax_paid_until">
                </div>
                <div class="form-group">
                    <label>Insurance Valid Until</label>
                    <input type="date" name="insurance_valid_until">
                </div>
            </div>

            <button type="submit" class="btn btn-success" style="width:100%;padding:14px;">Register Vehicle</button>
        </form>
    </div>
</div>
<?php require_once '../includes/footer.php'; ?>
