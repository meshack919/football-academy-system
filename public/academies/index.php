<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
$auth->requireRole(['super_admin']);

$academyModel = new Academy();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    csrf_verify();
    $academyModel->delete((int) $_POST['delete_id']);
    flash('success', 'Academy removed.');
    redirect('academies/index.php');
}

$academies = $academyModel->all(200);
$success = flash('success');
$pageTitle = 'Academies';
require APP_ROOT . '/includes/header.php';
?>
<main class="page container">
    <div class="halfway-rule"><span class="circle"></span>Academy management</div>
    <div style="display:flex;justify-content:space-between;align-items:center;">
        <h1>Partner academies</h1>
        <a class="btn btn-primary" href="<?= BASE_URL ?>academies/create.php">+ Add academy</a>
    </div>
    <?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>

    <div class="card">
        <table>
            <tr><th>Name</th><th>Location</th><th>Graduates</th><th>Established</th><th></th></tr>
            <?php foreach ($academies as $a): ?>
                <tr>
                    <td><?= e($a['name']) ?></td>
                    <td><?= e($a['location']) ?></td>
                    <td><?= (int) $academyModel->graduateCount($a['academy_id']) ?></td>
                    <td><?= e((string) $a['established_year']) ?></td>
                    <td style="display:flex;gap:8px;">
                        <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>academies/create.php?id=<?= (int) $a['academy_id'] ?>">Edit</a>
                        <form method="post" onsubmit="return confirm('Remove this academy? This cannot be undone.');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="delete_id" value="<?= (int) $a['academy_id'] ?>">
                            <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
</main>
<?php require APP_ROOT . '/includes/footer.php'; ?>
