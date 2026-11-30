<?php
session_start();

// Page réservée aux utilisateurs connectés
if (!isset($_SESSION["user_id"])) {
    header("Location: connexion.php");
    exit;
}

$userId = (int) $_SESSION["user_id"];
$erreur = "";
$message = "";

$pdo = new PDO(
    "mysql:host=mariadb;port=3306;dbname=my_database;charset=utf8mb4",
    "username",
    "password"
);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Jeton CSRF propre à la session
if (!isset($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Données actuelles de l'utilisateur
$stmt = $pdo->prepare("SELECT pseudo, email, bio FROM users WHERE id = :id");
$stmt->bindValue(":id", $userId, PDO::PARAM_INT);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Le compte n'existe plus : on ferme la session
if (!$user) {
    header("Location: deconnexion.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $pseudo = trim($_POST["pseudo"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $motDePasse = $_POST["password"] ?? "";
    $bio = trim($_POST["bio"] ?? "");
    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $token)) {
        $erreur = "Requête invalide.";
    } elseif ($pseudo === "" || strlen($pseudo) > 25) {
        $erreur = "Le pseudo est obligatoire (25 caractères maximum).";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
        $erreur = "L'adresse e-mail n'est pas valide.";
    } elseif ($motDePasse !== "" && strlen($motDePasse) < 8) {
        $erreur = "Le mot de passe doit contenir au moins 8 caractères.";
    } elseif (strlen($bio) > 500) {
        $erreur = "La bio ne doit pas dépasser 500 caractères.";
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
            $message = "Profil mis à jour.";
        } catch (PDOException $e) {
            // Pseudo ou e-mail déjà utilisé (colonnes UNIQUE)
            $erreur = "Ce pseudo ou cette adresse e-mail est déjà utilisé.";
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
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Votre profil - Proximusic</title>
</head>

<body>
    <header>
        <a href="index.php">Proximusic</a>
        <a href="deconnexion.php">Se déconnecter</a>
    </header>

    <main>
        <h1>Votre profil</h1>

        <?php if ($erreur !== "") { ?>
            <p><?= htmlspecialchars($erreur) ?></p>
        <?php } ?>

        <?php if ($message !== "") { ?>
            <p><?= htmlspecialchars($message) ?></p>
        <?php } ?>

        <form action="profil.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>">

            <p>
                <label for="pseudo">Pseudo</label><br>
                <input type="text" id="pseudo" name="pseudo" maxlength="25"
                    value="<?= htmlspecialchars($user["pseudo"]) ?>" required>
            </p>

            <p>
                <label for="email">Email</label><br>
                <input type="email" id="email" name="email" maxlength="100"
                    value="<?= htmlspecialchars($user["email"]) ?>" required>
            </p>

            <p>
                <label for="password">Mot de passe</label><br>
                <input type="password" id="password" name="password"
                    autocomplete="new-password" aria-describedby="password-help">
            </p>
            <p id="password-help">Laisse ce champ vide pour conserver ton mot de passe.</p>

            <p>
                <button type="submit">Sauvegarder</button>
            </p>

            <p>
                <label for="bio">Votre bio</label><br>
                <textarea id="bio" name="bio" rows="10" cols="35" maxlength="500"
                    placeholder="Votre bio..."><?= htmlspecialchars($user["bio"] ?? "") ?></textarea>
            </p>
        </form>

        <section>
            <h2>Vos groupes préférés</h2>

            <?php if (empty($groupes)) { ?>
                <p>Aucun groupe préféré pour le moment.</p>
            <?php } else { ?>
                <ul>
                    <?php foreach ($groupes as $groupe) { ?>
                        <li><?= htmlspecialchars($groupe) ?></li>
                    <?php } ?>
                </ul>
            <?php } ?>
        </section>
    </main>
</body>

</html>
