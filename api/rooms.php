<?php
// ============================================================
// api/rooms.php — Catalogue des chambres
// ============================================================
// Routes :
//   GET /api/rooms.php              → liste toutes les chambres
//   GET /api/rooms.php?id=X         → détail d'une chambre
//   GET /api/rooms.php?statut=disponible  → filtrer par statut
// ============================================================

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/response.php';

header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'];

if ($method !== 'GET') {
    send_error('Méthode non autorisée.', 405);
}

$db = get_db();

// ── DÉTAIL D'UNE CHAMBRE ──────────────────────────────────────
if (isset($_GET['id'])) {

    $id   = (int) $_GET['id'];
    $stmt = $db->prepare('SELECT * FROM chambres WHERE id = ?');
    $stmt->execute([$id]);
    $chambre = $stmt->fetch();

    if (!$chambre) {
        send_error('Chambre introuvable.', 404);
    }

    send_success('Chambre récupérée.', ['chambre' => $chambre]);
}

// ── LISTE DES CHAMBRES (avec filtre optionnel) ────────────────
else {

    $sql    = 'SELECT * FROM chambres';
    $params = [];

    // Filtre optionnel sur le statut
    if (isset($_GET['statut']) && in_array($_GET['statut'], ['disponible', 'occupee'], true)) {
        $sql    .= ' WHERE statut = ?';
        $params[] = $_GET['statut'];
    }

    $sql .= ' ORDER BY numero ASC';

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $chambres = $stmt->fetchAll();

    send_success('Liste des chambres récupérée.', [
        'total'    => count($chambres),
        'chambres' => $chambres,
    ]);
}
