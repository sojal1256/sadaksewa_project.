<?php
// pages/leaderboard.php
require_once '../config/db.php';

$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Get total count
$total_rows = $conn->query("SELECT COUNT(*) FROM users WHERE role='citizen'")->fetch_row()[0];
$total_pages = max(1, ceil($total_rows / $limit));

$leaderboard = $conn->query("
    SELECT full_name, merit_points, demerit_points 
    FROM users 
    WHERE role='citizen' 
    ORDER BY merit_points DESC, full_name ASC 
    LIMIT $limit OFFSET $offset
");

require_once '../includes/header.php';
?>
<div class="container" style="max-width: 800px;">
    <h1 class="page-title">🏆 Citizen Merits Leaderboard</h1>
    <p class="page-subtitle">Celebrating citizens who make Nepal's roads safer by reporting violations and stolen vehicles.</p>

    <div class="card card-border-cyan">
        <div class="card-title">Top Safe Drivers & Contributors</div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th style="width: 80px; text-align: center;">Rank</th>
                        <th>Full Name</th>
                        <th style="text-align: center;">Merit Points</th>
                        <th style="text-align: center;">Demerit Points</th>
                        <th>Standing Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php 
                $rank = $offset + 1;
                while($user = $leaderboard->fetch_assoc()): 
                    // Determine standing status
                    $standing = '✅ Good Standing';
                    $color = 'var(--green)';
                    if ($user['demerit_points'] >= 10) {
                        $standing = '🚨 Under Observation';
                        $color = 'var(--accent2)';
                    } elseif ($user['demerit_points'] >= 5) {
                        $standing = '⚠️ Warning Standing';
                        $color = 'var(--accent)';
                    } elseif ($user['merit_points'] >= 50) {
                        $standing = '🌟 Elite Driver';
                        $color = 'var(--cyan)';
                    }
                ?>
                <tr>
                    <td style="text-align: center; font-weight: 700; color: <?= $rank <= 3 ? 'var(--accent)' : 'var(--muted)' ?>">
                        #<?= $rank ?>
                    </td>
                    <td><strong><?= htmlspecialchars($user['full_name']) ?></strong></td>
                    <td style="text-align: center; color: var(--green); font-weight: 600;">⭐ <?= $user['merit_points'] ?></td>
                    <td style="text-align: center; color: var(--accent2);"><?= $user['demerit_points'] ?></td>
                    <td style="color: <?= $color ?>; font-weight: 500;"><?= $standing ?></td>
                </tr>
                <?php 
                    $rank++;
                endwhile; 
                if ($rank === $offset + 1): ?>
                    <tr>
                        <td colspan="5" style="text-align: center; color: var(--muted);">No users on the leaderboard yet.</td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination Controls -->
        <?php if ($total_pages > 1): ?>
        <div style="display:flex; justify-content:center; align-items:center; gap:16px; margin-top:24px; padding-top:16px; border-top:1px solid var(--border);">
            <?php if ($page > 1): ?>
                <a href="?page=<?= $page - 1 ?>" class="btn btn-outline" style="padding:6px 12px; font-size:0.85rem;">◀ Prev</a>
            <?php endif; ?>
            <span style="color:var(--muted); font-size:0.85rem;">Page <strong><?= $page ?></strong> of <?= $total_pages ?></span>
            <?php if ($page < $total_pages): ?>
                <a href="?page=<?= $page + 1 ?>" class="btn btn-outline" style="padding:6px 12px; font-size:0.85rem;">Next ▶</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php require_once '../includes/footer.php'; ?>
