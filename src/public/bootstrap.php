<?php
// Configuration centralisée : chemins et connexion à la base de données.
// Seul fichier à adapter selon l'environnement (Docker local, Infomaniak).

// Racine du projet (dossier contenant config/, utils/ et src/).
// Sur Infomaniak, si tu déploies autrement, change uniquement cette ligne.
const ROOT_PATH = __DIR__ . '/../..';

const CONFIG_PATH = ROOT_PATH . '/config';
const UTILS_PATH = ROOT_PATH . '/utils';
const MAIL_CONFIGURATION_FILE = CONFIG_PATH . '/mail.ini';
const DATABASE_CONFIGURATION_FILE = CONFIG_PATH . '/database.ini';

require_once UTILS_PATH . '/autoloader.php';

// Lit la configuration de la base. Sans database.ini, on utilise
// les valeurs du Docker local.
function getDatabaseConfig(): array {
    $defaults = [
        'host' => 'mariadb',
        'port' => 3306,
        'dbname' => 'my_database',
        'username' => 'username',
        'password' => 'password',
    ];

    if (is_file(DATABASE_CONFIGURATION_FILE)) {
        $config = parse_ini_file(DATABASE_CONFIGURATION_FILE);
        if ($config !== false) {
            return array_merge($defaults, $config);
        }
    }
    return $defaults;
}

// Crée la connexion PDO utilisée par toutes les pages.
function createPdo(): PDO {
    $c = getDatabaseConfig();
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        $c['host'], $c['port'], $c['dbname']
    );
    return new PDO($dsn, $c['username'], $c['password']);
}
