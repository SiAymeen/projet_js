<?php
// ============================================================
// router.php — Point d'entrée unique (optionnel)
// ============================================================
// Si vous souhaitez tout passer par un seul fichier :
//   /router.php?route=auth&action=login
//   /router.php?route=rooms
//   /router.php?route=rooms&id=2
//   /router.php?route=reservations&action=create
//   /router.php?route=dashboard
//
// Autrement, chaque api/*.php peut être appelé directement.
// ============================================================

// En-têtes CORS pour permettre les appels fetch() depuis le front-end
// (à restreindre à votre domaine en production)
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Répondre aux pré-vols OPTIONS (CORS preflight)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$route = $_GET['route'] ?? '';

$routes = [
    'auth'         => __DIR__ . '/api/auth.php',
    'rooms'        => __DIR__ . '/api/rooms.php',
    'reservations' => __DIR__ . '/api/reservations.php',
    'dashboard'    => __DIR__ . '/api/dashboard.php',
];

if (isset($routes[$route])) {
    require $routes[$route];
} else {
    http_response_code(404);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => false,
        'message' => 'Route introuvable.',
        'routes_disponibles' => array_keys($routes),
    ]);
}
