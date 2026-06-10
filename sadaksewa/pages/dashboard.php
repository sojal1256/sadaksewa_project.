<?php
require_once '../config/db.php';
if (!isLoggedIn()) redirect('../pages/login.php');

$uid  = $_SESSION['user_id'];
$user = $conn->query("SELECT * FROM users WHERE id=$uid")->fetch_assoc();

// Refresh session merit/demerit
$_SESSION['merit']   = $user['merit_points'];
$_SESSION['demerit'] = $user['demerit_points'];

$success = ''; $error = '';
if (isset($_SESSION['success_flash'])) {
    $success = $_SESSION['success_flash'];
    unset($_SESSION['success_flash']);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'pay_fine_citizen') {
        $violation_id = (int)$_POST['violation_id'];
        $owner_name = $conn->real_escape_string($user['full_name']);
        
        // Verify owner holds this vehicle violation
        $check_violation = $conn->query("
            SELECT v.id FROM violations v
            JOIN vehicles vh ON v.vehicle_id = vh.id
            WHERE v.id = $violation_id AND vh.owner_name = '$owner_name'
        ");
        if ($check_violation->num_rows > 0) {
            $conn->query("UPDATE violations SET fine_paid = 1 WHERE id = $violation_id");
            $success = "Fine paid successfully! Your record is clear.";
        } else {
            $error = "Unauthorized transaction request.";
        }
    } elseif ($action === 'mark_read_notif') {
        $notif_id = (int)$_POST['notif_id'];
        $conn->query("UPDATE notifications SET is_read = 1 WHERE id = $notif_id AND user_id = $uid");
        redirect('dashboard.php');
    }
}

// User's owned vehicles
$owner_name = $conn->real_escape_string($user['full_name']);
$my_vehicles = $conn->query("SELECT * FROM vehicles WHERE owner_name = '$owner_name' ORDER BY registered_at DESC");

