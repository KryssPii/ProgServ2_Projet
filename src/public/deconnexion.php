<?php
require_once __DIR__ . '/Interfaces/AuthManagerInterface.php';
require_once __DIR__ . '/Managers/AuthManager.php';

$pdo = new PDO(
    "mysql:host=mariadb;port=3306;dbname=my_database;charset=utf8mb4",
    "username",
    "password"
);
$auth = new AuthManager($pdo);
$auth->logout();

header("Location: index.php");
exit;
