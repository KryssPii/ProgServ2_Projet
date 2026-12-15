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

// Un artiste modifie ses événements, l'administrateur peut tous les modifier
$auth = new AuthManager($pdo);
$auth->requireRole('artist', 'admin');

$eventManager = new EventManager($pdo);
$eventId = (int) ($_GET["id"] ?? 0);
$event = $eventId > 0 ? $eventManager->getById($eventId) : null;

if ($event === null) {
    http_response_code(404);
} elseif (!canManageEvent($event, $auth)) {
    header("Location: 403.php");
    exit;
}

$erreur = "";
$valeurs = $event !== null ? eventToFormValues($event) : emptyEventFormValues();

if ($event !== null && $_SERVER["REQUEST_METHOD"] === "POST") {
    $valeurs = readEventForm($_POST);
    $erreur = validateEventForm($valeurs, $t);

    if ($erreur === "") {
        // L'artiste d'origine est conservé, même si c'est l'admin qui modifie
        $eventManager->update(formValuesToEvent($valeurs, $event->getIdArtiste(), $eventId));
        redirectAfterEventAction($auth, 'updated', $eventId);
    }
}
?>
<!DOCTYPE html>
<html lang="<?= $language ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $t['event_edit_title'] ?> - Proximusic</title>
</head>

<body>
    <header>
        <a href="index.php">Proximusic</a>
        <?php if ($auth->hasRole('artist')) { ?>
            <a href="mes_evenements.php"><?= $t['my_events_link'] ?></a>
        <?php } ?>
        <a href="profil.php"><?= $t['profile_link'] ?></a>
        <a href="deconnexion.php"><?= $t['logout_button'] ?></a>
        <form method="GET">
            <input type="hidden" name="id" value="<?= $eventId ?>">
            <?= $t['language_label'] ?>
            <button type="submit" name="lang" value="fr">FR</button>
            <button type="submit" name="lang" value="en">EN</button>
            <button type="submit" name="lang" value="de">DE</button>
        </form>
    </header>

    <main>
        <?php if ($event === null) { ?>
            <h1><?= $t['event_not_found'] ?></h1>
            <p><a href="index.php"><?= $t['event_back_home'] ?></a></p>
        <?php } else { ?>
            <h1><?= $t['event_edit_title'] ?></h1>

            <?php if ($erreur !== "") { ?>
                <p><?= htmlspecialchars($erreur) ?></p>
            <?php } ?>

            <?php displayEventForm($valeurs, 'modifier_evenement.php?id=' . $eventId, $t['event_edit_button'], $t); ?>

            <p><a href="evenement.php?id=<?= $eventId ?>"><?= $t['event_cancel'] ?></a></p>
        <?php } ?>
    </main>
</body>

</html>
