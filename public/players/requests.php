<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
$auth->requireRole(['player']);

$playerModel = new Player();
$profile = $playerModel->findByUserId($auth->currentUserId());
if (!$profile) { redirect('players/create.php'); }

$rrModel = new RecruitmentRequest();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $requestId = (int) $_POST['request_id'];
    $status = $_POST['status'] === 'accepted' ? 'accepted' : 'declined';

    // Ownership check: confirm the request actually belongs to this player
    // before allowing a status change (prevents IDOR).
    $req = $rrModel->find($requestId);
    if ($req && (int) $req['player_id'] === (int) $profile['player_id']) {
        $rrModel->update($requestId, ['status' => $status, 'response_note' => Validator::sanitize($_POST)['response_note'] ?? null]);
        flash('success', 'Request ' . $status . '.');
    }
    redirect('players/requests.php');
}

$requests = $rrModel->byPlayer($profile['player_id']);
$success = flash('success');
$pageTitle = 'Recruitment requests';
require APP_ROOT . '/includes/header.php';
?>
<main class="page container">
    <div class="halfway-rule"><span class="circle"></span>Inbox</div>
    <h1>Recruitment requests</h1>
    <?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>

    <?php if (!$requests): ?>
        <p style="color:var(--chalk-dim);">No recruitment requests yet.</p>
    <?php endif; ?>

    <?php foreach ($requests as $r): ?>
        <div class="card" style="margin-bottom:14px;">
            <div style="display:flex;justify-content:space-between;align-items:center;">
                <div>
                    <strong><?= e($r['requester_username']) ?></strong>
                    <span style="color:var(--chalk-dim);"> — <?= e(str_replace('_',' ', $r['requester_role'])) ?></span>
                    <div style="color:var(--chalk-dim);font-size:0.85rem;"><?= e($r['requested_at']) ?></div>
                </div>
                <span class="badge <?= e($r['status']) ?>"><?= e($r['status']) ?></span>
            </div>
            <?php if ($r['message']): ?><p style="margin-top:10px;"><?= nl2br(e($r['message'])) ?></p><?php endif; ?>

            <?php if ($r['status'] === 'pending'): ?>
                <form method="post" style="margin-top:10px;display:flex;gap:10px;align-items:end;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="request_id" value="<?= (int) $r['request_id'] ?>">
                    <div style="flex:1;"><label>Response note (optional)</label><input name="response_note"></div>
                    <button class="btn btn-primary btn-sm" name="status" value="accepted" type="submit">Accept</button>
                    <button class="btn btn-danger btn-sm" name="status" value="declined" type="submit">Decline</button>
                </form>
            <?php elseif ($r['response_note']): ?>
                <p style="color:var(--chalk-dim);margin-top:8px;">Your response: <?= e($r['response_note']) ?></p>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</main>
<?php require APP_ROOT . '/includes/footer.php'; ?>
