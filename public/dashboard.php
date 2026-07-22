<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$auth->requireLogin();

$role = $auth->currentRole();
$userId = $auth->currentUserId();

/*
 * Polymorphism in action: every role's profile object implements
 * getDashboardSummary()/getRoleLabel() with completely different logic,
 * but this page calls them identically regardless of which concrete
 * class is instantiated.
 */
$profileMap = [
    'player'        => Player::class,
    'scout'         => Scout::class,
    'team_manager'  => TeamManager::class,
    'academy_admin' => AcademyAdmin::class,
];

$summary = [];
$roleLabel = ucwords(str_replace('_', ' ', $role));
$person = null;

if (isset($profileMap[$role])) {
    $class = $profileMap[$role];
    $person = new $class($userId);
    $roleLabel = $person->getRoleLabel();
    $summary = $person->getDashboardSummary();
} elseif ($role === 'super_admin') {
    $summary = (new Report())->systemAnalytics();
}

$pageTitle = 'Dashboard';
require APP_ROOT . '/includes/header.php';
?>
<main class="page container">
    <div class="halfway-rule"><span class="circle"></span><?= e($roleLabel) ?> dashboard</div>
    <h1>Welcome back, <?= e($auth->currentUsername()) ?></h1>

    <?php if ($role === 'player'): ?>
        <?php if (empty($summary['profile_complete'])): ?>
            <div class="alert alert-error">Your player profile isn't set up yet.</div>
            <a class="btn btn-primary" href="<?= BASE_URL ?>players/create.php">Create my profile</a>
        <?php else: ?>
            <div class="grid grid-3">
                <div class="card stat-card"><div class="value"><?= (int) $summary['pending_requests'] ?></div><div class="label">Pending recruitment requests</div></div>
                <div class="card stat-card"><div class="value"><?= (int) $summary['matches_logged'] ?></div><div class="label">Matches logged</div></div>
                <div class="card stat-card"><div class="value"><?= e(ucfirst($summary['profile']['availability'])) ?></div><div class="label">Availability status</div></div>
            </div>
            <p style="margin-top:24px;">
                <a class="btn btn-primary" href="<?= BASE_URL ?>players/view.php?id=<?= (int) $summary['profile']['player_id'] ?>">View my profile</a>
                <a class="btn btn-outline" href="<?= BASE_URL ?>players/edit.php?id=<?= (int) $summary['profile']['player_id'] ?>">Edit profile</a>
                <a class="btn btn-outline" href="<?= BASE_URL ?>players/requests.php">Recruitment requests</a>
            </p>
        <?php endif; ?>

    <?php elseif ($role === 'scout' || $role === 'team_manager'): ?>
        <div class="grid grid-2">
            <div class="card stat-card"><div class="value"><?= (int) $summary['requests_sent'] ?></div><div class="label">Requests sent</div></div>
            <div class="card stat-card"><div class="value"><?= (int) ($summary['requests_accepted'] ?? $summary['requests_pending'] ?? 0) ?></div><div class="label"><?= $role === 'scout' ? 'Accepted' : 'Pending' ?></div></div>
        </div>
        <p style="margin-top:24px;">
            <a class="btn btn-primary" href="<?= BASE_URL ?>scouts/search.php">Search players</a>
            <a class="btn btn-outline" href="<?= BASE_URL ?>scouts/my_requests.php">My requests</a>
        </p>

    <?php elseif ($role === 'academy_admin'): ?>
        <?php if (empty($summary['academy_linked'])): ?>
            <div class="alert alert-error">Your account isn't linked to an academy yet. Contact a super admin.</div>
        <?php else: ?>
            <div class="grid grid-2">
                <div class="card stat-card"><div class="value"><?= (int) $summary['graduate_count'] ?></div><div class="label">Graduates listed</div></div>
                <div class="card stat-card"><div class="value"><?= (int) $summary['pending_requests'] ?></div><div class="label">Pending recruitment requests</div></div>
            </div>
            <p style="margin-top:24px;">
                <a class="btn btn-primary" href="<?= BASE_URL ?>academies/manage.php">Manage my academy</a>
                <a class="btn btn-outline" href="<?= BASE_URL ?>players/roster.php">View graduates</a>
            </p>
        <?php endif; ?>

    <?php elseif ($role === 'super_admin'): ?>
        <div class="grid grid-4">
            <div class="card stat-card"><div class="value"><?= (int) $summary['totals']['total_players'] ?></div><div class="label">Players</div></div>
            <div class="card stat-card"><div class="value"><?= (int) $summary['totals']['total_academies'] ?></div><div class="label">Academies</div></div>
            <div class="card stat-card"><div class="value"><?= (int) $summary['totals']['total_scouts'] + (int) $summary['totals']['total_managers'] ?></div><div class="label">Scouts &amp; Managers</div></div>
            <div class="card stat-card"><div class="value"><?= (int) $summary['totals']['total_requests'] ?></div><div class="label">Recruitment requests</div></div>
        </div>
        <p style="margin-top:24px;"><a class="btn btn-primary" href="<?= BASE_URL ?>reports/analytics.php">Full analytics</a></p>
    <?php endif; ?>
</main>
<?php require APP_ROOT . '/includes/footer.php'; ?>
