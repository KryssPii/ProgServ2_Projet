<?php
require_once __DIR__ . '/i18n/language.php';
require_once __DIR__ . '/Managers/AuthManager.php';
require_once __DIR__ . '/../../utils/autoloader.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

const MAIL_CONFIGURATION_FILE = __DIR__ . '/../../config/mail.ini';

$pdo = new PDO(
    "mysql:host=mariadb;port=3306;dbname=my_database;charset=utf8mb4",
    "username",
    "password"
);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Seuls les clients peuvent demander à devenir artiste
$auth = new AuthManager($pdo);
$auth->requireRole('guest');

// Pseudo et e-mail du client, pour l'e-mail
$stmt = $pdo->prepare("SELECT pseudo, email FROM users WHERE id = :id");
$stmt->bindValue(":id", $auth->getUserId(), PDO::PARAM_INT);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Le compte n'existe plus : on ferme la session
if (!$user) {
    header("Location: deconnexion.php");
    exit;
}

$erreur = "";
$message = "";
$nomArtiste = "";
$descriptionArtiste = "";
$liensReseaux = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nomArtiste = trim($_POST["nom_artiste"] ?? "");
    $descriptionArtiste = trim($_POST["description_artiste"] ?? "");
    $liensReseaux = trim($_POST["liens_reseaux"] ?? "");

    if ($nomArtiste === "" || mb_strlen($nomArtiste) > 50) {
        $erreur = $t['error_artist_name_invalid'];
    } elseif ($descriptionArtiste === "" || mb_strlen($descriptionArtiste) > 500) {
        $erreur = $t['error_artist_description_invalid'];
    } elseif ($liensReseaux === "" || mb_strlen($liensReseaux) > 500) {
        $erreur = $t['error_artist_links_invalid'];
    } else {
        // Envoie la demande par e-mail à l'administrateur
        $config = parse_ini_file(MAIL_CONFIGURATION_FILE, true);

        if (!$config) {
            throw new Exception("Erreur lors de la lecture du fichier de configuration : " .
                MAIL_CONFIGURATION_FILE);
        }

        $host = $config['host'];
        $port = filter_var($config['port'], FILTER_VALIDATE_INT);
        $authentication = filter_var($config['authentication'], FILTER_VALIDATE_BOOLEAN);
        $username = $config['username'];
        $password = $config['password'];
        $from_email = $config['from_email'];
        $from_name = $config['from_name'];

        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host = $host;
            $mail->Port = $port;
            $mail->SMTPAuth = $authentication;
            if ($authentication) {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
                $mail->Username = $username;
                $mail->Password = $password;
            }
            $mail->CharSet = "UTF-8";
            $mail->Encoding = "base64";

            // Expéditeur et destinataire
            $mail->setFrom($from_email, $from_name);
            $mail->addAddress('admin@example.com', 'Administrateur Proximusic');

            // Création du corps du mail
            $body = "{$user['pseudo']} ({$user['email']}) demande à devenir artiste.

            Nom d'artiste : {$nomArtiste}
            Description : {$descriptionArtiste}
            Liens réseaux : {$liensReseaux}

            Changer son rôle : http://localhost:8080/src/public/admin.php";

            // Contenu du mail
            $mail->isHTML(true);
            $mail->Subject = "Demande pour devenir artiste : {$user['pseudo']}";
            $mail->Body    = nl2br(htmlspecialchars($body));
            $mail->AltBody = $body;

            $mail->send();

            $message = $t['profile_artist_request_sent'];

            // Vide le formulaire après l'envoi
            $nomArtiste = "";
            $descriptionArtiste = "";
            $liensReseaux = "";
        } catch (Exception $e) {
            $erreur = "Erreur lors de l'envoi de l'e-mail : {$mail->ErrorInfo}";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?= $language ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $t['profile_artist_request_title'] ?> - Proximusic</title>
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
        <h1><?= $t['profile_artist_request_title'] ?></h1>

        <?php if ($erreur !== "") { ?>
            <p><?= htmlspecialchars($erreur) ?></p>
        <?php } ?>

        <?php if ($message !== "") { ?>
            <p><?= htmlspecialchars($message) ?></p>
        <?php } ?>

        <form action="demande_artiste.php" method="POST">
            <p>
                <label for="nom_artiste"><?= $t['artist_name_label'] ?></label><br>
                <input type="text" id="nom_artiste" name="nom_artiste" maxlength="50"
                    value="<?= htmlspecialchars($nomArtiste) ?>" required>
            </p>

            <p>
                <label for="description_artiste"><?= $t['artist_description_label'] ?></label><br>
                <textarea id="description_artiste" name="description_artiste" rows="6" cols="35"
                    maxlength="500" required><?= htmlspecialchars($descriptionArtiste) ?></textarea>
            </p>

            <p>
                <label for="liens_reseaux"><?= $t['artist_links_label'] ?></label><br>
                <textarea id="liens_reseaux" name="liens_reseaux" rows="3" cols="35"
                    maxlength="500" required><?= htmlspecialchars($liensReseaux) ?></textarea>
            </p>

            <p>
                <button type="submit"><?= $t['profile_artist_request_button'] ?></button>
            </p>
        </form>
    </main>
</body>

</html>
