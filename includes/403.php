<?php $pageTitle = 'Access denied'; require APP_ROOT . '/includes/header.php'; ?>
<main class="page container">
    <div class="halfway-rule"><span class="circle"></span>403 — Offside</div>
    <h1>You don't have access to this area</h1>
    <p>Your account role doesn't permit this action. If you believe this is a mistake, contact an administrator.</p>
    <a class="btn btn-primary" href="<?= BASE_URL ?>dashboard.php">Back to dashboard</a>
</main>
<?php require APP_ROOT . '/includes/footer.php'; ?>
