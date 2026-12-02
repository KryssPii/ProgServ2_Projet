<?php
// language.php
// À inclure tout en haut de chaque page, AVANT tout affichage HTML
// (setcookie() envoie un en-tête HTTP).
require_once __DIR__ . '/translations.php';

// Langue par défaut
const DEFAULT_LANGUAGE = 'fr';

// Durée de vie du cookie de langue : 30 jours
const LANGUAGE_COOKIE_DURATION = 30 * 24 * 60 * 60;

// Définit la langue par défaut
$language = DEFAULT_LANGUAGE;

if (isset($_GET['lang']) && array_key_exists($_GET['lang'], $translations)) {
    // L'utilisateur vient de choisir une langue (ex. : ?lang=en) :
    // on la mémorise dans un cookie pour les prochaines requêtes.
    $language = $_GET['lang'];
    setcookie('language', $language, time() + LANGUAGE_COOKIE_DURATION);
} elseif (isset($_COOKIE['language']) && array_key_exists($_COOKIE['language'], $translations)) {
    // Sinon, si le cookie est défini et valide, on utilise la langue du cookie
    $language = $_COOKIE['language'];
}

// Raccourci vers les textes de la langue choisie.
// Exemple d'utilisation : echo $t['login_title'];
$t = $translations[$language];
