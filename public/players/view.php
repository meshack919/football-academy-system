<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
$auth->requireLogin();

$playerId = (int) ($_GET['id'] ?? 0);
$playerModel = new Player();
$profile = $playerModel->find($playerId);

if (!$profile) {
    http_response_code(404);
    die('Player not found.');
}

$isOwner = $auth->currentRole() === 'player' && $profile['user_id'] == $auth->currentUserId();
$canRecruit = in_array($auth->currentRole(), ['scout', 'team_manager'], true);

$skills = $playerModel->getSkills($playerId);
$performance = $playerModel->getPerformanceRecords($playerId);
$achievements = $playerModel->getAchievements($playerId);
$career = $playerModel->getCareerHistory($playerId);
$videos = $playerModel->getVideos($playerId);
$reportSummary = (new Report())->generatePerformanceSummary($playerId);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_request']) && $canRecruit) {
    csrf_verify();
    $rr = new RecruitmentRequest();
    $rr->create([
        'player_id' => $playerId,
        'requester_id' => $auth->currentUserId(),
        'message' => Validator::sanitize($_POST)['message'] ?? null,
    ]);
    flash('success', 'Recruitment request sent to the player.');
    redirect('players/view.php?id=' . $playerId);
}

$success = flash('success');
$pageTitle = e($profile['full_name'] ?: 'Player profile');
require APP_ROOT . '/includes/header.php';
?>
<main class="page container">
    <?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>

    <div class="grid grid-2" style="grid-template-columns: 280px 1fr;">
        <div class="card">
            <?php if (!empty($profile['profile_photo'])): ?>
                <img class="photo" src="<?= BASE_URL . e($profile['profile_photo']) ?>" alt="">
            <?php else: ?>
                <div class="photo" style="display:flex;align-items:center;justify-content:center;">
                    <span class="jersey-number">?</span>
                </div>
            <?php endif; ?>
            <h2 style="margin-bottom:2px;"><?= e($profile['full_name']) ?></h2>
            <p style="color:var(--chalk-dim);margin-top:0;"><?= e($profile['playing_position']) ?></p>
            <span class="badge <?= e($profile['availability']) ?>"><?= e(str_replace('_',' ',$profile['availability'])) ?></span>

            <table style="margin-top:16px;">
                <tr><th>Age</th><td><?= (int) $profile['age'] ?></td></tr>
                <tr><th>Nationality</th><td><?= e($profile['nationality'] ?? '—') ?></td></tr>
                <tr><th>Height</th><td><?= e($profile['height_cm'] ? $profile['height_cm'] . ' cm' : '—') ?></td></tr>
                <tr><th>Weight</th><td><?= e($profile['weight_kg'] ? $profile['weight_kg'] . ' kg' : '—') ?></td></tr>
                <tr><th>Preferred foot</th><td><?= e(ucfirst($profile['preferred_foot'])) ?></td></tr>
                <tr><th>Academy</th><td><?= e($profile['academy_name'] ?? 'Independent') ?></td></tr>
                <tr><th>Graduated</th><td><?= e((string) ($profile['graduation_year'] ?? '—')) ?></td></tr>
            </table>

            <?php if ($isOwner || $auth->currentRole() === 'academy_admin'): ?>
                <p style="margin-top:16px;"><a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>players/edit.php?id=<?= $playerId ?>">Edit profile</a></p>
            <?php endif; ?>
            <?php if ($isOwner): ?>
                <form method="post" action="<?= BASE_URL ?>players/delete.php" onsubmit="return confirm('Delete your profile permanently? This cannot be undone.');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= $playerId ?>">
                    <button class="btn btn-danger btn-sm" type="submit">Delete my profile</button>
                </form>
            <?php endif; ?>

            <?php if ($canRecruit && $profile['availability'] === 'available'): ?>
                <form method="post" style="margin-top:16px;">
                    <?= csrf_field() ?>
                    <label>Message to the player</label>
                    <textarea name="message" rows="3" placeholder="Introduce yourself and your interest..."></textarea>
                    <button class="btn btn-primary btn-sm" style="margin-top:10px;" type="submit" name="send_request" value="1">Send recruitment request</button>
                </form>
            <?php endif; ?>
        </div>

        <div>
            <?php if (!empty($profile['bio'])): ?>
                <div class="card"><h3>Bio</h3><p><?= nl2br(e($profile['bio'])) ?></p></div>
            <?php endif; ?>

            <div class="halfway-rule"><span class="circle"></span>Skills</div>
            <div class="card">
                <?php if (!$skills): ?><p style="color:var(--chalk-dim);">No skills recorded yet.</p><?php endif; ?>
                <?php foreach ($skills as $s): ?>
                    <div style="margin-bottom:10px;">
                        <div style="display:flex;justify-content:space-between;font-size:0.88rem;">
                            <span><?= e($s['skill_name']) ?></span><span><?= (int) $s['rating'] ?>/100</span>
                        </div>
                        <div class="skill-bar"><span style="width:<?= (int) $s['rating'] ?>%;"></span></div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="halfway-rule"><span class="circle"></span>Performance summary</div>
            <div class="grid grid-4">
                <div class="card stat-card"><div class="value"><?= (int) $reportSummary['matches'] ?></div><div class="label">Matches</div></div>
                <div class="card stat-card"><div class="value"><?= (int) $reportSummary['goals'] ?></div><div class="label">Goals</div></div>
                <div class="card stat-card"><div class="value"><?= (int) $reportSummary['assists'] ?></div><div class="label">Assists</div></div>
                <div class="card stat-card"><div class="value"><?= e((string) $reportSummary['avg_rating']) ?></div><div class="label">Avg. rating</div></div>
            </div>

            <?php if ($performance): ?>
            <div class="card" style="margin-top:16px;overflow-x:auto;">
                <table>
                    <tr><th>Date</th><th>Opponent</th><th>Min</th><th>G</th><th>A</th><th>Rating</th></tr>
                    <?php foreach ($performance as $p): ?>
                    <tr>
                        <td><?= e($p['match_date']) ?></td><td><?= e($p['opponent']) ?></td>
                        <td><?= (int) $p['minutes_played'] ?></td><td><?= (int) $p['goals'] ?></td>
                        <td><?= (int) $p['assists'] ?></td><td><?= e($p['match_rating']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </table>
            </div>
            <?php endif; ?>

            <div class="halfway-rule"><span class="circle"></span>Achievements</div>
            <div class="card">
                <?php if (!$achievements): ?><p style="color:var(--chalk-dim);">No achievements recorded yet.</p><?php endif; ?>
                <ul style="margin:0;padding-left:18px;">
                <?php foreach ($achievements as $a): ?>
                    <li><strong><?= e($a['title']) ?></strong> — <?= e($a['issuing_body']) ?> <?= $a['date_achieved'] ? '(' . e($a['date_achieved']) . ')' : '' ?></li>
                <?php endforeach; ?>
                </ul>
            </div>

            <div class="halfway-rule"><span class="circle"></span>Career history</div>
            <div class="card">
                <?php if (!$career): ?><p style="color:var(--chalk-dim);">No career history recorded yet.</p><?php endif; ?>
                <ul style="margin:0;padding-left:18px;">
                <?php foreach ($career as $h): ?>
                    <li><strong><?= e($h['club_or_academy']) ?></strong> — <?= e($h['role_position']) ?> (<?= e($h['start_date']) ?> – <?= e($h['end_date'] ?: 'present') ?>)</li>
                <?php endforeach; ?>
                </ul>
            </div>

            <div class="halfway-rule"><span class="circle"></span>Highlight videos</div>
            <div class="grid grid-2">
                <?php if (!$videos): ?><p style="color:var(--chalk-dim);">No videos uploaded yet.</p><?php endif; ?>
                <?php foreach ($videos as $v): ?>
                    <div class="card"><strong><?= e($v['title']) ?></strong><br><a href="<?= e($v['video_url']) ?>" target="_blank" rel="noopener">Watch video →</a></div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</main>
<?php require APP_ROOT . '/includes/footer.php'; ?>
