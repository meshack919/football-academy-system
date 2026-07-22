<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
$auth->requireRole(['academy_admin', 'super_admin']);

$playerModel = new Player();

if ($auth->currentRole() === 'academy_admin') {
    $admin = new AcademyAdmin($auth->currentUserId());
    $academyId = $admin->getManagedAcademyId();
    $players = $academyId ? $playerModel->search(['academy_id' => $academyId], 200) : [];
} else {
    $players = $playerModel->all(200);
}

$pageTitle = 'Graduate roster';
require APP_ROOT . '/includes/header.php';
?>
<main class="page container">
    <div class="halfway-rule"><span class="circle"></span>Roster</div>
    <h1>Academy graduates</h1>

    <div class="grid grid-3">
        <?php foreach ($players as $p): ?>
            <div class="card player-card">
                <?php if (!empty($p['profile_photo'])): ?>
                    <img class="photo" src="<?= BASE_URL . e($p['profile_photo']) ?>" alt="">
                <?php else: ?><div class="photo"></div><?php endif; ?>
                <strong><?= e($p['full_name']) ?></strong>
                <span style="color:var(--chalk-dim);"><?= e($p['playing_position']) ?> · Age <?= (int) $p['age'] ?></span>
                <span class="badge <?= e($p['availability']) ?>"><?= e(str_replace('_',' ',$p['availability'])) ?></span>
                <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>players/view.php?id=<?= (int) $p['player_id'] ?>">View profile</a>
            </div>
        <?php endforeach; ?>
        <?php if (!$players): ?><p style="color:var(--chalk-dim);">No graduates linked yet.</p><?php endif; ?>
    </div>
</main>
<?php require APP_ROOT . '/includes/footer.php'; ?>
