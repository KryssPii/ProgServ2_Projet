<?php

require_once __DIR__ . '/../Interfaces/AuthManagerInterface.php';

class AuthManager implements AuthManagerInterface {
    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function start(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public function login(string $email, string $password): bool {
        $this->start();

        $stmt = $this->pdo->prepare(
            "SELECT id, password, role FROM users WHERE email = :email"
        );
        $stmt->bindValue(":email", $email);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !password_verify($password, $user["password"])) {
            return false;
        }

        $_SESSION["user_id"] = (int) $user["id"];
        $_SESSION["role"] = $user["role"];

        return true;
    }

    public function logout(): void {
        $this->start();
        $_SESSION = [];
        session_destroy();
    }

    public function isLoggedIn(): bool {
        $this->start();
        return isset($_SESSION["user_id"], $_SESSION["role"]);
    }

    public function getUserId(): ?int {
        $this->start();
        return $_SESSION["user_id"] ?? null;
    }

    public function getRole(): ?string {
        $this->start();
        return $_SESSION["role"] ?? null;
    }

    public function hasRole(string ...$roles): bool {
        return in_array($this->getRole(), $roles, true);
    }

    public function requireRole(string ...$roles): void {
        if (!$this->isLoggedIn()) {
            header("Location: connexion.php");
            exit;
        }

        if (!$this->hasRole(...$roles)) {
            header("Location: 403.php");
            exit;
        }
    }
}
