<?php
require_once __DIR__ . '/i18n/language.php';

session_start();

$erreur = "";
$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? "");
    $motDePasse = $_POST["password"] ?? "";

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $motDePasse === "") {
        $erreur = $t['error_login_invalid'];
    } else {
        $pdo = new PDO(
            "mysql:host=mariadb;port=3306;dbname=my_database;charset=utf8mb4",
            "username",
            "password"
        );
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        // Requête préparée : protège contre l'injection SQL
        $sql = "SELECT id, pseudo, password FROM users WHERE email = :email";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(":email", $email);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // Vérification du mot de passe haché
        if ($user && password_verify($motDePasse, $user["password"])) {
            // Nouvel identifiant de session : protège contre la fixation de session
            session_regenerate_id(true);
            $_SESSION["user_id"] = (int) $user["id"];

            header("Location: profil.php");
            exit;
        } else {
            $erreur = $t['error_login_invalid'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?= $language ?>">

<head>
    <meta charset="UTF-8">
    <title><?= $t['login_title'] ?> - Proximusic</title>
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

<body>
    <h1><?= $t['login_title'] ?></h1>

    <?php if ($erreur !== "") { ?>
        <p><?= htmlspecialchars($erreur) ?></p>
    <?php } ?>

    <?php if ($message !== "") { ?>
        <p><?= htmlspecialchars($message) ?></p>
    <?php } ?>

    <form action="connexion.php" method="POST">
        <label for="email"><?= $t['email_label'] ?></label><br>
        <input type="email" id="email" name="email" maxlength="100" required>

        <br><br>

        <label for="password"><?= $t['password_label'] ?></label><br>
        <input type="password" id="password" name="password" required>

        <br><br>

        <button type="submit"><?= $t['login_button'] ?></button>
    </form>

    <p><a href="inscription.php"><?= $t['login_no_account'] ?></a></p>
</body>

</html>
