<?php
require_once __DIR__ . '/i18n/language.php';
require_once __DIR__ . '/Interfaces/AuthManagerInterface.php';
require_once __DIR__ . '/Managers/AuthManager.php';

$pdo = new PDO(
    "mysql:host=mariadb;port=3306;dbname=my_database;charset=utf8mb4",
    "username",
    "password"
);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$auth = new AuthManager($pdo);
$auth->requireRole('admin');

$message = "";
$erreur = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $requestId = (int) ($_POST["request_id"] ?? 0);
    $action = $_POST["action"] ?? "";

    if ($requestId <= 0 || !in_array($action, ["accept", "refuse"], true)) {
        $erreur = "Action invalide.";
    } else {
        $stmt = $pdo->prepare(
            "SELECT user_id FROM artist_requests
             WHERE id = :id AND status = 'pending'"
        );
        $stmt->bindValue(":id", $requestId, PDO::PARAM_INT);
        $stmt->execute();
        $userId = $stmt->fetchColumn();

        if ($userId === false) {
            $erreur = "Demande introuvable.";
        } else {
            if ($action === "accept") {
                $stmt = $pdo->prepare("UPDATE users SET role = 'artist' WHERE id = :uid");
                $stmt->bindValue(":uid", $userId, PDO::PARAM_INT);
                $stmt->execute();
            }

            $stmt = $pdo->prepare("UPDATE artist_requests SET status = :status WHERE id = :id");
            $stmt->bindValue(":status", $action === "accept" ? "accepted" : "refused");
            $stmt->bindValue(":id", $requestId, PDO::PARAM_INT);
            $stmt->execute();

            $message = $action === "accept" ? "Demande acceptée." : "Demande refusée.";
        }
    }
}

$stmt = $pdo->query(
    "SELECT r.id, r.message, r.created_at, u.pseudo, u.email
     FROM artist_requests r
     JOIN users u ON u.id = r.user_id
     WHERE r.status = 'pending'
     ORDER BY r.created_at"
);
$demandes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="<?= $language ?>">

<head>
    <meta charset="UTF-8">
    <title>Administration - Proximusic</title>
</head>

<body>
    <header>
        <a href="index.php">Proximusic</a>
        <a href="profil.php"><?= $t['profile_title'] ?></a>
        <a href="deconnexion.php"><?= $t['logout_button'] ?></a>
    </header>

    <main>
        <h1>Demandes d'artiste</h1>

        <?php if ($erreur !== "") { ?>
            <p><?= htmlspecialchars($erreur) ?></p>
        <?php } ?>

        <?php if ($message !== "") { ?>
            <p><?= htmlspecialchars($message) ?></p>
        <?php } ?>

        <?php if (empty($demandes)) { ?>
            <p>Aucune demande en attente.</p>
        <?php } else { ?>
            <ul>
                <?php foreach ($demandes as $d) { ?>
                    <li>
                        <strong><?= htmlspecialchars($d["pseudo"]) ?></strong>
                        (<?= htmlspecialchars($d["email"]) ?>)
                        - <?= htmlspecialchars($d["created_at"]) ?>
                        <p><?= htmlspecialchars($d["message"] ?? "") ?></p>

                        <form method="POST" action="admin.php">
                            <input type="hidden" name="request_id" value="<?= (int) $d["id"] ?>">
                            <button type="submit" name="action" value="accept">Accepter</button>
                            <button type="submit" name="action" value="refuse">Refuser</button>
                        </form>
                    </li>
                <?php } ?>
            </ul>
        <?php } ?>
    </main>
</body>

</html>
