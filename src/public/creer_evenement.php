<?php
require_once __DIR__ . '/i18n/language.php';

require_once __DIR__ . '/Classes/Event.php';
require_once __DIR__ . '/Interfaces/EventManagerInterface.php';
require_once __DIR__ . '/Managers/EventManager.php';
require_once __DIR__ . '/Managers/AuthManager.php';
require_once __DIR__ . '/event_form.php';

$pdo = new PDO(
    "mysql:host=mariadb;port=3306;dbname=my_database;charset=utf8mb4",
    "username",
    "password"
);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Seuls les artistes peuvent créer un événement
$auth = new AuthManager($pdo);
$auth->requireRole('artist');

$eventManager = new EventManager($pdo);
$valeurs = emptyEventFormValues();
$erreur = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $valeurs = readEventForm($_POST);
    $erreur = validateEventForm($valeurs, $t);

    if ($erreur === "") {
        $eventManager->add(formValuesToEvent($valeurs, $auth->getUserId()));
        redirectAfterEventAction($auth, 'created');
    }
}
?>
<!DOCTYPE html>
<html lang="<?= $language ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $t['event_create_title'] ?> - Proximusic</title>
</head>

<body>
    <header>
        <a href="index.php">Proximusic</a>
        <a href="mes_evenements.php"><?= $t['my_events_link'] ?></a>
        <a href="profil.php"><?= $t['profile_link'] ?></a>
        <a href="deconnexion.php"><?= $t['logout_button'] ?></a>
        <form method="GET">
            <?= $t['language_label'] ?>
            <button type="submit" name="lang" value="fr">FR</button>
            <button type="submit" name="lang" value="en">EN</button>
            <button type="submit" name="lang" value="de">DE</button>
        </form>
    </header>

    <main>
        <h1><?= $t['event_create_title'] ?></h1>

        <?php if ($erreur !== "") { ?>
            <p><?= htmlspecialchars($erreur) ?></p>
        <?php } ?>

        <?php displayEventForm($valeurs, 'creer_evenement.php', $t['event_create_button'], $t); ?>
    </main>
</body>

</html>
