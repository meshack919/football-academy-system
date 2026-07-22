<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$pageTitle = 'Football Academy Graduate Management & Recruitment System';
require APP_ROOT . '/includes/header.php';

$report = new Report();
$stats = $report->systemAnalytics()['totals'];
?>
<main>
    <section class="hero">
        <div class="container">
            <h1>Where academy graduates<br>get scouted.</h1>
            <p>A centralised platform connecting professional club managers and scouts with talented young players who have graduated from football academies — profiles, performance history, and recruitment requests in one place.</p>
            <?php if (!$auth->isLoggedIn()): ?>
                <a class="btn btn-primary" href="<?= BASE_URL ?>register.php">Create an account</a>
                <a class="btn btn-outline" href="<?= BASE_URL ?>login.php">Log in</a>
            <?php else: ?>
                <a class="btn btn-primary" href="<?= BASE_URL ?>dashboard.php">Go to your dashboard</a>
            <?php endif; ?>
        </div>
    </section>

    <section class="container page">
        <div class="grid grid-4">
            <div class="card stat-card"><div class="value"><?= (int) $stats['total_players'] ?></div><div class="label">Graduates listed</div></div>
            <div class="card stat-card"><div class="value"><?= (int) $stats['total_academies'] ?></div><div class="label">Partner academies</div></div>
            <div class="card stat-card"><div class="value"><?= (int) $stats['total_scouts'] + (int) $stats['total_managers'] ?></div><div class="label">Scouts &amp; managers</div></div>
            <div class="card stat-card"><div class="value"><?= (int) $stats['accepted_requests'] ?></div><div class="label">Successful placements</div></div>
        </div>

        <div class="halfway-rule"><span class="circle"></span>How it works</div>

        <div class="grid grid-3">
            <div class="card">
                <h3>1. Graduates build a profile</h3>
                <p>Players add their position, physical stats, skills, performance history, achievements and highlight videos.</p>
            </div>
            <div class="card">
                <h3>2. Scouts &amp; managers search</h3>
                <p>Filter by position, age range, preferred foot, availability, and academy to shortlist talent quickly.</p>
            </div>
            <div class="card">
                <h3>3. Recruitment requests</h3>
                <p>Send a request, the player (or their academy) responds — every step is tracked and reportable.</p>
            </div>
        </div>
    </section>
</main>
<?php require APP_ROOT . '/includes/footer.php'; ?>