// User's active violations/fines
$my_violations = $conn->query("
    SELECT v.*, vh.plate_number 
    FROM violations v
    JOIN vehicles vh ON v.vehicle_id = vh.id
    WHERE vh.owner_name = '$owner_name' AND v.fine_paid = 0 AND v.verified = 1
    ORDER BY v.created_at DESC
");

// User's reports
$my_reports = $conn->query("SELECT * FROM public_reports WHERE reporter_id=$uid ORDER BY created_at DESC LIMIT 10");

// Merit log
$merit_log = $conn->query("SELECT * FROM merit_log WHERE user_id=$uid ORDER BY created_at DESC LIMIT 8");

// Unread notifications
$my_notifications = $conn->query("SELECT * FROM notifications WHERE user_id=$uid AND is_read=0 ORDER BY created_at DESC LIMIT 5");

require_once '../includes/header.php';
?>
<div class="container">
    <h1 class="page-title">👤 My Dashboard</h1>
    <p class="page-subtitle">Welcome back, <?= htmlspecialchars($user['full_name']) ?>!</p>

    <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
    <?php if ($error):   ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

    <!-- Verification Banner if unverified -->
    <?php if (!$user['is_verified']): ?>
        <div style="background: rgba(255, 171, 0, 0.15); border: 1px solid var(--accent); color: var(--accent); padding: 16px; border-radius: 12px; margin-bottom: 24px; display: flex; align-items: center; gap: 12px; font-size: 0.9rem;">
            <span>🪪</span>
            <div>
                <strong>Account Under Observation:</strong> Your document verification is pending administrator approval. Once verified, you will receive +50 Merit Points!
            </div>
        </div>
    <?php endif; ?>

    <!-- Notifications Section -->
    <?php if ($my_notifications && $my_notifications->num_rows > 0): ?>
        <div class="card card-border-cyan" style="margin-bottom: 24px;">
            <div class="card-title" style="display:flex; justify-content:space-between; align-items:center;">
                <span>🔔 Recent Traffic Alerts & Updates</span>
                <span class="badge badge-observation" style="font-size:0.75rem; background:rgba(0, 240, 255, 0.2); color:var(--accent); border:none;">
                    <?= $my_notifications->num_rows ?> NEW
                </span>
            </div>
            <div style="display:flex; flex-direction:column; gap:12px; margin-top:12px;">
                <?php while($n = $my_notifications->fetch_assoc()): ?>
                    <div style="display:flex; justify-content:space-between; align-items:center; padding:12px; background:rgba(255,255,255,0.02); border:1px solid var(--border); border-radius:8px;">
                        <div style="font-size:0.9rem; color:var(--text); line-height:1.4;">
                            <?= htmlspecialchars($n['message']) ?>
                            <div style="font-size:0.75rem; color:var(--muted); margin-top:4px;">
                                📅 <?= date('M d, g:i A', strtotime($n['created_at'])) ?>
                            </div>
                        </div>
                        <form method="POST" style="margin:0;">
                            <input type="hidden" name="action" value="mark_read_notif">
                            <input type="hidden" name="notif_id" value="<?= $n['id'] ?>">
                            <button type="submit" class="btn btn-outline" style="padding:4px 8px; font-size:0.75rem; border-color:var(--green); color:var(--green);">Dismiss</button>
                        </form>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Merit / Demerit Score -->
    <div class="merit-display">
        <div class="merit-box good">
            <div style="font-size:0.85rem;color:var(--green);margin-bottom:6px;">⭐ MERIT POINTS</div>
            <div class="merit-num"><?= $user['merit_points'] ?></div>
            <div style="font-size:0.8rem;color:var(--muted);margin-top:6px;">
                <?php
                $m = $user['merit_points'];
                if ($m >= 100) echo "🎉 Toll fee exemption eligible!";
                elseif ($m >= 50) echo "✅ 10% road tax discount eligible";
                else echo (50 - $m) . " more merits for road tax discount";
                ?>
            </div>
        </div>
        <div class="merit-box bad">
            <div style="font-size:0.85rem;color:var(--accent2);margin-bottom:6px;">⚠️ DEMERIT POINTS</div>
            <div class="merit-num"><?= $user['demerit_points'] ?></div>
            <div style="font-size:0.8rem;color:var(--muted);margin-top:6px;">
                <?php
                $d = $user['demerit_points'];
                if ($d >= 10) echo "🚨 Under police observation!";
                elseif ($d >= 5) echo "⚠️ Warning: approaching limit";
                else echo "✅ Good standing";
                ?>
            </div>
        </div>
        <div class="card" style="flex:1;margin-bottom:0;">
            <div style="font-size:0.85rem;color:var(--muted);margin-bottom:8px;">ACCOUNT INFO</div>
            <div><strong><?= htmlspecialchars($user['full_name']) ?></strong></div>
            <div style="color:var(--muted);font-size:0.85rem;"><?= $user['email'] ?></div>
            <div style="color:var(--muted);font-size:0.85rem;"><?= $user['phone'] ?></div>
            <div style="margin-top:10px;">
                <span class="badge <?= $user['role']==='admin'?'badge-stolen':($user['role']==='police'?'badge-observation':'badge-safe') ?>">
                    <?= strtoupper($user['role']) ?>
                </span>
                <?php if ($user['is_verified']): ?>
                    <span class="badge badge-safe" style="background:var(--green);border:none;margin-left:4px;">VERIFIED</span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="quick-actions">
        <a href="report.php" class="btn btn-primary">📸 Submit Report</a>
        <a href="search.php" class="btn btn-outline">🔍 Search Vehicle</a>
        <?php if ($user['role'] === 'admin' || $user['role'] === 'police'): ?>
        <a href="admin.php" class="btn btn-blue">⚙️ Admin Panel</a>
        <a href="add_vehicle.php" class="btn btn-success">➕ Register Vehicle</a>
        <?php endif; ?>
    </div>

    <!-- My Vehicles & Fines Grid -->
    <div class="dash-grid" style="margin-bottom: 24px;">
        <!-- My Registered Vehicles -->
        <div class="card card-border-blue" style="margin-bottom:0;">
            <div class="card-title">🚗 My Registered Vehicles</div>
            <?php if ($my_vehicles->num_rows === 0): ?>
                <p style="color:var(--muted)">No vehicles registered to your name.</p>
            <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Plate</th><th>Type</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                    <?php while($vh = $my_vehicles->fetch_assoc()): ?>
                    <tr>
                        <td><span class="nepal-plate" style="font-size:0.85rem;padding:2px 6px;"><?= htmlspecialchars($vh['plate_number']) ?></span></td>
                        <td><?= ucfirst($vh['vehicle_type']) ?></td>
                        <td>
                            <span class="badge <?= $vh['status']==='active'?'badge-safe':($vh['status']==='flagged'?'badge-observation':'badge-stolen') ?>">
                                <?= strtoupper($vh['status']) ?>
                            </span>
                        </td>
                        <td>
                            <a href="transfer_vehicle.php?plate=<?= urlencode($vh['plate_number']) ?>" class="btn btn-outline" style="padding:4px 8px;font-size:0.75rem;border-color:var(--accent);color:var(--accent);">Transfer</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>

        <!-- My Active Fines -->
        <div class="card card-border-yellow" style="margin-bottom:0;">
            <div class="card-title">🧾 My Active Fines</div>
            <?php if ($my_violations->num_rows === 0): ?>
                <p style="color:var(--green)">🎉 No unpaid fines! Excellent driving record.</p>
            <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Plate</th><th>Violation</th><th>Amount</th><th>Action</th></tr></thead>
                    <tbody>
                    <?php while($vi = $my_violations->fetch_assoc()): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($vi['plate_number']) ?></strong></td>
                        <td style="font-size:0.85rem;"><?= htmlspecialchars($vi['violation_type']) ?></td>
                        <td style="color:var(--accent2);font-weight:700;">Rs. <?= number_format($vi['fine_amount']) ?></td>
                        <td>
                            <form method="POST" style="display:inline">
                                <input type="hidden" name="action" value="pay_fine_citizen">
                                <input type="hidden" name="violation_id" value="<?= $vi['id'] ?>">
                                <button type="submit" class="btn btn-success" style="padding:4px 8px;font-size:0.75rem;">Pay</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="dash-grid">
        <!-- My Reports -->
        <div class="card" style="margin-bottom:0;">
            <div class="card-title">📋 My Reports</div>
            <?php if ($my_reports->num_rows === 0): ?>
                <p style="color:var(--muted)">No reports submitted yet.</p>
            <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Plate</th><th>Type</th><th>Status</th><th>Merits</th></tr></thead>
                    <tbody>
                    <?php while($r = $my_reports->fetch_assoc()): ?>
                    <tr>
                        <td><strong><?= $r['plate_number'] ?></strong></td>
                        <td><?= ucfirst($r['report_type']) ?></td>
                        <td>
                            <?php
                            $colors = ['pending'=>'var(--accent)','verified'=>'var(--green)','rejected'=>'var(--accent2)'];
                            $color = $colors[$r['status']] ?? 'var(--muted)';
                            ?>
                            <span style="color:<?= $color ?>"><?= ucfirst($r['status']) ?></span>
                        </td>
                        <td style="color:var(--green)"><?= $r['merit_awarded'] > 0 ? '+' . $r['merit_awarded'] : '—' ?></td>
                    </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>

        <!-- Merit Log -->
        <div class="card" style="margin-bottom:0;">
            <div class="card-title">📈 Merit/Demerit Log</div>
            <?php if ($merit_log->num_rows === 0): ?>
                <p style="color:var(--muted)">No activity yet.</p>
            <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Date</th><th>Points</th><th>Reason</th></tr></thead>
                    <tbody>
                    <?php while($m = $merit_log->fetch_assoc()): ?>
                    <tr>
                        <td><?= date('M d', strtotime($m['created_at'])) ?></td>
                        <td style="color:<?= $m['points'] > 0 ? 'var(--green)' : 'var(--accent2)' ?>;font-weight:700;">
                            <?= $m['points'] > 0 ? '+' : '' ?><?= $m['points'] ?>
                        </td>
                        <td style="font-size:0.85rem"><?= htmlspecialchars($m['reason']) ?></td>
                    </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php require_once '../includes/footer.php'; ?>

