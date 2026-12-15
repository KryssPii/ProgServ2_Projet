<?php
require_once __DIR__ . '/i18n/language.php';

require_once __DIR__ . '/Classes/Event.php';
require_once __DIR__ . '/Interfaces/EventManagerInterface.php';
require_once __DIR__ . '/Managers/EventManager.php';
require_once __DIR__ . '/Managers/AuthManager.php';

$pdo = new PDO(
    "mysql:host=mariadb;port=3306;dbname=my_database;charset=utf8mb4",
    "username",
    "password"
);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$auth = new AuthManager($pdo);
$auth->requireRole('artist');

$eventManager = new EventManager($pdo);
$events = $eventManager->getByArtiste($auth->getUserId());

// Message de confirmation après une création / modification / suppression.
// On n'accepte que les valeurs connues pour ne pas afficher n'importe quoi.
$messages = [
    'created' => $t['event_created'],
    'updated' => $t['event_updated'],
    'deleted' => $t['event_deleted'],
];
$message = $messages[$_GET["message"] ?? ""] ?? "";
?>
<!DOCTYPE html>
<html lang="<?= $language ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $t['my_events_title'] ?> - Proximusic</title>
</head>

<body>
    <header>
        <a href="index.php">Proximusic</a>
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
        <h1><?= $t['my_events_title'] ?></h1>

        <?php if ($message !== "") { ?>
            <p><?= htmlspecialchars($message) ?></p>
        <?php } ?>

        <p><a href="creer_evenement.php"><?= $t['event_create_title'] ?></a></p>

        <?php if (empty($events)) { ?>
            <p><?= $t['my_events_none'] ?></p>
        <?php } else { ?>
            <table>
                <tr>
                    <th><?= $t['event_title_label'] ?></th>
                    <th><?= $t['event_datetime_label'] ?></th>
                    <th><?= $t['event_place_label'] ?></th>
                    <th><?= $t['event_city_label'] ?></th>
                    <th></th>
                </tr>
                <?php foreach ($events as $event) { ?>
                    <tr>
                        <td><?= htmlspecialchars($event->getTitre()) ?></td>
                        <td><?= date('d.m.Y H:i', strtotime($event->getDateEvenement())) ?></td>
                        <td><?= htmlspecialchars($event->getLieu()) ?></td>
                        <td><?= htmlspecialchars($event->getVille()) ?></td>
                        <td>
                            <a href="evenement.php?id=<?= (int) $event->getId() ?>"><?= $t['event_view_link'] ?></a>
                            <a href="modifier_evenement.php?id=<?= (int) $event->getId() ?>"><?= $t['event_edit_link'] ?></a>
                            <a href="supprimer_evenement.php?id=<?= (int) $event->getId() ?>"><?= $t['event_delete_link'] ?></a>
                        </td>
                    </tr>
                <?php } ?>
            </table>
        <?php } ?>
    </main>
</body>

</html>
