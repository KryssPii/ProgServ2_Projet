<?php
require_once __DIR__ . '/i18n/language.php';

require_once __DIR__ . '/Classes/Event.php';
require_once __DIR__ . '/Classes/Comment.php';
require_once __DIR__ . '/Classes/User.php';

require_once __DIR__ . '/Interfaces/EventManagerInterface.php';
require_once __DIR__ . '/Interfaces/CommentManagerInterface.php';
require_once __DIR__ . '/Interfaces/UserManagerInterface.php';

require_once __DIR__ . '/Managers/EventManager.php';
require_once __DIR__ . '/Managers/CommentManager.php';
require_once __DIR__ . '/Managers/UserManager.php';
require_once __DIR__ . '/Managers/AuthManager.php';
require_once __DIR__ . '/event_form.php';

$pdo = new PDO(
    "mysql:host=mariadb;port=3306;dbname=my_database;charset=utf8mb4",
    "username",
    "password"
);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$auth = new AuthManager($pdo);
$isLoggedIn = $auth->isLoggedIn();

$eventManager = new EventManager($pdo);
$commentManager = new CommentManager($pdo);
$userManager = new UserManager($pdo);

// Identifiant de l'événement passé dans l'URL : evenement.php?id=3
$eventId = (int) ($_GET["id"] ?? 0);
$event = $eventId > 0 ? $eventManager->getById($eventId) : null;

if ($event === null) {
    http_response_code(404);
}

$erreur = "";

// Ajout d'un commentaire : réservé aux utilisateurs connectés
if ($event !== null && $_SERVER["REQUEST_METHOD"] === "POST") {
    $contenu = trim($_POST["content"] ?? "");

    if (!$isLoggedIn) {
        header("Location: connexion.php");
        exit;
    } elseif ($contenu === "" || mb_strlen($contenu) > 300) {
        $erreur = $t['error_comment_invalid'];
    } else {
        $commentManager->add(new Comment(0, $auth->getUserId(), $eventId, $contenu));

        // Redirection pour éviter un double envoi en cas de rafraîchissement
        header("Location: evenement.php?id=" . $eventId);
        exit;
    }
}

$comments = [];
$artiste = null;
// Pseudos déjà chargés, pour ne pas refaire la requête à chaque commentaire
$pseudos = [];

if ($event !== null) {
    $artiste = $userManager->getById($event->getIdArtiste());
    $comments = $commentManager->getByEvent($eventId);

    foreach ($comments as $comment) {
        $idUser = $comment->getIdUser();
        if (!isset($pseudos[$idUser])) {
            $user = $userManager->getById($idUser);
            $pseudos[$idUser] = $user !== null ? $user->getPseudo() : "?";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?= $language ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $event !== null ? htmlspecialchars($event->getTitre()) : $t['event_not_found'] ?> - Proximusic</title>
</head>

<body>
    <header>
        <a href="index.php">Proximusic</a>
        <?php if ($isLoggedIn) { ?>
            <a href="profil.php"><?= $t['profile_link'] ?></a>
            <a href="deconnexion.php"><?= $t['logout_button'] ?></a>
        <?php } else { ?>
            <a href="connexion.php"><?= $t['login_button'] ?></a>
        <?php } ?>
        <!-- Un bouton par langue : on garde l'id de l'événement dans l'URL -->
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
            <h1><?= htmlspecialchars($event->getTitre()) ?></h1>

            <?php if ($isLoggedIn && canManageEvent($event, $auth)) { ?>
                <p>
                    <a href="modifier_evenement.php?id=<?= $eventId ?>"><?= $t['event_edit_link'] ?></a>
                    <a href="supprimer_evenement.php?id=<?= $eventId ?>"><?= $t['event_delete_link'] ?></a>
                </p>
            <?php } ?>

            <?php if ($event->getImage() !== null) { ?>
                <p><img src="<?= htmlspecialchars($event->getImage()) ?>" alt="<?= htmlspecialchars($event->getTitre()) ?>" width="300"></p>
            <?php } ?>

            <ul>
                <li><?= $t['event_artist_label'] ?> <?= htmlspecialchars($artiste !== null ? $artiste->getPseudo() : "?") ?></li>
                <li><?= $t['event_datetime_label'] ?> <?= date('d.m.Y H:i', strtotime($event->getDateEvenement())) ?></li>
                <li><?= $t['event_place_label'] ?> <?= htmlspecialchars($event->getLieu()) ?></li>
                <li><?= $t['event_city_label'] ?> <?= htmlspecialchars($event->getVille()) ?></li>
                <?php if ($event->getAdresse() !== null) { ?>
                    <li><?= $t['event_address_label'] ?> <?= htmlspecialchars($event->getAdresse()) ?></li>
                <?php } ?>
            </ul>

            <?php if ($event->getDescription() !== "") { ?>
                <p><?= nl2br(htmlspecialchars($event->getDescription())) ?></p>
            <?php } ?>

            <?php if ($event->getLienReservation() !== null) { ?>
                <p><a href="<?= htmlspecialchars($event->getLienReservation()) ?>" target="_blank" rel="noopener"><?= $t['event_ticket_link'] ?></a></p>
            <?php } ?>

            <section>
                <h2><?= $t['event_comments_title'] ?></h2>

                <?php if (empty($comments)) { ?>
                    <p><?= $t['event_no_comment'] ?></p>
                <?php } else { ?>
                    <ul>
                        <?php foreach ($comments as $comment) { ?>
                            <li>
                                <strong><?= htmlspecialchars($pseudos[$comment->getIdUser()]) ?></strong> :
                                <?= nl2br(htmlspecialchars($comment->getContenu())) ?>
                            </li>
                        <?php } ?>
                    </ul>
                <?php } ?>

                <?php if ($isLoggedIn) { ?>
                    <?php if ($erreur !== "") { ?>
                        <p><?= htmlspecialchars($erreur) ?></p>
                    <?php } ?>

                    <form action="evenement.php?id=<?= $eventId ?>" method="POST">
                        <p>
                            <label for="content"><?= $t['event_comment_label'] ?></label><br>
                            <textarea id="content" name="content" rows="4" cols="40" maxlength="300" required><?= htmlspecialchars($contenu ?? "") ?></textarea>
                        </p>
                        <p>
                            <button type="submit"><?= $t['event_comment_button'] ?></button>
                        </p>
                    </form>
                <?php } else { ?>
                    <p><a href="connexion.php"><?= $t['event_login_to_comment'] ?></a></p>
                <?php } ?>
            </section>
        <?php } ?>
    </main>
</body>

</html>
