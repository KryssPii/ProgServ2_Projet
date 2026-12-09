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

$message = "";
$erreur = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $userId = (int) ($_POST["user_id"] ?? 0);
    $role = $_POST["role"] ?? "";

    if ($userId <= 0 || !in_array($role, ["guest", "artist"], true)) {
        $erreur = "Action invalide.";
    } elseif ($userId === $auth->getUserId()) {
        $erreur = "Tu ne peux pas modifier ton propre rôle.";
    } else {
        $stmt = $pdo->prepare("UPDATE users SET role = :role WHERE id = :id");
        $stmt->bindValue(":role", $role);
        $stmt->bindValue(":id", $userId, PDO::PARAM_INT);
        $stmt->execute();
        $message = "Rôle mis à jour.";
    }
}

$stmt = $pdo->query("SELECT id, pseudo, email, role FROM users ORDER BY id");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="<?= $language ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administration - Proximusic</title>
</head>

<body>
    <header>
        <a href="index.php">Proximusic</a>
        <a href="profil.php"><?= $t['profile_link'] ?></a>
        <a href="deconnexion.php"><?= $t['logout_button'] ?></a>
    </header>

    <main>
        <h1>Gestion des utilisateurs</h1>

        <?php if ($erreur !== "") { ?>
            <p><?= htmlspecialchars($erreur) ?></p>
        <?php } ?>

        <?php if ($message !== "") { ?>
            <p><?= htmlspecialchars($message) ?></p>
        <?php } ?>

        <table>
            <tr>
                <th>ID</th>
                <th>Pseudo</th>
                <th>E-mail</th>
                <th>Rôle</th>
                <th></th>
            </tr>
            <?php foreach ($users as $u) { ?>
                <tr>
                    <td><?= (int) $u["id"] ?></td>
                    <td><?= htmlspecialchars($u["pseudo"]) ?></td>
                    <td><?= htmlspecialchars($u["email"]) ?></td>
                    <td><?= htmlspecialchars($u["role"]) ?></td>
                    <td>
                        <?php if ($u["role"] !== "admin") { ?>
                            <form method="POST" action="admin.php">
                                <input type="hidden" name="user_id" value="<?= (int) $u["id"] ?>">
                                <select name="role">
                                    <option value="guest" <?= $u["role"] === "guest" ? "selected" : "" ?>>guest</option>
                                    <option value="artist" <?= $u["role"] === "artist" ? "selected" : "" ?>>artist</option>
                                </select>
                                <button type="submit">Modifier</button>
                            </form>
                        <?php } ?>
                    </td>
                </tr>
            <?php } ?>
        </table>
    </main>
</body>

</html>
