<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
$auth->requireRole(['super_admin']);

$academyModel = new Academy();
$id = (int) ($_GET['id'] ?? 0);
$academy = $id ? $academyModel->find($id) : null;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $data = Validator::sanitize($_POST);
    $v = new Validator();
    $v->required($data, 'name', 'Name')->required($data, 'location', 'Location')
      ->required($data, 'contact_email', 'Contact email')->email($data, 'contact_email', 'Contact email');

    if ($v->passes()) {
        if ($id) {
            $academyModel->update($id, $data);
            flash('success', 'Academy updated.');
        } else {
            $academyModel->create($data);
            flash('success', 'Academy created.');
        }
        redirect('academies/index.php');
    } else {
        $errors = $v->errors();
    }
}

$pageTitle = $academy ? 'Edit academy' : 'Add academy';
require APP_ROOT . '/includes/header.php';
?>
<main class="page container" style="max-width:640px;">
    <div class="halfway-rule"><span class="circle"></span>Academy management</div>
    <h1><?= $academy ? 'Edit academy' : 'Add a new academy' ?></h1>
    <?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>

    <form method="post" class="card">
        <?= csrf_field() ?>
        <label>Name</label><input name="name" value="<?= e($academy['name'] ?? '') ?>" required>
        <label>Location</label><input name="location" value="<?= e($academy['location'] ?? '') ?>" required>
        <label>Contact email</label><input type="email" name="contact_email" value="<?= e($academy['contact_email'] ?? '') ?>" required>
        <label>Contact phone (encrypted)</label><input name="contact_phone" value="<?= e($academy['contact_phone'] ?? '') ?>">
        <label>Established year</label><input name="established_year" value="<?= e((string) ($academy['established_year'] ?? '')) ?>">
        <label>Description</label><textarea name="description" rows="4"><?= e($academy['description'] ?? '') ?></textarea>
        <p style="margin-top:16px;"><button class="btn btn-primary" type="submit"><?= $academy ? 'Save changes' : 'Create academy' ?></button></p>
    </form>
</main>
<?php require APP_ROOT . '/includes/footer.php'; ?>
