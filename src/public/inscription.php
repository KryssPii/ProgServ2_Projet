<?php
require_once __DIR__ . '/i18n/language.php';

$erreur = "";
$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $pseudo = trim($_POST["pseudo"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $motDePasse = $_POST["password"] ?? "";

    // Validation
    if ($pseudo === "" || strlen($pseudo) > 25) {
        $erreur = $t['error_pseudo_invalid'];
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
        $erreur = $t['error_email_invalid'];
    } elseif (strlen($motDePasse) < 8) {
        $erreur = $t['error_password_too_short'];
    } else {
        $pdo = new PDO(
            "mysql:host=mariadb;port=3306;dbname=my_database;charset=utf8mb4",
            "username",
            "password"
        );
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        // Hachage du mot de passe
        $hash = password_hash($motDePasse, PASSWORD_DEFAULT);

        try {
            // Requête préparée : protège contre l'injection SQL
            $sql = "INSERT INTO users (pseudo, email, password)
                    VALUES (:pseudo, :email, :password)";
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(":pseudo", $pseudo);
            $stmt->bindValue(":email", $email);
            $stmt->bindValue(":password", $hash);
            $stmt->execute();

            $message = $t['register_success'];
        } catch (PDOException $e) {
            // Pseudo ou e-mail déjà utilisé (colonnes UNIQUE)
            $erreur = $t['error_already_used'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?= $language ?>">

<head>
    <meta charset="UTF-8">
    <title><?= $t['register_title'] ?> - Proximusic</title>
</head>

<body>
    <!-- Un bouton par langue : envoie ?lang=xx à la page actuelle -->
    <form method="GET">
        <?= $t['language_label'] ?>
        <button type="submit" name="lang" value="fr">FR</button>
        <button type="submit" name="lang" value="en">EN</button>
        <button type="submit" name="lang" value="de">DE</button>
    </form>

    <h1><?= $t['register_title'] ?></h1>

    <?php if ($erreur !== "") { ?>
        <p><?= htmlspecialchars($erreur) ?></p>
    <?php } ?>

    <?php if ($message !== "") { ?>
        <p><?= htmlspecialchars($message) ?></p>
    <?php } ?>

    <form action="inscription.php" method="POST">
        <label for="pseudo"><?= $t['pseudo_label'] ?></label><br>
        <input type="text" id="pseudo" name="pseudo" maxlength="25" required>

        <br><br>

        <label for="email"><?= $t['email_label'] ?></label><br>
        <input type="email" id="email" name="email" maxlength="100" required>

        <br><br>

        <label for="password"><?= $t['password_label'] ?></label><br>
        <input type="password" id="password" name="password" required>

        <br><br>

        <button type="submit"><?= $t['register_button'] ?></button>
    </form>

    <p><a href="connexion.php"><?= $t['register_has_account'] ?></a></p>
</body>

</html>
