<?php
// translations.php
// All the static texts of the website, by language.
// Data coming from the database (event titles, usernames, bio, etc.)
// is NOT translated here.
$translations = [
    'fr' => [
        // Common
        'language_label' => 'Langue :',
        'login_button' => 'Se connecter',
        'logout_button' => 'Se déconnecter',
        'email_label' => 'Adresse e-mail :',
        'password_label' => 'Mot de passe :',
        'pseudo_label' => 'Pseudo :',
        'no_result' => 'Aucun résultat',

        // Home page (index.php)
        'home_discoveries_title' => 'Nos découvertes de la semaine',
        'home_events_title' => 'Événements à venir',

        // Login page (connexion.php)
        'login_title' => 'Connexion',
        'login_no_account' => "Pas de compte ? S'inscrire",

        // Sign up page (inscription.php)
        'register_title' => 'Inscription',
        'register_button' => "S'inscrire",
        'register_has_account' => 'Déjà un compte ? Se connecter',
        'register_success' => 'Compte créé. Tu peux te connecter.',

        // Profile page (profil.php)
        'profile_title' => 'Votre profil',
        'profile_password_help' => 'Laisse ce champ vide pour conserver ton mot de passe.',
        'profile_save_button' => 'Sauvegarder',
        'profile_bio_label' => 'Votre bio :',
        'profile_bio_placeholder' => 'Votre bio...',
        'profile_favorite_bands_title' => 'Vos groupes préférés',
        'profile_no_favorite_band' => 'Aucun groupe préféré pour le moment.',
        'profile_updated' => 'Profil mis à jour.',
        'profile_link' => 'Mon profil',

        // Error messages
        'error_login_invalid' => 'Adresse e-mail ou mot de passe incorrect.',
        'error_pseudo_invalid' => 'Le pseudo est obligatoire (25 caractères maximum).',
        'error_email_invalid' => "L'adresse e-mail n'est pas valide.",
        'error_password_too_short' => 'Le mot de passe doit contenir au moins 8 caractères.',
        'error_bio_too_long' => 'La bio ne doit pas dépasser 500 caractères.',
        'error_already_used' => 'Ce pseudo ou cette adresse e-mail est déjà utilisé.',
        'error_invalid_request' => 'Requête invalide.',
    ],
    'en' => [
        // Common
        'language_label' => 'Language:',
        'login_button' => 'Log in',
        'logout_button' => 'Log out',
        'email_label' => 'Email address:',
        'password_label' => 'Password:',
        'pseudo_label' => 'Username:',
        'no_result' => 'No results',

        // Home page (index.php)
        'home_discoveries_title' => 'Our discoveries of the week',
        'home_events_title' => 'Upcoming events',

        // Login page (connexion.php)
        'login_title' => 'Log in',
        'login_no_account' => 'No account? Sign up',

        // Sign up page (inscription.php)
        'register_title' => 'Sign up',
        'register_button' => 'Sign up',
        'register_has_account' => 'Already have an account? Log in',
        'register_success' => 'Account created. You can now log in.',

        // Profile page (profil.php)
        'profile_title' => 'Your profile',
        'profile_password_help' => 'Leave this field empty to keep your current password.',
        'profile_save_button' => 'Save',
        'profile_bio_label' => 'Your bio:',
        'profile_bio_placeholder' => 'Your bio...',
        'profile_favorite_bands_title' => 'Your favorite bands',
        'profile_no_favorite_band' => 'No favorite band yet.',
        'profile_updated' => 'Profile updated.',
        'profile_link' => 'My profil',

        // Error messages
        'error_login_invalid' => 'Incorrect email address or password.',
        'error_pseudo_invalid' => 'Username is required (25 characters maximum).',
        'error_email_invalid' => 'The email address is not valid.',
        'error_password_too_short' => 'The password must contain at least 8 characters.',
        'error_bio_too_long' => 'The bio must not exceed 500 characters.',
        'error_already_used' => 'This username or email address is already in use.',
        'error_invalid_request' => 'Invalid request.',
    ],
    'de' => [
        // Common
        'language_label' => 'Sprache:',
        'login_button' => 'Anmelden',
        'logout_button' => 'Abmelden',
        'email_label' => 'E-Mail-Adresse:',
        'password_label' => 'Passwort:',
        'pseudo_label' => 'Benutzername:',
        'no_result' => 'Keine Ergebnisse',

        // Home page (index.php)
        'home_discoveries_title' => 'Unsere Entdeckungen der Woche',
        'home_events_title' => 'Kommende Veranstaltungen',

        // Login page (connexion.php)
        'login_title' => 'Anmeldung',
        'login_no_account' => 'Noch kein Konto? Registrieren',

        // Sign up page (inscription.php)
        'register_title' => 'Registrierung',
        'register_button' => 'Registrieren',
        'register_has_account' => 'Bereits ein Konto? Anmelden',
        'register_success' => 'Konto erstellt. Du kannst dich jetzt anmelden.',

        // Profile page (profil.php)
        'profile_title' => 'Dein Profil',
        'profile_password_help' => 'Lass dieses Feld leer, um dein Passwort zu behalten.',
        'profile_save_button' => 'Speichern',
        'profile_bio_label' => 'Deine Bio:',
        'profile_bio_placeholder' => 'Deine Bio...',
        'profile_favorite_bands_title' => 'Deine Lieblingsbands',
        'profile_no_favorite_band' => 'Noch keine Lieblingsband.',
        'profile_updated' => 'Profil aktualisiert.',
        'profile_link' => 'Mein Profil',

        // Error messages
        'error_login_invalid' => 'E-Mail-Adresse oder Passwort falsch.',
        'error_pseudo_invalid' => 'Der Benutzername ist erforderlich (maximal 25 Zeichen).',
        'error_email_invalid' => 'Die E-Mail-Adresse ist ungültig.',
        'error_password_too_short' => 'Das Passwort muss mindestens 8 Zeichen enthalten.',
        'error_bio_too_long' => 'Die Bio darf höchstens 500 Zeichen lang sein.',
        'error_already_used' => 'Dieser Benutzername oder diese E-Mail-Adresse wird bereits verwendet.',
        'error_invalid_request' => 'Ungültige Anfrage.',
    ],
];
