<?php
// ============================================================
// includes/auth_middleware.php — Protection des routes privées
// ============================================================

/**
 * Démarre la session PHP si elle n'est pas encore active.
 */
function start_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        // Paramètres de sécurité de la session
        session_set_cookie_params([
            'lifetime' => 0,           // expire à la fermeture du navigateur
            'path'     => '/',
            'secure'   => false,       // mettre true en production (HTTPS)
            'httponly' => true,        // inaccessible via JavaScript (protection XSS)
            'samesite' => 'Strict',
        ]);
        session_start();
    }
}

/**
 * Vérifie que l'utilisateur est connecté.
 * Si ce n'est pas le cas, retourne une réponse 401 et stoppe le script.
 *
 * @return int  L'ID de l'utilisateur connecté
 */
function require_auth(): int
{
    start_session();

    if (empty($_SESSION['user_id'])) {
        require_once __DIR__ . '/response.php';
        send_error('Non authentifié. Veuillez vous connecter.', 401);
    }

    return (int) $_SESSION['user_id'];
}

/**
 * Connecte un utilisateur en enregistrant son ID en session.
 *
 * @param int    $userId
 * @param string $userName
 */
function login_user(int $userId, string $userName): void
{
    start_session();
    session_regenerate_id(true);   // protection contre le fixation de session
    $_SESSION['user_id']   = $userId;
    $_SESSION['user_name'] = $userName;
}

/**
 * Déconnecte l'utilisateur courant.
 */
function logout_user(): void
{
    start_session();
    $_SESSION = [];
    session_destroy();
}

/**
 * Retourne l'utilisateur courant depuis la session, ou null.
 */
function current_user(): ?array
{
    start_session();
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    return [
        'id'  => (int) $_SESSION['user_id'],
        'nom' => $_SESSION['user_name'] ?? '',
    ];
}
