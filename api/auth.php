<?php
// ============================================================
// api/auth.php — Authentification (register / login / logout / me)
// ============================================================
// Routes :
//   POST /api/auth.php?action=register  → inscription
//   POST /api/auth.php?action=login     → connexion
//   POST /api/auth.php?action=logout    → déconnexion
//   GET  /api/auth.php?action=me        → utilisateur connecté
// ============================================================

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/response.php';
require_once __DIR__ . '/../includes/validator.php';
require_once __DIR__ . '/../includes/auth_middleware.php';

header('Content-Type: application/json; charset=utf-8');

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

// ── REGISTER ─────────────────────────────────────────────────
if ($action === 'register' && $method === 'POST') {

    $body = get_json_body();

    // Validation des champs obligatoires
    $error = validate_required($body, ['nom', 'email', 'mot_de_passe']);
    if ($error) {
        send_error($error, 422);
    }

    $nom      = trim($body['nom']);
    $email    = trim(strtolower($body['email']));
    $password = $body['mot_de_passe'];

    if (!validate_email($email)) {
        send_error('Adresse e-mail invalide.', 422);
    }
    if (!validate_password($password)) {
        send_error('Le mot de passe doit contenir au moins 8 caractères.', 422);
    }

    $db = get_db();

    // Vérification unicité de l'e-mail
    $stmt = $db->prepare('SELECT id FROM utilisateurs WHERE email = ?');
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        send_error('Cette adresse e-mail est déjà utilisée.', 409);
    }

    // Hachage du mot de passe avec bcrypt
    $hash = password_hash($password, PASSWORD_BCRYPT);

    $stmt = $db->prepare('INSERT INTO utilisateurs (nom, email, mot_de_passe) VALUES (?, ?, ?)');
    $stmt->execute([$nom, $email, $hash]);
    $newId = (int) $db->lastInsertId();

    // Connexion automatique après inscription
    login_user($newId, $nom);

    send_success('Compte créé avec succès.', ['user' => ['id' => $newId, 'nom' => $nom, 'email' => $email]], 201);
}

// ── LOGIN ─────────────────────────────────────────────────────
elseif ($action === 'login' && $method === 'POST') {

    $body = get_json_body();

    $error = validate_required($body, ['email', 'mot_de_passe']);
    if ($error) {
        send_error($error, 422);
    }

    $email    = trim(strtolower($body['email']));
    $password = $body['mot_de_passe'];

    $db   = get_db();
    $stmt = $db->prepare('SELECT id, nom, mot_de_passe FROM utilisateurs WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    // Message générique pour ne pas révéler l'existence du compte
    if (!$user || !password_verify($password, $user['mot_de_passe'])) {
        send_error('E-mail ou mot de passe incorrect.', 401);
    }

    login_user((int) $user['id'], $user['nom']);

    send_success('Connexion réussie.', [
        'user' => ['id' => (int) $user['id'], 'nom' => $user['nom'], 'email' => $email]
    ]);
}

// ── LOGOUT ───────────────────────────────────────────────────
elseif ($action === 'logout' && $method === 'POST') {

    logout_user();
    send_success('Déconnexion réussie.');
}

// ── ME (utilisateur courant) ──────────────────────────────────
elseif ($action === 'me' && $method === 'GET') {

    $user = current_user();
    if (!$user) {
        send_error('Non authentifié.', 401);
    }
    send_success('Utilisateur connecté.', ['user' => $user]);
}

// ── ROUTE INCONNUE ────────────────────────────────────────────
else {
    send_error('Action inconnue ou méthode non autorisée.', 404);
}
