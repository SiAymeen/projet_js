<?php
// ============================================================
// includes/validator.php — Validation des données d'entrée
// ============================================================

/**
 * Lit et décode le corps JSON de la requête.
 * Retourne un tableau associatif ou [] si le corps est vide / invalide.
 */
function get_json_body(): array
{
    $raw = file_get_contents('php://input');
    if (empty($raw)) {
        return [];
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

/**
 * Vérifie que toutes les clés requises sont présentes et non vides dans $data.
 *
 * @param array    $data     Tableau de données à valider
 * @param string[] $required Liste des clés obligatoires
 * @return string|null       Message d'erreur ou null si tout est valide
 */
function validate_required(array $data, array $required): ?string
{
    foreach ($required as $field) {
        if (!isset($data[$field]) || trim((string) $data[$field]) === '') {
            return "Le champ « $field » est obligatoire.";
        }
    }
    return null;
}

/**
 * Valide un format e-mail.
 */
function validate_email(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Valide un mot de passe : au moins 8 caractères.
 */
function validate_password(string $password): bool
{
    return strlen($password) >= 8;
}

/**
 * Valide une date au format YYYY-MM-DD.
 */
function validate_date(string $date): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}
