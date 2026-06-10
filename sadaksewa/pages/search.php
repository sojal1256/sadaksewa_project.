<?php
require_once '../config/db.php';
require_once '../includes/header.php';

$plate = strtoupper(clean($conn, $_GET['plate'] ?? ''));
$vehicle = null; $violations = []; $stolen_info = null; $transfers = [];
$v_page = isset($_GET['v_page']) ? max(1, (int)$_GET['v_page']) : 1;
$v_limit = 5;
$v_offset = ($v_page - 1) * $v_limit;
$total_violations = 0;
$total_v_pages = 1;

if ($plate) {
    $res = $conn->query("SELECT * FROM vehicles WHERE plate_number = '$plate'");
    $vehicle = $res->fetch_assoc();
    if ($vehicle) {
        $vid = $vehicle['id'];
        
        // Count verified violations
        $total_violations = $conn->query("SELECT COUNT(*) FROM violations WHERE vehicle_id=$vid AND verified=1")->fetch_row()[0];
        $total_v_pages = max(1, ceil($total_violations / $v_limit));
        
        // Fetch paginated violations
        $vr = $conn->query("SELECT * FROM violations WHERE vehicle_id=$vid AND verified=1 ORDER BY created_at DESC LIMIT $v_limit OFFSET $v_offset");
        while($r = $vr->fetch_assoc()) $violations[] = $r;
        
        $st = $conn->query("SELECT * FROM stolen_vehicles WHERE vehicle_id=$vid ORDER BY created_at DESC LIMIT 1");
        $stolen_info = $st->fetch_assoc();
        
        $tr = $conn->query("SELECT * FROM vehicle_transfers WHERE vehicle_id=$vid ORDER BY sale_date DESC");
        while($r = $tr->fetch_assoc()) $transfers[] = $r;
    }
}
?>
<div class="container">
    <h1 class="page-title">🔍 Vehicle Search</h1>
    <p class="page-subtitle">Check any vehicle before buying second-hand — stolen status, fines, violations</p>

    <form action="search.php" method="GET">
        <div class="quick-search" style="max-width:100%;margin-bottom:32px;">
            <span style="color:var(--muted)">🔍</span>
            <input type="text" name="plate" placeholder="Enter plate number e.g. BA 1 CHA 2345"
                   value="<?= htmlspecialchars($plate) ?>" required>
            <button type="submit" class="btn btn-primary">Search</button>
        </div>
    </form>

    <?php if ($plate && !$vehicle): ?>
        <div class="no-result">
            <div class="icon">🚗</div>
            <h3>Vehicle Not Found</h3>
            <p>No vehicle registered with plate <strong><?= htmlspecialchars($plate) ?></strong></p>
        </div>

    <?php elseif ($vehicle): ?>
        <?php
            $status_map = [
                'active'            => ['label'=>'✅ CLEAR',             'class'=>'badge-safe'],
                'flagged'           => ['label'=>'⚠️ FLAGGED',           'class'=>'badge-flagged'],
                'under_observation' => ['label'=>'👮 UNDER OBSERVATION', 'class'=>'badge-observation'],
                'blacklisted'       => ['label'=>'🚫 BLACKLISTED',       'class'=>'badge-stolen'],
            ];
            $st = $status_map[$vehicle['status']] ?? ['label'=>$vehicle['status'],'class'=>'badge-safe'];
            $is_stolen = $vehicle['is_stolen'] && $stolen_info && !$stolen_info['recovered'];
            $tax_exp = $vehicle['tax_paid_until'] ? strtotime($vehicle['tax_paid_until']) < time() : false;
            $ins_exp = $vehicle['insurance_valid_until'] ? strtotime($vehicle['insurance_valid_until']) < time() : false;
        ?>

        <?php if ($is_stolen): ?>
        <div class="alert alert-danger" style="font-size:1rem;font-weight:600;">
            🚨 WARNING: This vehicle is reported STOLEN. Do NOT purchase. Contact police immediately.
        </div>
        <?php endif; ?>
        <?php if ($tax_exp): ?>
        <div class="alert alert-warning">⚠️ Tax expired on <?= $vehicle['tax_paid_until'] ?>. Vehicle may not be road-legal.</div>
        <?php endif; ?>

        <div class="vehicle-card">
            <div class="vehicle-header">
                <div>
                    <div class="plate"><?= htmlspecialchars($vehicle['plate_number']) ?></div>
                    <div style="color:var(--muted);font-size:0.85rem;margin-top:4px;">
                        <?= $vehicle['make'] ?> <?= $vehicle['model'] ?> · <?= $vehicle['color'] ?> · <?= $vehicle['year'] ?>
                    </div>
                </div>
                <span class="badge <?= $st['class'] ?>"><?= $st['label'] ?></span>
            </div>
            <div class="vehicle-body">
                <div class="info-grid">
                    <div class="info-item"><label>Owner</label><p><?= htmlspecialchars($vehicle['owner_name']) ?></p></div>
                    <div class="info-item"><label>Phone</label><p><?= $vehicle['owner_phone'] ?: '—' ?></p></div>
                    <div class="info-item"><label>Type</label><p><?= ucfirst($vehicle['vehicle_type']) ?></p></div>
                    <div class="info-item"><label>Engine No.</label><p><?= $vehicle['engine_number'] ?: '—' ?></p></div>
                    <div class="info-item"><label>Chassis No.</label><p><?= $vehicle['chassis_number'] ?: '—' ?></p></div>
                    <div class="info-item"><label>Bluebook No.</label><p><?= $vehicle['bluebook_number'] ?: '—' ?></p></div>
                    <div class="info-item">
                        <label>Tax Valid Until</label>
                        <p style="color:<?= $tax_exp ? 'var(--accent2)' : 'var(--green)' ?>">
                            <?= $vehicle['tax_paid_until'] ?: 'Unknown' ?>
                        </p>
                    </div>
                    <div class="info-item">
                        <label>Insurance Valid Until</label>
                        <p style="color:<?= $ins_exp ? 'var(--accent2)' : 'var(--green)' ?>">
                            <?= $vehicle['insurance_valid_until'] ?: 'Unknown' ?>
                        </p>
                    </div>
                    <div class="info-item">
                        <label>Stolen Status</label>
                        <p style="color:<?= $is_stolen ? 'var(--accent2)' : 'var(--green)' ?>">
                            <?= $is_stolen ? '🚨 STOLEN' : '✅ Not Stolen' ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Violations -->
        <div class="card" style="margin-top:24px;">
            <div class="card-title">⚠️ Violation History (<?= $total_violations ?>)</div>
            <?php if (!$violations): ?>
                <p style="color:var(--green)">✅ No recorded violations for this vehicle.</p>
            <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Date</th><th>Offense</th><th>Location</th><th>Fine</th><th>Paid</th><th>Demerits</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach($violations as $v): ?>
                    <tr>
                        <td><?= date('Y-m-d', strtotime($v['created_at'])) ?></td>
                        <td><?= htmlspecialchars($v['violation_type']) ?></td>
                        <td><?= htmlspecialchars($v['location'] ?: '—') ?></td>
                        <td style="color:var(--accent2)">Rs. <?= number_format($v['fine_amount']) ?></td>
                        <td><?= $v['fine_paid'] ? '<span style="color:var(--green)">✅ Yes</span>' : '<span style="color:var(--accent2)">❌ No</span>' ?></td>
                        <td style="color:var(--accent2)">-<?= $v['demerit_points'] ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination Controls for Violations -->
            <?php if ($total_v_pages > 1): ?>
            <div style="display:flex; justify-content:center; align-items:center; gap:16px; margin-top:24px; padding-top:16px; border-top:1px solid var(--border);">
                <?php if ($v_page > 1): ?>
                    <a href="?plate=<?= urlencode($plate) ?>&v_page=<?= $v_page - 1 ?>" class="btn btn-outline" style="padding:6px 12px; font-size:0.85rem;">◀ Prev</a>
                <?php endif; ?>
                <span style="color:var(--muted); font-size:0.85rem;">Page <strong><?= $v_page ?></strong> of <?= $total_v_pages ?></span>
                <?php if ($v_page < $total_v_pages): ?>
                    <a href="?plate=<?= urlencode($plate) ?>&v_page=<?= $v_page + 1 ?>" class="btn btn-outline" style="padding:6px 12px; font-size:0.85rem;">Next ▶</a>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <?php endif; ?>
        </div>

        <!-- Ownership History -->
        <?php if ($transfers): ?>
        <div class="card">
            <div class="card-title">🔄 Ownership Transfer History</div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Date</th><th>Previous Owner</th><th>New Owner</th><th>Verified</th></tr></thead>
                    <tbody>
                    <?php foreach($transfers as $t): ?>
                    <tr>
                        <td><?= $t['sale_date'] ?></td>
                        <td><?= htmlspecialchars($t['previous_owner']) ?></td>
                        <td><?= htmlspecialchars($t['new_owner']) ?></td>
                        <td><?= $t['verified_by_admin'] ? '<span style="color:var(--green)">✅ Verified</span>' : '<span style="color:var(--accent)">⏳ Pending</span>' ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

    <?php endif; ?>
</div>
<?php require_once '../includes/footer.php'; ?>
