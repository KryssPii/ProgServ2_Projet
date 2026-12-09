<?php
// Retourne la configuration : config.php s'il existe (production), sinon config.example.php (local Docker).
function getPdo(): PDO {
    $file = file_exists(__DIR__ . '/config.php') ? 'config.php' : 'config.example.php';
    $c = require __DIR__ . '/' . $file;
    $pdo = new PDO(
        "mysql:host={$c['host']};port={$c['port']};dbname={$c['dbname']};charset=utf8mb4",
        $c['user'],
        $c['password']
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    return $pdo;
}
