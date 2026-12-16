<?php
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/Interfaces/AuthManagerInterface.php';
require_once __DIR__ . '/Managers/AuthManager.php';

$pdo = createPdo();
$auth = new AuthManager($pdo);
$auth->logout();

header("Location: index.php");
exit;
