<?php
require_once __DIR__ . '/i18n/language.php';

require_once __DIR__ . '/Classes/Event.php';
require_once __DIR__ . '/Interfaces/EventManagerInterface.php';
require_once __DIR__ . '/Managers/EventManager.php';
require_once __DIR__ . '/Managers/AuthManager.php';
require_once __DIR__ . '/event_form.php';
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

// Seuls les artistes peuvent créer un événement
$auth = new AuthManager($pdo);
$auth->requireRole('artist');

$eventManager = new EventManager($pdo);
$valeurs = emptyEventFormValues();
$erreur = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $valeurs = readEventForm($_POST);
    $erreur = validateEventForm($valeurs, $t);

    if ($erreur === "") {
        // Lit la configuration du serveur mail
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

        // Enregistre l'événement
        $eventId = $eventManager->add(formValuesToEvent($valeurs, $auth->getUserId()));

        // Récupère le pseudo de l'artiste
        $stmt = $pdo->prepare("SELECT pseudo FROM users WHERE id = :id");
        $stmt->bindValue(":id", $auth->getUserId(), PDO::PARAM_INT);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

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
            $date = date('d.m.Y', strtotime($valeurs['date']));
            $body = "Un nouveau concert a été créé.

            Titre : {$valeurs['titre']}
            Artiste : {$user['pseudo']}
            Date : {$date}
            Lieu : {$valeurs['lieu']}, {$valeurs['ville']}
            Lien : http://localhost:8080/src/public/evenement.php?id={$eventId}";

            // Contenu du mail
            $mail->isHTML(true);
            $mail->Subject = "Nouveau concert créé : {$valeurs['titre']}";
            $mail->Body    = nl2br(htmlspecialchars($body));
            $mail->AltBody = $body;

            $mail->send();

            redirectAfterEventAction($auth, 'created');
        } catch (Exception $e) {
            // L'événement est déjà créé : on vide le formulaire pour ne pas le créer deux fois
            $valeurs = emptyEventFormValues();
            $erreur = "Événement créé, mais erreur lors de l'envoi de l'e-mail : {$mail->ErrorInfo}";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?= $language ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $t['event_create_title'] ?> - Proximusic</title>
</head>

<body>
    <header>
        <a href="index.php">Proximusic</a>
        <a href="mes_evenements.php"><?= $t['my_events_link'] ?></a>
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
        <h1><?= $t['event_create_title'] ?></h1>

        <?php if ($erreur !== "") { ?>
            <p><?= htmlspecialchars($erreur) ?></p>
        <?php } ?>

        <?php displayEventForm($valeurs, 'creer_evenement.php', $t['event_create_button'], $t); ?>
    </main>
</body>

</html>
