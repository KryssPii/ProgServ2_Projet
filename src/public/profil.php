<?php
require_once __DIR__ . '/i18n/language.php';
require_once __DIR__ . '/Managers/AuthManager.php';

$pdo = new PDO(
    "mysql:host=mariadb;port=3306;dbname=my_database;charset=utf8mb4",
    "username",
    "password"
);
$auth = new AuthManager($pdo);
$auth->requireRole('guest', 'artist', 'admin');
$userId = $auth->getUserId();

$userId = (int) $_SESSION["user_id"];
$erreur = "";
$message = "";


$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Jeton CSRF propre à la session
if (!isset($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Données actuelles de l'utilisateur
$stmt = $pdo->prepare("SELECT pseudo, email, bio, role FROM users WHERE id = :id");
$stmt->bindValue(":id", $userId, PDO::PARAM_INT);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Le compte n'existe plus : on ferme la session
if (!$user) {
    header("Location: deconnexion.php");
    exit;
}

// Met à jour le rôle, au cas où l'administrateur l'a changé
$_SESSION["role"] = $user["role"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $pseudo = trim($_POST["pseudo"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $motDePasse = $_POST["password"] ?? "";
    $bio = trim($_POST["bio"] ?? "");
    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $token)) {
        $erreur = $t['error_invalid_request'];
    } elseif ($pseudo === "" || strlen($pseudo) > 25) {
        $erreur = $t['error_pseudo_invalid'];
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
        $erreur = $t['error_email_invalid'];
    } elseif ($motDePasse !== "" && strlen($motDePasse) < 8) {
        $erreur = $t['error_password_too_short'];
    } elseif (strlen($bio) > 500) {
        $erreur = $t['error_bio_too_long'];
    } else {
        try {
            if ($motDePasse !== "") {
                $sql = "UPDATE users
                        SET pseudo = :pseudo, email = :email, bio = :bio, password = :password
                        WHERE id = :id";
            } else {
                $sql = "UPDATE users
                        SET pseudo = :pseudo, email = :email, bio = :bio
                        WHERE id = :id";
            }

            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(":pseudo", $pseudo);
            $stmt->bindValue(":email", $email);
            $stmt->bindValue(":bio", $bio);
            $stmt->bindValue(":id", $userId, PDO::PARAM_INT);
            if ($motDePasse !== "") {
                $stmt->bindValue(":password", password_hash($motDePasse, PASSWORD_DEFAULT));
            }
            $stmt->execute();

            $user = ["pseudo" => $pseudo, "email" => $email, "bio" => $bio];
            $message = $t['profile_updated'];
        } catch (PDOException $e) {
            // Pseudo ou e-mail déjà utilisé (colonnes UNIQUE)
            $erreur = $t['error_already_used'];
        }
    }

    // En cas d'erreur, on réaffiche ce que l'utilisateur a saisi
    if ($erreur !== "" && isset($pseudo)) {
        $user = ["pseudo" => $pseudo, "email" => $email, "bio" => $bio];
    }
}

// Groupes (artistes) préférés : organisateurs des événements mis en favoris
$stmt = $pdo->prepare(
    "SELECT DISTINCT u.pseudo
     FROM favorites f
     JOIN events e ON e.id = f.event_id
     JOIN users u ON u.id = e.id_role
     WHERE f.user_id = :id
     ORDER BY u.pseudo"
);
$stmt->bindValue(":id", $userId, PDO::PARAM_INT);
$stmt->execute();
$groupes = $stmt->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="<?= $language ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $t['profile_title'] ?> - Proximusic</title>
</head>

<body>
    <header>
        <a href="index.php">Proximusic</a>
        <a href="deconnexion.php"><?= $t['logout_button'] ?></a>
        <!-- Un bouton par langue : envoie ?lang=xx à la page actuelle -->
        <form method="GET">
            <?= $t['language_label'] ?>
            <button type="submit" name="lang" value="fr">FR</button>
            <button type="submit" name="lang" value="en">EN</button>
            <button type="submit" name="lang" value="de">DE</button>
        </form>
    </header>

    <main>
        <h1><?= $t['profile_title'] ?></h1>

        <?php if ($erreur !== "") { ?>
            <p><?= htmlspecialchars($erreur) ?></p>
        <?php } ?>

        <?php if ($message !== "") { ?>
            <p><?= htmlspecialchars($message) ?></p>
        <?php } ?>

        <form action="profil.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>">

            <p>
                <label for="pseudo"><?= $t['pseudo_label'] ?></label><br>
                <input type="text" id="pseudo" name="pseudo" maxlength="25"
                    value="<?= htmlspecialchars($user["pseudo"]) ?>" required>
            </p>

            <p>
                <label for="email"><?= $t['email_label'] ?></label><br>
                <input type="email" id="email" name="email" maxlength="100"
                    value="<?= htmlspecialchars($user["email"]) ?>" required>
            </p>

            <p>
                <label for="password"><?= $t['password_label'] ?></label><br>
                <input type="password" id="password" name="password"
                    autocomplete="new-password" aria-describedby="password-help">
            </p>
            <p id="password-help"><?= $t['profile_password_help'] ?></p>

            <p>
                <button type="submit"><?= $t['profile_save_button'] ?></button>
            </p>

            <p>
                <label for="bio"><?= $t['profile_bio_label'] ?></label><br>
                <textarea id="bio" name="bio" rows="10" cols="35" maxlength="500"
                    placeholder="<?= $t['profile_bio_placeholder'] ?>"><?= htmlspecialchars($user["bio"] ?? "") ?></textarea>
            </p>
        </form>

        <section>
            <h2><?= $t['profile_favorite_bands_title'] ?></h2>

            <?php if (empty($groupes)) { ?>
                <p><?= $t['profile_no_favorite_band'] ?></p>
            <?php } else { ?>
                <ul>
                    <?php foreach ($groupes as $groupe) { ?>
                        <li><?= htmlspecialchars($groupe) ?></li>
                    <?php } ?>
                </ul>
            <?php } ?>
        </section>
    </main>

    <?php if ($auth->hasRole('guest')) { ?>
        <footer>
            <form action="demande_artiste.php" method="GET">
                <button type="submit"><?= $t['profile_artist_request_button'] ?></button>
            </form>
        </footer>
    <?php } ?>
</body>

</html>
