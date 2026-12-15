<?php
session_start();
require_once __DIR__ . '/i18n/language.php';

require_once __DIR__ . '/Classes/Event.php';
require_once __DIR__ . '/Classes/Favorite.php';
require_once __DIR__ . '/Classes/Comment.php';

require_once __DIR__ . '/Interfaces/EventManagerInterface.php';
require_once __DIR__ . '/Interfaces/FavoriteManagerInterface.php';
require_once __DIR__ . '/Interfaces/CommentManagerInterface.php';

require_once __DIR__ . '/Managers/EventManager.php';
require_once __DIR__ . '/Managers/FavoriteManager.php';
require_once __DIR__ . '/Managers/CommentManager.php';
require_once __DIR__ . '/Managers/AuthManager.php';

require_once __DIR__ . '/request.php';

$pdo = new PDO(
    'mysql:host=mariadb;port=3306;dbname=my_database;charset=utf8mb4',
    'username',
    'password'
);
$auth = new AuthManager($pdo);
$isLoggedIn = $auth->isLoggedIn();
$eventManager = new EventManager($pdo);
$favoriteManager = new FavoriteManager($pdo);
$commentManager = new CommentManager($pdo);

$events = [];

foreach ($eventManager->getAll() as $event) {
    $events[] = [
        'ID' => $event->getId(),
        'Titre' => $event->getTitre(),
        'Date' => $event->getDateEvenement(),
        'Ville' => $event->getVille(),
        'Lieu' => $event->getLieu()
    ];
}

$isLoggedIn = isset($_SESSION["user_id"]);
$isAdmin = $isLoggedIn && ($_SESSION["role"] ?? "") === "admin";

$favorites = [];

if ($isLoggedIn) {
    foreach ($favoriteManager->getByUser((int) $_SESSION["user_id"]) as $favorite) {
        $event = $eventManager->getById($favorite->getIdEvent());

        if ($event !== null) {
            $favorites[] = [
                'ID' => $event->getId(),
                'Titre' => $event->getTitre(),
                'Date' => $event->getDateEvenement(),
                'Ville' => $event->getVille(),
                'Lieu' => $event->getLieu()
            ];
        }
    }
}
$comments = [];
foreach ($commentManager->getByEvent(1) as $comment) {
    $comments[] = [
        'ID' => $comment->getId(),
        'Utilisateur' => $comment->getIdUser(),
        'Commentaire' => $comment->getContenu()
    ];
}
?>


<!DOCTYPE html>
<html lang="<?= $language ?>">

<head>
    <link rel="stylesheet" href="./css/style.css">
</head>
<header class="header">
    <!-- Un bouton par langue -->
    <form class="lang" method="GET">
        <?= $t['language_label'] ?>
        <button type="submit" name="lang" value="fr">FR</button>
        <button type="submit" name="lang" value="en">EN</button>
        <button type="submit" name="lang" value="de">DE</button>
    </form>

    <a class="logo" href="/">Proximusic</a>
    <?php if ($isLoggedIn) { ?>
        <a class="btn" href="./profil.php"><?= $t['profile_link'] ?></a>
        <?php if ($auth->hasRole('artist')) { ?>
            <a class="btn" href="./mes_evenements.php"><?= $t['my_events_link'] ?></a>
        <?php } ?>
        <?php if ($isAdmin) { ?>
            <a class="btn" href="./admin.php">Admin</a>
        <?php } ?>
    <?php } else { ?>
        <a class="btn" href="./connexion.php"><?= $t['login_button'] ?></a>
    <?php } ?>

</header>
<main class="container">
    <section>
        <h2><?= $t['home_discoveries_title'] ?></h2>
        <div class="discoveries">
            <article class="discovery"><span class="tag">#popmélancolique</span>
                <h3>Faustine</h3>
            </article>
        </div>
    </section>
    <section>
        <h2 id="incomming"><?= $t['home_events_title'] ?></h2>
        <?php if (empty($events)) { ?>
            <p><?= $t['no_result'] ?></p>
        <?php } else { ?>
            <ul class="events">
                <?php foreach ($events as $event) { ?>
                    <li class="event">
                        <a class="event__name" href="./evenement.php?id=<?= (int) $event['ID'] ?>"><?= htmlspecialchars($event['Titre'] . ' - ' . $event['Lieu'] . ', ' . $event['Ville']) ?></a>
                        <time class="event__date" datetime="<?= htmlspecialchars($event['Date']) ?>"><?= date('d.m.y', strtotime($event['Date'])) ?></time>
                    </li>
                <?php } ?>
            </ul>
        <?php } ?>
    </section>
</main>

</html>
