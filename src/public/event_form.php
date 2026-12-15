<?php
// Fonctions partagées par creer_evenement.php, modifier_evenement.php
// et supprimer_evenement.php.

// Format attendu par le champ <input type="datetime-local">
const EVENT_FORM_DATE_FORMAT = 'Y-m-d\TH:i';

// Valeurs du formulaire pour un événement existant (modification)
function eventToFormValues(Event $event): array {
    return [
        'titre' => $event->getTitre(),
        'description' => $event->getDescription(),
        'date' => date(EVENT_FORM_DATE_FORMAT, strtotime($event->getDateEvenement())),
        'lieu' => $event->getLieu(),
        'ville' => $event->getVille(),
        'adresse' => $event->getAdresse() ?? '',
        'image' => $event->getImage() ?? '',
        'lien' => $event->getLienReservation() ?? '',
    ];
}

// Valeurs du formulaire vides (création)
function emptyEventFormValues(): array {
    return [
        'titre' => '',
        'description' => '',
        'date' => '',
        'lieu' => '',
        'ville' => '',
        'adresse' => '',
        'image' => '',
        'lien' => '',
    ];
}

// Récupère les champs envoyés en POST, nettoyés
function readEventForm(array $post): array {
    $valeurs = [];
    foreach (array_keys(emptyEventFormValues()) as $champ) {
        $valeurs[$champ] = trim((string) ($post[$champ] ?? ''));
    }
    return $valeurs;
}

// Une URL facultative est valide si elle est vide ou si c'est une URL http(s).
// On refuse les autres schémas (ex. javascript:) pour éviter les attaques XSS.
function isValidOptionalUrl(string $url): bool {
    if ($url === '') {
        return true;
    }

    $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

    return strlen($url) <= 255
        && filter_var($url, FILTER_VALIDATE_URL) !== false
        && in_array($scheme, ['http', 'https'], true);
}

// Valide les valeurs du formulaire selon le cahier des charges (3.3).
// Retourne un message d'erreur, ou "" si tout est valide.
function validateEventForm(array $valeurs, array $t): string {
    $titreLength = mb_strlen($valeurs['titre']);
    $date = DateTime::createFromFormat('!' . EVENT_FORM_DATE_FORMAT, $valeurs['date']);

    if ($titreLength < 3 || $titreLength > 150) {
        return $t['error_event_title_invalid'];
    }
    if ($valeurs['description'] === '' || mb_strlen($valeurs['description']) > 500) {
        return $t['error_event_description_invalid'];
    }
    // On reformate la date pour refuser les dates impossibles (ex. 31 février)
    if ($date === false || $date->format(EVENT_FORM_DATE_FORMAT) !== $valeurs['date']) {
        return $t['error_event_date_invalid'];
    }
    if ($valeurs['lieu'] === '' || mb_strlen($valeurs['lieu']) > 150) {
        return $t['error_event_place_invalid'];
    }
    if ($valeurs['ville'] === '' || mb_strlen($valeurs['ville']) > 100) {
        return $t['error_event_city_invalid'];
    }
    if (mb_strlen($valeurs['adresse']) > 255) {
        return $t['error_event_address_invalid'];
    }
    if (!isValidOptionalUrl($valeurs['image'])) {
        return $t['error_event_image_invalid'];
    }
    if (!isValidOptionalUrl($valeurs['lien'])) {
        return $t['error_event_link_invalid'];
    }

    return '';
}

// Construit l'objet Event à partir de valeurs déjà validées
function formValuesToEvent(array $valeurs, int $idArtiste, ?int $id = null): Event {
    $date = DateTime::createFromFormat('!' . EVENT_FORM_DATE_FORMAT, $valeurs['date']);

    return new Event(
        $id,
        $idArtiste,
        $valeurs['titre'],
        $valeurs['description'],
        $date->format('Y-m-d H:i:s'),
        $valeurs['ville'],
        $valeurs['lieu'],
        $valeurs['adresse'] !== '' ? $valeurs['adresse'] : null,
        $valeurs['image'] !== '' ? $valeurs['image'] : null,
        $valeurs['lien'] !== '' ? $valeurs['lien'] : null
    );
}

// Seul l'artiste qui a créé l'événement, ou un administrateur, peut le gérer
function canManageEvent(Event $event, AuthManager $auth): bool {
    return $auth->hasRole('admin') || $event->getIdArtiste() === $auth->getUserId();
}

// Page de retour après une action : "Mes événements" pour un artiste,
// sinon la page de l'événement (ou l'accueil s'il a été supprimé)
function redirectAfterEventAction(AuthManager $auth, string $message, ?int $eventId = null): void {
    if ($auth->hasRole('artist')) {
        header('Location: mes_evenements.php?message=' . $message);
    } elseif ($eventId !== null) {
        header('Location: evenement.php?id=' . $eventId);
    } else {
        header('Location: index.php');
    }
    exit;
}

// Affiche le formulaire de création / modification
function displayEventForm(array $valeurs, string $action, string $bouton, array $t): void {
    $v = array_map('htmlspecialchars', $valeurs);
    ?>
    <form action="<?= htmlspecialchars($action) ?>" method="POST">
        <p>
            <label for="titre"><?= $t['event_title_label'] ?></label><br>
            <input type="text" id="titre" name="titre" minlength="3" maxlength="150"
                value="<?= $v['titre'] ?>" required>
        </p>

        <p>
            <label for="description"><?= $t['event_description_label'] ?></label><br>
            <textarea id="description" name="description" rows="6" cols="40" maxlength="500"
                required><?= $v['description'] ?></textarea>
        </p>

        <p>
            <label for="date"><?= $t['event_datetime_label'] ?></label><br>
            <input type="datetime-local" id="date" name="date" value="<?= $v['date'] ?>" required>
        </p>

        <p>
            <label for="lieu"><?= $t['event_place_label'] ?></label><br>
            <input type="text" id="lieu" name="lieu" maxlength="150" value="<?= $v['lieu'] ?>" required>
        </p>

        <p>
            <label for="ville"><?= $t['event_city_label'] ?></label><br>
            <input type="text" id="ville" name="ville" maxlength="100" value="<?= $v['ville'] ?>" required>
        </p>

        <p>
            <label for="adresse"><?= $t['event_address_label'] ?> <?= $t['optional'] ?></label><br>
            <input type="text" id="adresse" name="adresse" maxlength="255" value="<?= $v['adresse'] ?>">
        </p>

        <p>
            <label for="image"><?= $t['event_image_label'] ?> <?= $t['optional'] ?></label><br>
            <input type="url" id="image" name="image" maxlength="255" value="<?= $v['image'] ?>"
                placeholder="https://...">
        </p>

        <p>
            <label for="lien"><?= $t['event_ticket_label'] ?> <?= $t['optional'] ?></label><br>
            <input type="url" id="lien" name="lien" maxlength="255" value="<?= $v['lien'] ?>"
                placeholder="https://...">
        </p>

        <p>
            <button type="submit"><?= $bouton ?></button>
        </p>
    </form>
    <?php
}
