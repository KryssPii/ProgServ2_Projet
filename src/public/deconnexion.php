<?php
session_start();

// Vide puis détruit la session
$_SESSION = [];
session_destroy();

header("Location: connexion.php");
exit;
