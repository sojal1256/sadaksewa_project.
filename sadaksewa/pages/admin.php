<?php
// pages/admin.php
require_once '../config/db.php';
if (!isLoggedIn() || (userRole() !== 'admin' && userRole() !== 'police')) {
    redirect('../pages/login.php');
}

$success = ''; $error = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'recover_vehicle') {
        $vehicle_id = (int)$_POST['vehicle_id'];
        $veh_data = $conn->query("SELECT plate_number, owner_name FROM vehicles WHERE id=$vehicle_id")->fetch_assoc();
        if ($veh_data) {
            $plate = $conn->real_escape_string($veh_data['plate_number']);
            // Update vehicle status
            $conn->query("UPDATE vehicles SET is_stolen = 0, status = 'active' WHERE id=$vehicle_id");
            // Update recovery status in stolen_vehicles table if one exists
            $conn->query("UPDATE stolen_vehicles SET recovered = 1, recovered_at = CURRENT_TIMESTAMP WHERE vehicle_id=$vehicle_id");
            
            // Notify vehicle owner
            $owner_esc = $conn->real_escape_string($veh_data['owner_name']);
            $owner_user = $conn->query("SELECT id FROM users WHERE full_name = '$owner_esc'")->fetch_assoc();
            if ($owner_user) {
                notify($conn, $owner_user['id'], "🎉 Great news! Your vehicle {$plate} has been officially marked as RECOVERED by the Traffic Authority and has been removed from the Watchlist.");
            }
            
            $success = "Vehicle {$plate} has been successfully marked as recovered.";
        } else {
            $error = "Vehicle not found.";
        }
    }

    // Verify a public report and award merits
    if ($action === 'verify_report') {
        $report_id  = (int)$_POST['report_id'];
        $merits     = (int)$_POST['merits'];
        $reporter_id = (int)$_POST['reporter_id'];

        $conn->query("UPDATE public_reports SET status='verified', merit_awarded=$merits WHERE id=$report_id");
        $conn->query("UPDATE users SET merit_points = merit_points + $merits WHERE id=$reporter_id");
        $conn->query("INSERT INTO merit_log (user_id, points, reason, reference_id)
                      VALUES ($reporter_id, $merits, 'Report verified by police/admin', $report_id)");
        
        // Notify reporter
        notify($conn, $reporter_id, "⭐ Your public report has been verified by the Traffic Authority! +{$merits} Merit points awarded.");

        // If it was a stolen vehicle report, update the vehicle status to flagged/blacklisted
        $rep_data = $conn->query("SELECT plate_number, report_type FROM public_reports WHERE id=$report_id")->fetch_assoc();
        if ($rep_data && $rep_data['report_type'] === 'stolen') {
            $plate = $conn->real_escape_string($rep_data['plate_number']);
            $conn->query("UPDATE vehicles SET is_stolen=1, status='blacklisted' WHERE plate_number='$plate'");
            
            // Notify the vehicle owner if they are a registered user
            $veh_check = $conn->query("SELECT owner_name FROM vehicles WHERE plate_number='$plate'")->fetch_assoc();
            if ($veh_check) {
                $owner_esc = $conn->real_escape_string($veh_check['owner_name']);
                $owner_user = $conn->query("SELECT id FROM users WHERE full_name='$owner_esc'")->fetch_assoc();
                if ($owner_user) {
                    notify($conn, $owner_user['id'], "🚨 Your vehicle {$plate} has been reported STOLEN and has been put on the National Observation Watchlist.");
                }
            }
        }

        $success = "Report verified. $merits merit points awarded.";
    }

    // Reject a report
    if ($action === 'reject_report') {
        $report_id = (int)$_POST['report_id'];
        
        $rep_data = $conn->query("SELECT reporter_id, plate_number FROM public_reports WHERE id=$report_id")->fetch_assoc();
        $conn->query("UPDATE public_reports SET status='rejected' WHERE id=$report_id");
        
        if ($rep_data) {
            notify($conn, $rep_data['reporter_id'], "❌ Your public report for vehicle {$rep_data['plate_number']} was rejected due to lack of evidence or incorrect details.");
        }
        
        $success = "Report marked as rejected.";
    }

    // Verify a citizen registration
    if ($action === 'verify_user') {
        $user_id = (int)$_POST['user_id'];
        $conn->query("UPDATE users SET is_verified=1, merit_points = merit_points + 50 WHERE id=$user_id");
        $conn->query("INSERT INTO merit_log (user_id, points, reason) VALUES ($user_id, 50, 'Citizenship document verification approved')");
        
        // Notify citizen
        notify($conn, $user_id, "🎉 Congratulations! Your identity documents have been approved and your account is now VERIFIED. +50 Merit points awarded.");
        
        $success = "Citizen registration approved and verified! 50 Merit points awarded.";
    }

    // Approve ownership transfer
    if ($action === 'approve_transfer') {
        $transfer_id = (int)$_POST['transfer_id'];
        $trans_data = $conn->query("SELECT * FROM vehicle_transfers WHERE id = $transfer_id")->fetch_assoc();
        if ($trans_data) {
            $vehicle_id = (int)$trans_data['vehicle_id'];
            $new_owner  = $conn->real_escape_string($trans_data['new_owner']);
            
            // Mark transfer as verified
            $conn->query("UPDATE vehicle_transfers SET verified_by_admin = 1 WHERE id = $transfer_id");
            
            // Get plate number
            $veh_data = $conn->query("SELECT plate_number FROM vehicles WHERE id=$vehicle_id")->fetch_assoc();
            $plate = $veh_data ? $veh_data['plate_number'] : 'Vehicle';

            // Check if the new owner user account exists to link their phone number
            $new_user = $conn->query("SELECT id, phone FROM users WHERE full_name = '$new_owner'")->fetch_assoc();
            $new_phone = $new_user ? $conn->real_escape_string($new_user['phone']) : '';
            
            if ($new_phone) {
                $conn->query("UPDATE vehicles SET owner_name = '$new_owner', owner_phone = '$new_phone', status = 'active' WHERE id = $vehicle_id");
            } else {
                $conn->query("UPDATE vehicles SET owner_name = '$new_owner', status = 'active' WHERE id = $vehicle_id");
            }
            
            // Notify previous owner
            $prev_owner_esc = $conn->real_escape_string($trans_data['previous_owner']);
            $prev_user = $conn->query("SELECT id FROM users WHERE full_name = '$prev_owner_esc'")->fetch_assoc();
            if ($prev_user) {
                notify($conn, $prev_user['id'], "🔄 Ownership of vehicle {$plate} has been successfully transferred to {$new_owner}.");
            }

            // Notify new owner
            if ($new_user) {
                notify($conn, $new_user['id'], "🚗 Welcome! Vehicle {$plate} has been officially transferred to your ownership registry.");
            }

            $success = "Vehicle ownership transfer approved successfully! Active owner changed to: $new_owner.";
        } else {
            $error = "Ownership transfer record not found.";
        }
    }

    // Log a violation (Standardized Violation Entry)
    if ($action === 'add_violation') {
        $plate  = strtoupper(clean($conn, $_POST['plate']));
        $veh = $conn->query("SELECT id, owner_name FROM vehicles WHERE plate_number='$plate'")->fetch_assoc();
        if ($veh) {
            $vid      = $veh['id'];
            $type     = clean($conn, $_POST['violation_type']);
            $fine     = (float)$_POST['fine_amount'];
            $demerits = (int)$_POST['demerit_points'];
            $loc      = "Admin Logged";
            
            $conn->query("INSERT INTO violations (vehicle_id, reported_by, violation_type, location, fine_amount, demerit_points, verified)
                          VALUES ($vid, {$_SESSION['user_id']}, '$type', '$loc', $fine, $demerits, 1)");
            
            // Increment owner's demerits in users table
            $owner_name = $conn->real_escape_string($veh['owner_name']);
            $conn->query("UPDATE users SET demerit_points = demerit_points + $demerits WHERE full_name='$owner_name'");
            
            // Add entry to demerit log (merit_log table tracks demerits as negative values)
            $owner_user = $conn->query("SELECT id FROM users WHERE full_name='$owner_name'")->fetch_assoc();
            if ($owner_user) {
                $owner_uid = $owner_user['id'];
                $conn->query("INSERT INTO merit_log (user_id, points, reason) VALUES ($owner_uid, -$demerits, 'Violation logged: $type')");
                
                // Notify user
                notify($conn, $owner_uid, "⚠️ A new traffic fine (Rs. " . number_format($fine) . ") has been logged for your vehicle {$plate} (Offense: {$type}). +{$demerits} Demerit points applied.");
            }

            // Update vehicle status based on total demerits or violation
            if ($demerits >= 3) {
                $conn->query("UPDATE vehicles SET status='flagged' WHERE id=$vid AND status='active'");
            }

            $success = "Violation logged for $plate. Demerits applied.";
        } else {
            $error = "Vehicle with plate $plate not found.";
        }
    }

    // Pay/Clear Fine (Master Billing)
    if ($action === 'pay_fine') {
        $violation_id = (int)$_POST['violation_id'];
        
        // Retrieve plate and owner info for notification
        $viol_data = $conn->query("
            SELECT v.fine_amount, vh.plate_number, vh.owner_name 
            FROM violations v
            JOIN vehicles vh ON v.vehicle_id = vh.id
            WHERE v.id = $violation_id
        ")->fetch_assoc();

        $conn->query("UPDATE violations SET fine_paid=1 WHERE id=$violation_id");
        
        if ($viol_data) {
            $owner_esc = $conn->real_escape_string($viol_data['owner_name']);
            $owner_user = $conn->query("SELECT id FROM users WHERE full_name = '$owner_esc'")->fetch_assoc();
            if ($owner_user) {
                notify($conn, $owner_user['id'], "✅ Payment cleared for fine on vehicle {$viol_data['plate_number']} (Fine: Rs. " . number_format($viol_data['fine_amount']) . "). Thank you!");
            }
        }

        $success = "Fine marked as paid and cleared.";
    }
}

// Watchlist vehicles
$watchlist = $conn->query("
    SELECT * FROM vehicles 
    WHERE status IN ('flagged', 'under_observation', 'blacklisted')
    ORDER BY status DESC
");

// Pending reports (Public Complaints)
$pending = $conn->query("
    SELECT pr.*, u.full_name as reporter_name
    FROM public_reports pr
    JOIN users u ON pr.reporter_id = u.id
    WHERE pr.status = 'pending'
    ORDER BY pr.created_at DESC
");

// Pending Citizen Registrations
$pending_citizens = $conn->query("
    SELECT * FROM users 
    WHERE role = 'citizen' AND is_verified = 0 
    ORDER BY created_at DESC
");

// Pending Vehicle Ownership Transfers
$pending_transfers = $conn->query("
    SELECT vt.*, v.plate_number, v.make, v.model 
    FROM vehicle_transfers vt
    JOIN vehicles v ON vt.vehicle_id = v.id
    WHERE vt.verified_by_admin = 0
    ORDER BY vt.created_at DESC
");

// Unpaid Violations pagination
$b_page = isset($_GET['billing_page']) ? max(1, (int)$_GET['billing_page']) : 1;
$b_limit = 10;
$b_offset = ($b_page - 1) * $b_limit;

$total_bills = $conn->query("
    SELECT COUNT(*) 
    FROM violations v
    JOIN vehicles vh ON v.vehicle_id = vh.id
    WHERE v.fine_paid = 0 AND v.verified = 1
")->fetch_row()[0];
$total_bill_pages = max(1, ceil($total_bills / $b_limit));

// Unpaid Violations (Master Billing)
$unpaid_bills = $conn->query("
    SELECT v.*, vh.plate_number, vh.owner_name 
    FROM violations v
    JOIN vehicles vh ON v.vehicle_id = vh.id
    WHERE v.fine_paid = 0 AND v.verified = 1
    ORDER BY v.created_at DESC
    LIMIT $b_limit OFFSET $b_offset
");

require_once '../includes/header.php';
?>
<div class="container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 32px; flex-wrap: wrap; gap: 16px;">
        <div>
            <h1 class="page-title">👮 Official Traffic Admin Panel</h1>
            <p class="page-subtitle">Standardized entry, active watchlists, and master billing clearance</p>
        </div>
        <div class="authority-badge">
            SYSTEM AUTHORITY: ADMIN
        </div>
    </div>

    <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
    <?php if ($error):   ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

    <!-- Watchlist -->
    <div class="card card-border-red">
        <div class="card-title">🚨 National Observation Watchlist</div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Plate Number</th>
                        <th>Owner</th>
                        <th>Current Status</th>
                        <th>Flags</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php while($w = $watchlist->fetch_assoc()): ?>
                <tr>
                    <td><span class="nepal-plate"><?= htmlspecialchars($w['plate_number']) ?></span></td>
                    <td><?= htmlspecialchars($w['owner_name']) ?></td>
                    <td>
                        <span class="badge badge-stolen"><?= strtoupper($w['status']) ?></span>
                    </td>
                    <td style="color: var(--accent2); font-weight: 600;">
                        <?php if ($w['is_stolen'] || $w['status'] === 'blacklisted'): ?>
                            ⚠️ REPORTED STOLEN
                        <?php else: ?>
                            🔍 FLAG FOR CHECK
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($w['is_stolen'] || $w['status'] === 'blacklisted'): ?>
                            <form method="POST" style="display:inline; margin:0;">
                                <input type="hidden" name="action" value="recover_vehicle">
                                <input type="hidden" name="vehicle_id" value="<?= $w['id'] ?>">
                                <button type="submit" class="btn btn-success" style="padding:4px 8px; font-size:0.75rem;">Mark Recovered</button>
                            </form>
                        <?php else: ?>
                            —
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; 
                if ($watchlist->num_rows === 0): ?>
                <tr>
                    <td colspan="5" style="text-align: center; color: var(--muted);">No vehicles currently on watchlist.</td>
                </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="dash-grid">
        <!-- Standardized Violation Entry -->
        <div class="card card-border-cyan">
            <div class="card-title">🛡️ Standardized Violation Entry</div>
            <form method="POST" id="violation-form">
                <input type="hidden" name="action" value="add_violation">
                <input type="hidden" name="fine_amount" id="fine_amount" value="0">
                <input type="hidden" name="demerit_points" id="demerit_points" value="0">
                
                <div class="form-group">
                    <label>Plate Number</label>
                    <input type="text" name="plate" placeholder="BA 1 CHA 1234" required style="text-transform:uppercase">
                </div>
                <div class="form-group">
                    <label>Violation Type (Automatic Rates)</label>
                    <select name="violation_type" id="violation_type" required>
                        <option value="">-- Select --</option>
                        <option value="Running Red Light">Running Red Light</option>
                        <option value="No Helmet">No Helmet</option>
                        <option value="Overspeeding">Overspeeding</option>
                        <option value="Wrong Lane">Wrong Lane</option>
                        <option value="No Seatbelt">No Seatbelt</option>
                        <option value="Overloading">Overloading</option>
                        <option value="Drunk Driving">Drunk Driving</option>
                        <option value="No License">No License</option>
                        <option value="Illegal Parking">Illegal Parking</option>
                        <option value="Using Phone While Driving">Using Phone While Driving</option>
                    </select>
                </div>
                
                <div style="margin-bottom: 24px; padding: 12px; background: rgba(255,255,255,0.03); border-radius: 8px; border: 1px solid var(--border);">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                        <span style="color: var(--muted); font-size: 0.9rem;">Official Fine:</span>
                        <strong id="display-fine" style="color: var(--accent2);">Rs. 0</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: var(--muted); font-size: 0.9rem;">Demerit Points:</span>
                        <strong id="display-demerits" style="color: var(--green);">0 Points</strong>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary" style="width:100%; padding: 12px; background: var(--blue);">Submit Official Record</button>
            </form>
        </div>

        <!-- Public Complaints -->
        <div class="card card-border-blue">
            <div class="card-title">📋 Public Complaints</div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Plate</th>
                            <th>Type</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php while($r = $pending->fetch_assoc()): ?>
                    <tr>
                        <td><span class="nepal-plate" style="font-size: 0.85rem; padding: 2px 6px;"><?= htmlspecialchars($r['plate_number']) ?></span></td>
                        <td><strong style="color: var(--accent);"><?= strtoupper($r['report_type']) ?></strong></td>
                        <td>
                            <div style="display: flex; gap: 4px;">
                                <form method="POST" style="display:inline">
                                    <input type="hidden" name="action" value="verify_report">
                                    <input type="hidden" name="report_id" value="<?= $r['id'] ?>">
                                    <input type="hidden" name="reporter_id" value="<?= $r['reporter_id'] ?>">
                                    <input type="hidden" name="merits" value="<?= $r['report_type']==='stolen'?5:2 ?>">
                                    <button type="submit" class="btn btn-success" style="padding:4px 8px; font-size:0.75rem; border-radius: 4px;" title="Verify">✅</button>
                                </form>
                                <form method="POST" style="display:inline">
                                    <input type="hidden" name="action" value="reject_report">
                                    <input type="hidden" name="report_id" value="<?= $r['id'] ?>">
                                    <button type="submit" class="btn btn-danger" style="padding:4px 8px; font-size:0.75rem; border-radius: 4px;" title="Reject">❌</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; 
                    if ($pending->num_rows === 0): ?>
                    <tr>
                        <td colspan="3" style="text-align: center; color: var(--muted);">No pending complaints.</td>
                    </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Verification Actions Section -->
    <div class="dash-grid" style="margin-top: 8px; margin-bottom: 8px;">
        <!-- Pending Citizen Registrations -->
        <div class="card card-border-cyan" style="margin-bottom:0;">
            <div class="card-title">🪪 Pending Citizen Registrations</div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Citizen Name</th>
                            <th>Identity / License</th>
                            <th>Documents</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php while($c = $pending_citizens->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars($c['full_name']) ?></strong><br>
                            <small style="color:var(--muted);"><?= htmlspecialchars($c['email']) ?></small>
                        </td>
                        <td style="font-size:0.82rem;">
                            ID: <?= htmlspecialchars($c['citizenship_number']) ?><br>
                            Lic: <?= htmlspecialchars($c['driving_license_number']) ?><br>
                            Exp: <?= htmlspecialchars($c['license_expiry']) ?>
                        </td>
                        <td style="font-size:0.82rem;">
                            <?php if ($c['citizenship_photo']): ?>
                                <a href="../<?= htmlspecialchars($c['citizenship_photo']) ?>" target="_blank" style="color:var(--accent); text-decoration:none;">📄 Citizenship</a><br>
                            <?php endif; ?>
                            <?php if ($c['driving_license_photo']): ?>
                                <a href="../<?= htmlspecialchars($c['driving_license_photo']) ?>" target="_blank" style="color:var(--accent); text-decoration:none;">🪪 License</a>
                            <?php endif; ?>
                        </td>
                        <td>
                            <form method="POST" style="display:inline">
                                <input type="hidden" name="action" value="verify_user">
                                <input type="hidden" name="user_id" value="<?= $c['id'] ?>">
                                <button type="submit" class="btn btn-success" style="padding:6px 12px; font-size:0.8rem; border-radius: 6px;">Verify ✅</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; 
                    if ($pending_citizens->num_rows === 0): ?>
                    <tr>
                        <td colspan="4" style="text-align: center; color: var(--muted); padding: 12px;">No pending citizen registrations.</td>
                    </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Vehicle Ownership Transfer Requests -->
        <div class="card card-border-blue" style="margin-bottom:0;">
            <div class="card-title">🔄 Vehicle Transfer Requests</div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Plate</th>
                            <th>Previous Owner</th>
                            <th>New Owner</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php while($t = $pending_transfers->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <span class="nepal-plate" style="font-size:0.8rem; padding: 2px 6px;"><?= htmlspecialchars($t['plate_number']) ?></span><br>
                            <small style="color:var(--muted);"><?= htmlspecialchars($t['make'] . ' ' . $t['model']) ?></small>
                        </td>
                        <td style="font-size:0.85rem;"><?= htmlspecialchars($t['previous_owner']) ?></td>
                        <td style="font-size:0.85rem;">
                            <strong><?= htmlspecialchars($t['new_owner']) ?></strong><br>
                            <small style="color:var(--muted);"><?= htmlspecialchars($t['notes']) ?></small>
                        </td>
                        <td>
                            <form method="POST" style="display:inline">
                                <input type="hidden" name="action" value="approve_transfer">
                                <input type="hidden" name="transfer_id" value="<?= $t['id'] ?>">
                                <button type="submit" class="btn btn-primary" style="padding:6px 12px; font-size:0.8rem; border-radius: 6px; background:var(--blue);">Approve ✅</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; 
                    if ($pending_transfers->num_rows === 0): ?>
                    <tr>
                        <td colspan="4" style="text-align: center; color: var(--muted); padding: 12px;">No pending transfers.</td>
                    </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Master Billing -->
    <div class="card card-border-yellow" style="margin-top: 8px;">
        <div class="card-title">🧾 Master Billing & Unpaid Fines</div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Plate</th>
                        <th>Owner</th>
                        <th>Amount</th>
                        <th>Bill</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php while($b = $unpaid_bills->fetch_assoc()): ?>
                <tr>
                    <td><?= date('M d, Y', strtotime($b['created_at'])) ?></td>
                    <td><span class="nepal-plate" style="font-size: 0.9rem; padding: 2px 8px;"><?= htmlspecialchars($b['plate_number']) ?></span></td>
                    <td><?= htmlspecialchars($b['owner_name']) ?></td>
                    <td style="color: var(--accent2); font-weight: 600;">Rs. <?= number_format($b['fine_amount']) ?></td>
                    <td><span class="badge badge-stolen">UNPAID</span></td>
                    <td>
                        <form method="POST" style="display:inline">
                            <input type="hidden" name="action" value="pay_fine">
                            <input type="hidden" name="violation_id" value="<?= $b['id'] ?>">
                            <button type="submit" class="btn btn-outline" style="padding:6px 12px; font-size:0.8rem; border-radius: 6px; border: 1px solid var(--blue); color: var(--blue);">Collect/Pay Fine</button>
                        </form>
                    </td>
                </tr>
                <?php endwhile; 
                if ($unpaid_bills->num_rows === 0): ?>
                <tr>
                    <td colspan="6" style="text-align: center; color: var(--muted);">No unpaid bills.</td>
                </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination Controls for Master Billing -->
        <?php if ($total_bill_pages > 1): ?>
        <div style="display:flex; justify-content:center; align-items:center; gap:16px; margin-top:24px; padding-top:16px; border-top:1px solid var(--border);">
            <?php if ($b_page > 1): ?>
                <a href="?billing_page=<?= $b_page - 1 ?>" class="btn btn-outline" style="padding:6px 12px; font-size:0.85rem;">◀ Prev</a>
            <?php endif; ?>
            <span style="color:var(--muted); font-size:0.85rem;">Page <strong><?= $b_page ?></strong> of <?= $total_bill_pages ?></span>
            <?php if ($b_page < $total_bill_pages): ?>
                <a href="?billing_page=<?= $b_page + 1 ?>" class="btn btn-outline" style="padding:6px 12px; font-size:0.85rem;">Next ▶</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const rates = {
        'Running Red Light': { fine: 500, demerits: 2 },
        'No Helmet': { fine: 200, demerits: 1 },
        'Overspeeding': { fine: 1500, demerits: 3 },
        'Wrong Lane': { fine: 500, demerits: 1 },
        'No Seatbelt': { fine: 500, demerits: 1 },
        'Overloading': { fine: 1000, demerits: 3 },
        'Drunk Driving': { fine: 5000, demerits: 5 },
        'No License': { fine: 2000, demerits: 4 },
        'Illegal Parking': { fine: 500, demerits: 1 },
        'Using Phone While Driving': { fine: 1000, demerits: 2 }
    };

    const typeSelect = document.getElementById('violation_type');
    const fineInput = document.getElementById('fine_amount');
    const demeritsInput = document.getElementById('demerit_points');
    const displayFine = document.getElementById('display-fine');
    const displayDemerits = document.getElementById('display-demerits');

    typeSelect.addEventListener('change', function() {
        const val = this.value;
        if (rates[val]) {
            const data = rates[val];
            fineInput.value = data.fine;
            demeritsInput.value = data.demerits;
            displayFine.textContent = 'Rs. ' + data.fine.toLocaleString();
            displayDemerits.textContent = data.demerits + (data.demerits === 1 ? ' Point' : ' Points');
        } else {
            fineInput.value = 0;
            demeritsInput.value = 0;
            displayFine.textContent = 'Rs. 0';
            displayDemerits.textContent = '0 Points';
        }
    });
});
</script>
<?php require_once '../includes/footer.php'; ?>
