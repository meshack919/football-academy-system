<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
$auth->requireRole(['player', 'academy_admin']);

$playerId = (int) ($_GET['id'] ?? 0);
$playerModel = new Player();
$profile = $playerModel->find($playerId);
if (!$profile) { http_response_code(404); die('Player not found.'); }

// Ownership / RBAC check: a player can only edit their own profile; an
// academy admin can only edit graduates that belong to their academy.
$isOwner = $auth->currentRole() === 'player' && $profile['user_id'] == $auth->currentUserId();
if ($auth->currentRole() === 'academy_admin') {
    $admin = new AcademyAdmin($auth->currentUserId());
    $isOwner = $admin->getManagedAcademyId() === (int) $profile['academy_id'];
}
if (!$isOwner) {
    http_response_code(403);
    require APP_ROOT . '/includes/403.php';
    exit;
}

$errors = [];
$positions = ['Goalkeeper','Right Back','Left Back','Centre Back','Defensive Midfielder',
              'Central Midfielder','Attacking Midfielder','Right Winger','Left Winger','Striker'];
$academies = (new Academy())->all(200);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? 'update_profile';
    $data = Validator::sanitize($_POST);

    try {
        switch ($action) {
            case 'update_profile':
                $v = new Validator();
                $v->required($data, 'full_name', 'Full name')->required($data, 'date_of_birth', 'Date of birth')
                  ->required($data, 'playing_position', 'Playing position');
                if (!$v->passes()) { $errors = $v->errors(); break; }
                $playerModel->update($playerId, $data);
                if ($photo = handle_upload('profile_photo', 'photos')) {
                    $playerModel->updatePhoto($playerId, $photo);
                }
                flash('success', 'Profile updated.');
                redirect('players/view.php?id=' . $playerId);

            case 'add_skill':
                $playerModel->addSkill($playerId, $data['skill_name'], (int) $data['rating']);
                break;
            case 'add_performance':
                $playerModel->addPerformanceRecord($playerId, $data);
                break;
            case 'add_achievement':
                $playerModel->addAchievement($playerId, $data);
                break;
            case 'add_career':
                $playerModel->addCareerHistory($playerId, $data);
                break;
            case 'add_video':
                $playerModel->addVideo($playerId, $data['title'], $data['video_url']);
                break;
        }
    } catch (Throwable $e) {
        $errors[] = $e->getMessage();
    }
}

$skills = $playerModel->getSkills($playerId);
$performance = $playerModel->getPerformanceRecords($playerId);
$achievements = $playerModel->getAchievements($playerId);
$career = $playerModel->getCareerHistory($playerId);
$videos = $playerModel->getVideos($playerId);

