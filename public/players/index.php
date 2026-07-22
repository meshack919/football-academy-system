<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
$auth->requireRole(['player']);

$profile = (new Player())->findByUserId($auth->currentUserId());
if ($profile) {
    redirect('players/view.php?id=' . $profile['player_id']);
}
redirect('players/create.php');
