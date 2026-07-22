<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
$auth->requireRole(['scout', 'team_manager']);

$rrModel = new RecruitmentRequest();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['withdraw'])) {
    csrf_verify();
    $rrModel->withdraw((int) $_POST['request_id'], $auth->currentUserId());
    flash('success', 'Request withdrawn.');
    redirect('scouts/my_requests.php');
}

$requests = $rrModel->byRequester($auth->currentUserId());
$playerModel = new Player();
$success = flash('success');

$pageTitle = 'My recruitment requests';
require APP_ROOT . '/includes/header.php';
?>
<main class="page container">
    <div class="halfway-rule"><span class="circle"></span>Outbox</div>
    <h1>My recruitment requests</h1>
    <?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>

    <?php if (!$requests): ?><p style="color:var(--chalk-dim);">You haven't sent any requests yet.</p><?php endif; ?>

    <?php foreach ($requests as $r): $name = \Encryption::decrypt($r['full_name_enc']); ?>
        <div class="card" style="margin-bottom:14px;display:flex;justify-content:space-between;align-items:center;">
            <div>
                <strong><a href="<?= BASE_URL ?>players/view.php?id=<?= (int) $r['player_id'] ?>"><?= e($name) ?></a></strong>
                <span style="color:var(--chalk-dim);"> — <?= e($r['playing_position']) ?></span>
                <div style="color:var(--chalk-dim);font-size:0.85rem;">Sent <?= e($r['requested_at']) ?></div>
            </div>
            <div style="display:flex;gap:10px;align-items:center;">
                <span class="badge <?= e($r['status']) ?>"><?= e($r['status']) ?></span>
                <?php if ($r['status'] === 'pending'): ?>
                    <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="request_id" value="<?= (int) $r['request_id'] ?>">
                        <button class="btn btn-outline btn-sm" name="withdraw" value="1" type="submit">Withdraw</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</main>
<?php require APP_ROOT . '/includes/footer.php'; ?>
