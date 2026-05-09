<?php
// ============================================================
// includes/response.php — Helpers pour réponses JSON
// ============================================================

/**
 * Envoie une réponse JSON et termine le script.
 *
 * @param bool  $success  Indique si l'opération a réussi
 * @param string $message  Message lisible par l'humain
 * @param array  $data     Données optionnelles à retourner
 * @param int    $code     Code HTTP (200, 201, 400, 401, 403, 404, 409, 500…)
 */
function send_json(bool $success, string $message, array $data = [], int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');

    $body = ['success' => $success, 'message' => $message];

    if (!empty($data)) {
        $body = array_merge($body, $data);
    }

    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Raccourci : succès 200 */
function send_success(string $message, array $data = [], int $code = 200): void
{
    send_json(true, $message, $data, $code);
}

/** Raccourci : erreur */
function send_error(string $message, int $code = 400): void
{
    send_json(false, $message, [], $code);
}
