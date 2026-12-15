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

// Un artiste supprime ses événements, l'administrateur peut tous les supprimer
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

// La suppression n'a lieu qu'après l'envoi du formulaire de confirmation (POST).
// Ouvrir la page (GET) affiche seulement la question.
if ($event !== null && $_SERVER["REQUEST_METHOD"] === "POST") {
    // Les commentaires et favoris liés sont supprimés par ON DELETE CASCADE
    $eventManager->remove($eventId);
    redirectAfterEventAction($auth, 'deleted');
}
?>
<!DOCTYPE html>
<html lang="<?= $language ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $t['event_delete_title'] ?> - Proximusic</title>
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
            <h1><?= $t['event_delete_title'] ?></h1>

            <p><strong><?= htmlspecialchars($event->getTitre()) ?></strong>
                (<?= date('d.m.Y H:i', strtotime($event->getDateEvenement())) ?>,
                <?= htmlspecialchars($event->getLieu()) ?>, <?= htmlspecialchars($event->getVille()) ?>)</p>

            <p><?= $t['event_delete_confirm'] ?></p>

            <form action="supprimer_evenement.php?id=<?= $eventId ?>" method="POST">
                <button type="submit"><?= $t['event_delete_button'] ?></button>
                <a href="evenement.php?id=<?= $eventId ?>"><?= $t['event_cancel'] ?></a>
            </form>
        <?php } ?>
    </main>
</body>

</html>
