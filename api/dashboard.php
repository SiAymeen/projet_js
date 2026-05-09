<?php
// ============================================================
// api/dashboard.php — Tableau de bord utilisateur
// ============================================================
// Routes (protégées — utilisateur connecté requis) :
//   GET /api/dashboard.php               → toutes les réservations
//   GET /api/dashboard.php?statut=en_cours   → en cours seulement
//   GET /api/dashboard.php?statut=terminee   → terminées seulement
//   GET /api/dashboard.php?statut=annulee    → annulées seulement
// ============================================================

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/response.php';
require_once __DIR__ . '/../includes/auth_middleware.php';

header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'];

if ($method !== 'GET') {
    send_error('Méthode non autorisée.', 405);
}

// Vérification de l'authentification
$user_id = require_auth();

$db = get_db();

// Filtre optionnel sur le statut de la réservation
$statuts_valides = ['en_cours', 'terminee', 'annulee'];
$filtre_statut   = $_GET['statut'] ?? null;

$sql = '
    SELECT
        r.id              AS reservation_id,
        r.date_arrivee,
        r.date_depart,
        r.statut          AS reservation_statut,
        r.created_at      AS reservee_le,
        c.id              AS chambre_id,
        c.numero          AS chambre_numero,
        c.type            AS chambre_type,
        c.prix            AS chambre_prix,
        c.photo_url       AS chambre_photo
    FROM reservations r
    JOIN chambres     c ON c.id = r.id_chambre
    WHERE r.id_utilisateur = ?
';

$params = [$user_id];

if ($filtre_statut !== null && in_array($filtre_statut, $statuts_valides, true)) {
    $sql    .= ' AND r.statut = ?';
    $params[] = $filtre_statut;
}

$sql .= ' ORDER BY r.created_at DESC';

$stmt = $db->prepare($sql);
$stmt->execute($params);
$reservations = $stmt->fetchAll();

// Mise à jour automatique du statut des réservations passées (en_cours → terminee)
$today = date('Y-m-d');
foreach ($reservations as &$res) {
    if ($res['reservation_statut'] === 'en_cours' && $res['date_depart'] < $today) {
        $db->prepare('UPDATE reservations SET statut = "terminee" WHERE id = ?')
           ->execute([$res['reservation_id']]);
        $res['reservation_statut'] = 'terminee';
    }
}
unset($res);

send_success('Historique récupéré.', [
    'total'        => count($reservations),
    'reservations' => $reservations,
]);
