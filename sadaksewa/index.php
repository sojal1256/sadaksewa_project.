<?php
// index.php
require_once 'config/db.php';

// Stats for homepage
$stats = [
    'vehicles' => $conn->query("SELECT COUNT(*) FROM vehicles")->fetch_row()[0],
    'stolen'   => $conn->query("SELECT COUNT(*) FROM stolen_vehicles WHERE recovered=0")->fetch_row()[0],
    'reports'  => $conn->query("SELECT COUNT(*) FROM public_reports")->fetch_row()[0],
    'fines'    => $conn->query("SELECT COUNT(*) FROM violations WHERE fine_paid=0 AND verified=1")->fetch_row()[0],
];

// Recent violations
$recent_violations = $conn->query("
    SELECT v.*, vh.plate_number, vh.make, vh.model 
    FROM violations v 
    JOIN vehicles vh ON v.vehicle_id = vh.id 
    WHERE v.verified = 1 
    ORDER BY v.created_at DESC LIMIT 5
");

// Recent stolen alerts
$stolen_alerts = $conn->query("
    SELECT sv.*, vh.plate_number, vh.make, vh.model, vh.color 
    FROM stolen_vehicles sv 
    JOIN vehicles vh ON sv.vehicle_id = vh.id 
    WHERE sv.recovered = 0 
    ORDER BY sv.created_at DESC LIMIT 4
");
?>
<?php require_once 'includes/header.php'; ?>

<!-- HERO -->
<section class="hero">
    <div class="hero-tag">🇳🇵 Nepal Traffic Safety Portal</div>
    <h1>Smart Traffic &<br><span>Vehicle Registry</span></h1>
    <p>Search vehicle history, report violations, track stolen vehicles, and earn merit points for making Nepal's roads safer.</p>

    <form action="pages/search.php" method="GET" style="position:relative;z-index:1;">
        <div class="quick-search">
            <span style="color:var(--muted);">🔍</span>
            <input type="text" name="plate" placeholder="Enter plate number (e.g. BA 1 CHA 2345)" required>
            <button type="submit" class="btn btn-primary">Search Vehicle</button>
        </div>
    </form>

    <!-- STATS inside Hero -->
    <div class="hero-stats">
        <div class="hero-stat-item">
            <div class="hero-stat-num"><?= number_format($stats['vehicles']) ?></div>
            <div class="hero-stat-label">Registered Vehicles</div>
        </div>
        <div class="hero-stat-item">
            <div class="hero-stat-num stat-num-cyan"><?= $stats['stolen'] ?></div>
            <div class="hero-stat-label">Active Stolen Alerts</div>
        </div>
        <div class="hero-stat-item">
            <div class="hero-stat-num stat-num-green"><?= $stats['reports'] ?></div>
            <div class="hero-stat-label">Public Reports</div>
        </div>
        <div class="hero-stat-item">
            <div class="hero-stat-num"><?= $stats['fines'] ?></div>
            <div class="hero-stat-label">Pending Fines</div>
        </div>
    </div>
</section>

<div class="container">
    <div class="dash-grid">

        <!-- Recent Violations -->
        <div class="card card-border-blue">
            <div class="card-title">⚠️ Recent Violations</div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Plate</th><th>Offense</th><th>Fine</th></tr></thead>
                    <tbody>
                    <?php while($v = $recent_violations->fetch_assoc()): ?>
                    <tr>
                        <td><strong class="nepal-plate"><?= $v['plate_number'] ?></strong></td>
                        <td><?= htmlspecialchars($v['violation_type']) ?></td>
                        <td style="color:var(--accent2); font-weight: 600;">Rs. <?= number_format($v['fine_amount']) ?></td>
                    </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Stolen Vehicle Alerts -->
        <div class="card card-border-red">
            <div class="card-title" style="color:var(--accent2);">🚨 Stolen Vehicle Alerts</div>
            <?php if($stolen_alerts->num_rows === 0): ?>
                <p style="color:var(--muted)">No active stolen vehicle alerts.</p>
            <?php else: ?>
                <?php while($s = $stolen_alerts->fetch_assoc()): ?>
                <div style="display:flex;justify-content:space-between;align-items:center;padding:12px 0;border-bottom:1px solid var(--border);">
                    <div>
                        <div class="nepal-plate" style="margin-bottom: 6px; font-size: 0.95rem; padding: 2px 8px;">
                            <?= $s['plate_number'] ?>
                        </div>
                        <div style="font-size:0.82rem;color:var(--muted);">
                            <?= $s['make'] ?> <?= $s['model'] ?> · <?= $s['color'] ?> · Stolen <?= $s['theft_date'] ?>
                        </div>
                    </div>
                    <span class="badge badge-stolen">STOLEN</span>
                </div>
                <?php endwhile; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- How it works -->
    <div style="margin-top:20px;">
        <h2 class="page-title">How SadakSewa Works</h2>
        <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:20px;margin-top:20px;">
            <div class="card" style="text-align:center;">
                <div style="font-size:2.5rem;margin-bottom:12px;">🔍</div>
                <h3 style="font-family:'Rajdhani',sans-serif;margin-bottom:8px;">Search Before You Buy</h3>
                <p style="color:var(--muted);font-size:0.9rem;">Check any vehicle's history — stolen status, unpaid taxes, violations — before purchasing second-hand.</p>
            </div>
            <div class="card" style="text-align:center;">
                <div style="font-size:2.5rem;margin-bottom:12px;">📸</div>
                <h3 style="font-family:'Rajdhani',sans-serif;margin-bottom:8px;">Report & Earn Merits</h3>
                <p style="color:var(--muted);font-size:0.9rem;">Spot a violation or stolen vehicle? Report it. Verified reports earn you merit points for tax discounts.</p>
            </div>
            <div class="card" style="text-align:center;">
                <div style="font-size:2.5rem;margin-bottom:12px;">⚖️</div>
                <h3 style="font-family:'Rajdhani',sans-serif;margin-bottom:8px;">Demerit & Fine System</h3>
                <p style="color:var(--muted);font-size:0.9rem;">Repeat offenders accumulate demerits, pay fines, and face police observation. Clean drivers get rewarded.</p>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
