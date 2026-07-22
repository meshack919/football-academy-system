<?php
require_once __DIR__ . '/../includes/bootstrap.php';

if ($auth->isLoggedIn()) {
    redirect('dashboard.php');
}

$error = null;
$success = flash('success');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $identifier = trim($_POST['identifier'] ?? '');
    $password = (string) ($_POST['password'] ?? '');

    try {
        $auth->loginUser($identifier, $password);
        redirect('dashboard.php');
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

$pageTitle = 'Log in';
require APP_ROOT . '/includes/header.php';
?>
<main class="page container" style="max-width:440px;">
    <div class="halfway-rule"><span class="circle"></span>Welcome back</div>
    <h1>Log in</h1>

    <?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

    <form method="post" class="card">
        <?= csrf_field() ?>
        <label for="identifier">Username or email</label>
        <input id="identifier" name="identifier" required autofocus>
        <label for="password">Password</label>
        <input id="password" type="password" name="password" required>
        <p style="margin-top:20px;"><button class="btn btn-primary" type="submit">Log in</button></p>
    </form>
    <p style="color:var(--chalk-dim);">New here? <a href="<?= BASE_URL ?>register.php">Create an account</a></p>
</main>
<?php require APP_ROOT . '/includes/footer.php'; ?>
