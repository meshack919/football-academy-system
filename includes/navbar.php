<?php
/** @var Auth $auth available because bootstrap.php runs before this include */
$role = $auth->currentRole();
$current = basename($_SERVER['SCRIPT_NAME']);
function nav_active(string $file, string $current): string { return $file === $current ? 'active' : ''; }
?>
<header class="navbar">
    <a href="<?= BASE_URL ?>index.php" class="brand"><span class="dot"></span>FA Recruit</a>
    <nav>
        <?php if ($auth->isLoggedIn()): ?>
            <a class="<?= nav_active('dashboard.php', $current) ?>" href="<?= BASE_URL ?>dashboard.php">Dashboard</a>

            <?php if ($role === 'player'): ?>
                <a class="<?= nav_active('index.php', $current) ?>" href="<?= BASE_URL ?>players/index.php">My Profile</a>
                <a href="<?= BASE_URL ?>players/requests.php">Requests</a>
            <?php endif; ?>

            <?php if (in_array($role, ['scout','team_manager'], true)): ?>
                <a class="<?= nav_active('search.php', $current) ?>" href="<?= BASE_URL ?>scouts/search.php">Find Players</a>
                <a href="<?= BASE_URL ?>scouts/my_requests.php">My Requests</a>
            <?php endif; ?>

            <?php if ($role === 'academy_admin'): ?>
                <a href="<?= BASE_URL ?>academies/manage.php">My Academy</a>
                <a href="<?= BASE_URL ?>players/roster.php">Graduates</a>
            <?php endif; ?>

            <?php if ($role === 'super_admin'): ?>
                <a href="<?= BASE_URL ?>academies/index.php">Academies</a>
                <a href="<?= BASE_URL ?>reports/analytics.php">Analytics</a>
            <?php endif; ?>

            <a href="<?= BASE_URL ?>logout.php">Log out</a>
            <span class="role-badge"><?= e($auth->currentUsername()) ?> · <?= e(str_replace('_',' ', $role)) ?></span>
        <?php else: ?>
            <a href="<?= BASE_URL ?>index.php">Home</a>
            <a href="<?= BASE_URL ?>login.php">Log in</a>
            <a href="<?= BASE_URL ?>register.php">Register</a>
        <?php endif; ?>
    </nav>
</header>
