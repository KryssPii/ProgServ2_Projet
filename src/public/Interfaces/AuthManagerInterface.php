<?php

interface AuthManagerInterface {
    /** Démarre la session si elle n'est pas déjà active. */
    public function start(): void;

    /** Vérifie les identifiants et ouvre la session. Retourne false si invalides. */
    public function login(string $email, string $password): bool;

    /** Détruit la session. */
    public function logout(): void;

    public function isLoggedIn(): bool;

    public function getUserId(): ?int;

    /** Retourne 'guest', 'artist' ou 'admin' (ou null si non connecté). */
    public function getRole(): ?string;

    public function hasRole(string ...$roles): bool;

    /** Redirige vers connexion.php si non connecté, ou renvoie 403 si le rôle ne convient pas. */
    public function requireRole(string ...$roles): void;
}