$pageTitle = 'Edit profile';
require APP_ROOT . '/includes/header.php';
?>
<main class="page container" style="max-width:820px;">
    <div class="halfway-rule"><span class="circle"></span>Manage profile</div>
    <h1>Edit player profile</h1>
    <?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>

    <form method="post" enctype="multipart/form-data" class="card">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update_profile">
        <fieldset>
            <legend>Personal information</legend>
            <div class="form-row">
                <div><label>Full name</label><input name="full_name" value="<?= e($profile['full_name']) ?>" required></div>
                <div><label>Date of birth</label><input type="date" name="date_of_birth" value="<?= e($profile['date_of_birth']) ?>" required></div>
            </div>
            <div class="form-row">
                <div><label>Nationality</label><input name="nationality" value="<?= e($profile['nationality']) ?>"></div>
                <div><label>Phone (encrypted)</label><input name="phone" value="<?= e($profile['phone']) ?>"></div>
            </div>
            <label>Profile photo (upload to replace)</label><input type="file" name="profile_photo" accept="image/*">
        </fieldset>
        <fieldset>
            <legend>Football profile</legend>
            <div class="form-row">
                <div><label>Position</label>
                    <select name="playing_position">
                        <?php foreach ($positions as $p): ?><option <?= $profile['playing_position']===$p?'selected':'' ?>><?= e($p) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div><label>Preferred foot</label>
                    <select name="preferred_foot">
                        <?php foreach (['right','left','both'] as $f): ?><option value="<?= $f ?>" <?= $profile['preferred_foot']===$f?'selected':'' ?>><?= ucfirst($f) ?></option><?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div><label>Height (cm)</label><input name="height_cm" value="<?= e($profile['height_cm']) ?>"></div>
                <div><label>Weight (kg)</label><input name="weight_kg" value="<?= e($profile['weight_kg']) ?>"></div>
            </div>
            <div class="form-row">
                <div><label>Academy</label>
                    <select name="academy_id">
                        <option value="">— not linked —</option>
                        <?php foreach ($academies as $a): ?><option value="<?= (int)$a['academy_id'] ?>" <?= $profile['academy_id']==$a['academy_id']?'selected':'' ?>><?= e($a['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div><label>Availability</label>
                    <select name="availability">
                        <?php foreach (['available','contracted','not_available'] as $av): ?>
                            <option value="<?= $av ?>" <?= $profile['availability']===$av?'selected':'' ?>><?= ucfirst(str_replace('_',' ',$av)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <label>Bio</label><textarea name="bio" rows="4"><?= e($profile['bio']) ?></textarea>
        </fieldset>
        <button class="btn btn-primary" type="submit">Save changes</button>
    </form>

    <div class="halfway-rule"><span class="circle"></span>Skills</div>
    <div class="card">
        <?php foreach ($skills as $s): ?><span class="badge available" style="margin:2px;"><?= e($s['skill_name']) ?>: <?= (int)$s['rating'] ?></span><?php endforeach; ?>
        <form method="post" class="form-row" style="margin-top:14px;">
            <?= csrf_field() ?><input type="hidden" name="action" value="add_skill">
            <div><label>Skill name</label><input name="skill_name" required placeholder="e.g. Dribbling"></div>
            <div><label>Rating (1-100)</label><input name="rating" type="number" min="1" max="100" required></div>
            <div style="align-self:end;"><button class="btn btn-outline btn-sm" type="submit">Add / update skill</button></div>
        </form>
    </div>

    <div class="halfway-rule"><span class="circle"></span>Performance record</div>
    <div class="card">
        <form method="post">
            <?= csrf_field() ?><input type="hidden" name="action" value="add_performance">
            <div class="form-row">
                <div><label>Match date</label><input type="date" name="match_date" required></div>
                <div><label>Opponent</label><input name="opponent"></div>
            </div>
            <div class="form-row">
                <div><label>Competition</label><input name="competition"></div>
                <div><label>Minutes played</label><input type="number" name="minutes_played" value="90"></div>
            </div>
            <div class="form-row">
                <div><label>Goals</label><input type="number" name="goals" value="0"></div>
                <div><label>Assists</label><input type="number" name="assists" value="0"></div>
            </div>
            <div class="form-row">
                <div><label>Match rating (0-10)</label><input name="match_rating" placeholder="e.g. 7.5"></div>
                <div><label>Notes</label><input name="notes"></div>
            </div>
            <button class="btn btn-outline btn-sm" type="submit">Add record</button>
        </form>
    </div>

    <div class="halfway-rule"><span class="circle"></span>Achievement</div>
    <div class="card">
        <form method="post" class="form-row">
            <?= csrf_field() ?><input type="hidden" name="action" value="add_achievement">
            <div><label>Title</label><input name="title" required></div>
            <div><label>Issuing body</label><input name="issuing_body"></div>
            <div><label>Date</label><input type="date" name="date_achieved"></div>
            <div style="align-self:end;"><button class="btn btn-outline btn-sm" type="submit">Add achievement</button></div>
        </form>
    </div>

    <div class="halfway-rule"><span class="circle"></span>Career history</div>
    <div class="card">
        <form method="post" class="form-row">
            <?= csrf_field() ?><input type="hidden" name="action" value="add_career">
            <div><label>Club / academy</label><input name="club_or_academy" required></div>
            <div><label>Role / position</label><input name="role_position"></div>
            <div><label>Start date</label><input type="date" name="start_date" required></div>
            <div><label>End date</label><input type="date" name="end_date"></div>
            <div style="align-self:end;"><button class="btn btn-outline btn-sm" type="submit">Add history</button></div>
        </form>
    </div>


    <div class="halfway-rule"><span class="circle"></span>Highlight video</div>
    <div class="card">
        <form method="post" class="form-row">
            <?= csrf_field() ?><input type="hidden" name="action" value="add_video">
            <div><label>Title</label><input name="title" required></div>
            <div><label>Video URL (YouTube / Vimeo link)</label><input name="video_url" type="url" required></div>
            <div style="align-self:end;"><button class="btn btn-outline btn-sm" type="submit">Add video</button></div>
        </form>
    </div>
</main>
<?php require APP_ROOT . '/includes/footer.php'; ?>
