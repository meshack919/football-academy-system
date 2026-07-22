<?php
require_once __DIR__ . '/../includes/bootstrap.php';

if ($auth->isLoggedIn()) {
    redirect('dashboard.php');
}

$errors = [];
$old = ['username' => '', 'email' => '', 'role' => 'player'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $data = Validator::sanitize($_POST);
    $old = $data;

    $v = new Validator();
    $v->required($data, 'username', 'Username')
      ->required($data, 'email', 'Email')
      ->email($data, 'email', 'Email')
      ->required($data, 'password', 'Password')
      ->minLength($data, 'password', PASSWORD_MIN_LENGTH, 'Password')
      ->required($data, 'role', 'Account type')
      ->inList($data, 'role', ['player','academy_admin','scout','team_manager'], 'Account type');

    if (($data['password'] ?? '') !== ($data['password_confirm'] ?? '')) {
        $errors[] = 'Password confirmation does not match.';
    }

    if ($v->passes() && empty($errors)) {
        try {
            $userId = $auth->register($data['username'], $data['email'], $data['password'], $data['role']);

            // Create the role-specific extension row right away so the profile shell exists.
            switch ($data['role']) {
                case 'scout':
                    (new Scout($userId))->createProfile(['organization' => $data['organization'] ?? null]);
                    break;
                case 'team_manager':
                    (new TeamManager($userId))->createProfile(['club_name' => $data['club_name'] ?? 'Unnamed Club']);
                    break;
                case 'academy_admin':
                    $academyId = (int) ($data['academy_id'] ?? 0);
                    if ($academyId > 0) {
                        (new AcademyAdmin($userId))->createProfile($academyId, $data['position'] ?? null);
                    }
                    break;
                // 'player' completes their detailed profile after first login.
            }

            flash('success', 'Account created. Please log in.');
            redirect('login.php');
        } catch (Throwable $e) {
            $errors[] = $e->getMessage();
        }
    } else {
        $errors = array_merge($errors, $v->errors());
    }
}

$academies = (new Academy())->all(200);

$pageTitle = 'Create account';
require APP_ROOT . '/includes/header.php';
?>
<main class="page container" style="max-width:640px;">
    <div class="halfway-rule"><span class="circle"></span>Join the platform</div>
    <h1>Create your account</h1>

    <?php foreach ($errors as $err): ?>
        <div class="alert alert-error"><?= e($err) ?></div>
    <?php endforeach; ?>

    <form method="post" class="card">
        <?= csrf_field() ?>
        <div class="form-row">
            <div>
                <label for="username">Username</label>
                <input id="username" name="username" value="<?= e($old['username']) ?>" required>
            </div>
            <div>
                <label for="email">Email</label>
                <input id="email" type="email" name="email" value="<?= e($old['email']) ?>" required>
            </div>
        </div>
        <div class="form-row">
            <div>
                <label for="password">Password</label>
                <input id="password" type="password" name="password" minlength="<?= PASSWORD_MIN_LENGTH ?>" required>
            </div>
            <div>
                <label for="password_confirm">Confirm password</label>
                <input id="password_confirm" type="password" name="password_confirm" required>
            </div>
        </div>

        <label for="role">I am registering as</label>
        <select id="role" name="role" onchange="document.querySelectorAll('.role-fields').forEach(f=>f.style.display='none'); document.getElementById('fields-'+this.value)?.style.setProperty('display','block');">
            <option value="player" <?= $old['role']==='player'?'selected':'' ?>>Academy Graduate / Player</option>
            <option value="scout" <?= $old['role']==='scout'?'selected':'' ?>>Scout</option>
            <option value="team_manager" <?= $old['role']==='team_manager'?'selected':'' ?>>Team Manager</option>
            <option value="academy_admin" <?= $old['role']==='academy_admin'?'selected':'' ?>>Academy Administrator</option>
        </select>

        <div id="fields-scout" class="role-fields" style="display:none;">
            <label for="organization">Scouting organization (optional)</label>
            <input id="organization" name="organization" value="<?= e($old['organization'] ?? '') ?>">
        </div>

        <div id="fields-team_manager" class="role-fields" style="display:none;">
            <label for="club_name">Club name</label>
            <input id="club_name" name="club_name" value="<?= e($old['club_name'] ?? '') ?>">
        </div>

        <div id="fields-academy_admin" class="role-fields" style="display:none;">
            <label for="academy_id">Academy you administer</label>
            <select id="academy_id" name="academy_id">
                <option value="">— select an academy —</option>
                <?php foreach ($academies as $a): ?>
                    <option value="<?= (int) $a['academy_id'] ?>"><?= e($a['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <label for="position">Your position at the academy</label>
            <input id="position" name="position" placeholder="e.g. Head Coach, Registrar">
        </div>

        <p style="margin-top:20px;"><button class="btn btn-primary" type="submit">Create account</button></p>
    </form>
    <p style="color:var(--chalk-dim);">Already have an account? <a href="<?= BASE_URL ?>login.php">Log in</a></p>
</main>
<script>
document.getElementById('role').dispatchEvent(new Event('change'));
</script>
<?php require APP_ROOT . '/includes/footer.php'; ?>
