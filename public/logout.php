<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$auth->logout();
redirect('login.php');
