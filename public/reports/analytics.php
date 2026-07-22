<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
$auth->requireRole(['super_admin', 'academy_admin']);

$reportModel = new Report();
$analytics = $reportModel->systemAnalytics();
$totals = $analytics['totals'];
$byPosition = $analytics['by_position'];
$maxCount = max(array_column($byPosition, 'total') ?: [1]);

$pageTitle = 'Analytics';
require APP_ROOT . '/includes/header.php';
?>
<main class="page container">
    <div class="halfway-rule"><span class="circle"></span>Reporting &amp; analytics</div>
    <h1>Platform analytics</h1>

    <div class="grid grid-4">
        <div class="card stat-card"><div class="value"><?= (int) $totals['total_players'] ?></div><div class="label">Total graduates</div></div>
        <div class="card stat-card"><div class="value"><?= (int) $totals['total_academies'] ?></div><div class="label">Academies</div></div>
        <div class="card stat-card"><div class="value"><?= (int) $totals['total_requests'] ?></div><div class="label">Recruitment requests</div></div>
        <div class="card stat-card"><div class="value"><?= (int) $totals['accepted_requests'] ?></div><div class="label">Accepted requests</div></div>
    </div>

    <div class="halfway-rule"><span class="circle"></span>Graduates by position</div>
    <div class="card">
        <?php if (!$byPosition): ?><p style="color:var(--chalk-dim);">No player data yet.</p><?php endif; ?>
        <?php foreach ($byPosition as $row): ?>
            <div style="margin-bottom:12px;">
                <div style="display:flex;justify-content:space-between;font-size:0.88rem;">
                    <span><?= e($row['playing_position']) ?></span><span><?= (int) $row['total'] ?></span>
                </div>
                <div class="skill-bar"><span style="width:<?= (int) round(($row['total'] / $maxCount) * 100) ?>%;"></span></div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="halfway-rule"><span class="circle"></span>Recruitment conversion</div>
    <div class="card">
        <?php
        $rate = ((int) $totals['total_requests']) > 0
            ? round(((int) $totals['accepted_requests'] / (int) $totals['total_requests']) * 100, 1)
            : 0;
        ?>
        <p><?= (int) $totals['accepted_requests'] ?> of <?= (int) $totals['total_requests'] ?> recruitment requests have been accepted — a <?= $rate ?>% conversion rate.</p>
        <div class="skill-bar" style="height:14px;"><span style="width:<?= $rate ?>%;"></span></div>
    </div>
</main>
<?php require APP_ROOT . '/includes/footer.php'; ?>
