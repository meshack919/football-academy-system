<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
$auth->requireRole(['scout', 'team_manager']);

$playerModel = new Player();
$academies = (new Academy())->all(200);
$positions = ['Goalkeeper','Right Back','Left Back','Centre Back','Defensive Midfielder',
              'Central Midfielder','Attacking Midfielder','Right Winger','Left Winger','Striker'];

$filters = [
    'position'       => $_GET['position'] ?? '',
    'availability'   => $_GET['availability'] ?? 'available',
    'academy_id'     => $_GET['academy_id'] ?? '',
    'preferred_foot' => $_GET['preferred_foot'] ?? '',
    'min_age'        => $_GET['min_age'] ?? '',
    'max_age'        => $_GET['max_age'] ?? '',
    'keyword'        => $_GET['keyword'] ?? '',
];

$results = $playerModel->search(array_filter($filters), 60);

$pageTitle = 'Find players';
require APP_ROOT . '/includes/header.php';
?>
<main class="page container">
    <div class="halfway-rule"><span class="circle"></span>Scouting</div>
    <h1>Find players</h1>

    <form method="get" class="card">
        <div class="form-row">
            <div><label>Position</label>
                <select name="position">
                    <option value="">Any</option>
                    <?php foreach ($positions as $p): ?><option <?= $filters['position']===$p?'selected':'' ?>><?= e($p) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div><label>Academy</label>
                <select name="academy_id">
                    <option value="">Any</option>
                    <?php foreach ($academies as $a): ?><option value="<?= (int)$a['academy_id'] ?>" <?= $filters['academy_id']==$a['academy_id']?'selected':'' ?>><?= e($a['name']) ?></option><?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-row">
            <div><label>Min age</label><input type="number" name="min_age" value="<?= e($filters['min_age']) ?>"></div>
            <div><label>Max age</label><input type="number" name="max_age" value="<?= e($filters['max_age']) ?>"></div>
        </div>
        <div class="form-row">
            <div><label>Preferred foot</label>
                <select name="preferred_foot">
                    <option value="">Any</option>
                    <?php foreach (['right','left','both'] as $f): ?><option value="<?= $f ?>" <?= $filters['preferred_foot']===$f?'selected':'' ?>><?= ucfirst($f) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div><label>Availability</label>
                <select name="availability">
                    <option value="">Any</option>
                    <?php foreach (['available','contracted','not_available'] as $av): ?>
                        <option value="<?= $av ?>" <?= $filters['availability']===$av?'selected':'' ?>><?= ucfirst(str_replace('_',' ',$av)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <label>Keyword (position, nationality, bio)</label>
        <input name="keyword" value="<?= e($filters['keyword']) ?>">
        <p style="margin-top:16px;"><button class="btn btn-primary" type="submit">Search</button></p>
    </form>

    <div class="halfway-rule"><span class="circle"></span><?= count($results) ?> players found</div>

    <div class="grid grid-3">
        <?php foreach ($results as $p): ?>
            <div class="card player-card">
                <?php if (!empty($p['profile_photo'])): ?>
                    <img class="photo" src="<?= BASE_URL . e($p['profile_photo']) ?>" alt="">
                <?php else: ?><div class="photo"></div><?php endif; ?>
                <strong><?= e($p['full_name']) ?></strong>
                <span style="color:var(--chalk-dim);"><?= e($p['playing_position']) ?> · Age <?= (int) $p['age'] ?> · <?= e($p['academy_name'] ?? 'Independent') ?></span>
                <span class="badge <?= e($p['availability']) ?>"><?= e(str_replace('_',' ',$p['availability'])) ?></span>
                <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>players/view.php?id=<?= (int) $p['player_id'] ?>">View profile</a>
            </div>
        <?php endforeach; ?>
        <?php if (!$results): ?><p style="color:var(--chalk-dim);">No players match those filters.</p><?php endif; ?>
    </div>
</main>
<?php require APP_ROOT . '/includes/footer.php'; ?>
