<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
$auth->requireRole(['academy_admin']);

$admin = new AcademyAdmin($auth->currentUserId());
$academyId = $admin->getManagedAcademyId();
if (!$academyId) {
    die('Your account is not linked to an academy yet. Contact a super admin.');
}

$academyModel = new Academy();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $data = Validator::sanitize($_POST);
    $v = new Validator();
    $v->required($data, 'name', 'Name')->required($data, 'location', 'Location')
      ->required($data, 'contact_email', 'Contact email')->email($data, 'contact_email', 'Contact email');

    if ($v->passes()) {
        $academyModel->update($academyId, $data);
        flash('success', 'Academy details updated.');
        redirect('academies/manage.php');
    } else {
        $errors = $v->errors();
    }
}

$academy = $academyModel->find($academyId);
$graduateCount = $academyModel->graduateCount($academyId);
$success = flash('success');
$pageTitle = 'Manage academy';
require APP_ROOT . '/includes/header.php';
?>
<main class="page container" style="max-width:700px;">
    <div class="halfway-rule"><span class="circle"></span>Academy administration</div>
    <h1><?= e($academy['name']) ?></h1>
    <p style="color:var(--chalk-dim);"><?= (int) $graduateCount ?> graduates listed</p>

    <?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
    <?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>

    <form method="post" class="card">
        <?= csrf_field() ?>
        <label>Name</label><input name="name" value="<?= e($academy['name']) ?>" required>
        <label>Location</label><input name="location" value="<?= e($academy['location']) ?>" required>
        <label>Contact email</label><input type="email" name="contact_email" value="<?= e($academy['contact_email']) ?>" required>
        <label>Contact phone (encrypted)</label><input name="contact_phone" value="<?= e($academy['contact_phone']) ?>">
        <label>Established year</label><input name="established_year" value="<?= e((string) $academy['established_year']) ?>">
        <label>Description</label><textarea name="description" rows="4"><?= e($academy['description']) ?></textarea>
        <p style="margin-top:16px;"><button class="btn btn-primary" type="submit">Save changes</button></p>
    </form>
</main>
<?php require APP_ROOT . '/includes/footer.php'; ?>
