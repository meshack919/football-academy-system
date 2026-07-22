<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
$auth->requireRole(['player', 'super_admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('dashboard.php');
}
csrf_verify();

$playerId = (int) $_POST['id'];
$playerModel = new Player();
$profile = $playerModel->find($playerId);

if (!$profile) {
    redirect('dashboard.php');
}

// Ownership check: players may only delete their own profile.
if ($auth->currentRole() === 'player' && $profile['user_id'] != $auth->currentUserId()) {
    http_response_code(403);
    require APP_ROOT . '/includes/403.php';
    exit;
}

$playerModel->delete($playerId);
$auth->log($auth->currentUserId(), 'player_profile_deleted', 'player_id=' . $playerId);
flash('success', 'Profile deleted.');
redirect('dashboard.php');
