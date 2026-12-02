<?php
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

require_once __DIR__ . '/request.php';

$pdo = new PDO(
    'mysql:host=mariadb;port=3306;dbname=my_database;charset=utf8mb4',
    'username',
    'password'
);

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

$favorites = [];

foreach ($favoriteManager->getByUser(1) as $favorite) {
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
    <form class="langue" method="GET">
        <?= $t['language_label'] ?>
        <button class="button" type="submit" name="lang" value="fr">FR</button>
        <button class="button" type="submit" name="lang" value="en">EN</button>
        <button class="button" type="submit" name="lang" value="de">DE</button>
    </form>

    <a class="logo" href="/">Proximusic</a>
    <a class="button" href="./connexion.php"><?= $t['login_button'] ?></a>
</header>
<main>
    <section>
        <h2><?= $t['home_discoveries_title'] ?></h2>
        <div class="decouvertes">
            <a class="carte" href="#">
                <div class="visuel v1"></div>
                <p>Faustine<br>#popmélancolique</p>
            </a>
            <a class="carte" href="#">
                <div class="visuel v2"></div>
                <p>Alcest<br>#blackgaze</p>
            </a>
            <a class="carte" href="#">
                <div class="visuel v3"></div>
                <p>Skelesys<br>#darkwave</p>
            </a>
            <a class="carte" href="#">
                <div class="visuel v4"></div>
                <p>Dibby<br>#rapengagé</p>
            </a>
        </div>
    </section>
    <section>
        <h2 id="incomming"><?= $t['home_events_title'] ?></h2>
        <!-- PlaceHolder d'example -->
        <ul class="evenements">
            <li><a class="evenement" href="#"><span class="nom">Portugal.The man – Docks, Lausanne</span><time>26.11.26</time></a></li>
            <li><a class="evenement" href="#"><span class="nom">Leo Middea – Jazz Club, Lausanne</span><time>11.12.26</time></a></li>
            <li><a class="evenement" href="#"><span class="nom">Duel de piano – Casino Théâtre, Rolle</span><time>13.10.26</time></a></li>
            <li><a class="evenement" href="#"><span class="nom">Nova Jazz – école nova jazz, Yverdon</span><time>05.10.26</time></a></li>
            <li><a class="evenement" href="#"><span class="nom">Pogo – Citron masqué, Yverdon</span><time>04.09.26</time></a></li>
            <li><a class="evenement" href="#"><span class="nom">DarkTek – La bille, la Sarraz</span><time>20.05.26</time></a></li>
            <li><a class="evenement" href="#"><span class="nom">A6iel – place du château, Orbe</span><time>19.08.26</time></a></li>
            <li><a class="evenement" href="#"><span class="nom">Noctil – L’Usine, Genève</span><time>11.04.26</time></a></li>
        </ul>
    </section>
</main>
<footer>
    <p>Ceci est un site fictive dans le cadre d'un cours</p>
</footer>

</html>
