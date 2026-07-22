<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
$auth->requireRole(['player']);

$playerModel = new Player();
if ($playerModel->findByUserId($auth->currentUserId())) {
    redirect('players/index.php');
}

$errors = [];
$old = [];
$positions = ['Goalkeeper','Right Back','Left Back','Centre Back','Defensive Midfielder',
              'Central Midfielder','Attacking Midfielder','Right Winger','Left Winger','Striker'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $data = Validator::sanitize($_POST);
    $old = $data;

    $v = new Validator();
    $v->required($data, 'full_name', 'Full name')
      ->required($data, 'date_of_birth', 'Date of birth')
      ->date($data, 'date_of_birth', 'Date of birth')
      ->required($data, 'playing_position', 'Playing position')
      ->inList($data, 'playing_position', $positions, 'Playing position')
      ->numeric($data, 'height_cm', 'Height')
      ->numeric($data, 'weight_kg', 'Weight');

    if ($v->passes()) {
        try {
            $photoPath = handle_upload('profile_photo', 'photos');
            $data['user_id'] = $auth->currentUserId();
            $data['profile_photo'] = $photoPath;
            $playerId = $playerModel->create($data);
            flash('success', 'Profile created!');
            redirect('players/view.php?id=' . $playerId);
        } catch (Throwable $e) {
            $errors[] = $e->getMessage();
        }
    } else {
        $errors = $v->errors();
    }
}

$academies = (new Academy())->all(200);
$pageTitle = 'Create player profile';
require APP_ROOT . '/includes/header.php';
?>
<main class="page container" style="max-width:760px;">
    <div class="halfway-rule"><span class="circle"></span>Build your profile</div>
    <h1>Create your player profile</h1>
    <?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>

    <form method="post" enctype="multipart/form-data" class="card">
        <?= csrf_field() ?>
        <fieldset>
            <legend>Personal information</legend>
            <div class="form-row">
                <div><label>Full name</label><input name="full_name" value="<?= e($old['full_name'] ?? '') ?>" required></div>
                <div><label>Date of birth</label><input type="date" name="date_of_birth" value="<?= e($old['date_of_birth'] ?? '') ?>" required></div>
            </div>
            <div class="form-row">
                <div><label>Gender</label>
                    <select name="gender"><option value="male">Male</option><option value="female">Female</option></select>
                </div>
                <div><label>Nationality</label><input name="nationality" value="<?= e($old['nationality'] ?? '') ?>"></div>
            </div>
            <div class="form-row">
                <div><label>National ID (kept encrypted)</label><input name="national_id" value="<?= e($old['national_id'] ?? '') ?>"></div>
                <div><label>Phone (kept encrypted)</label><input name="phone" value="<?= e($old['phone'] ?? '') ?>"></div>
            </div>
            <label>Profile photo</label><input type="file" name="profile_photo" accept="image/*">
        </fieldset>

        <fieldset>
            <legend>Football profile</legend>
            <div class="form-row">
                <div><label>Playing position</label>
                    <select name="playing_position" required>
                        <option value="">— select —</option>
                        <?php foreach ($positions as $p): ?><option <?= ($old['playing_position']??'')===$p?'selected':'' ?>><?= e($p) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div><label>Preferred foot</label>
                    <select name="preferred_foot"><option value="right">Right</option><option value="left">Left</option><option value="both">Both</option></select>
                </div>
            </div>
            <div class="form-row">
                <div><label>Height (cm)</label><input name="height_cm" value="<?= e($old['height_cm'] ?? '') ?>"></div>
                <div><label>Weight (kg)</label><input name="weight_kg" value="<?= e($old['weight_kg'] ?? '') ?>"></div>
            </div>
            <div class="form-row">
                <div><label>Academy</label>
                    <select name="academy_id">
                        <option value="">— not linked —</option>
                        <?php foreach ($academies as $a): ?><option value="<?= (int)$a['academy_id'] ?>"><?= e($a['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div><label>Graduation year</label><input name="graduation_year" value="<?= e($old['graduation_year'] ?? '') ?>"></div>
            </div>
            <label>Bio</label><textarea name="bio" rows="4"><?= e($old['bio'] ?? '') ?></textarea>
        </fieldset>

        <p><button class="btn btn-primary" type="submit">Save profile</button></p>
    </form>
</main>
<?php require APP_ROOT . '/includes/footer.php'; ?>
