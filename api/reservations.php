<?php
// ============================================================
// api/reservations.php — Gestion des réservations
// ============================================================
// Routes (toutes protégées — utilisateur connecté requis) :
//   POST /api/reservations.php?action=create   → créer une réservation
//   GET  /api/reservations.php?action=check    → vérifier la disponibilité
//         &id_chambre=X&date_arrivee=YYYY-MM-DD&date_depart=YYYY-MM-DD
//   POST /api/reservations.php?action=cancel&id=X → annuler une réservation
// ============================================================

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/response.php';
require_once __DIR__ . '/../includes/validator.php';
require_once __DIR__ . '/../includes/auth_middleware.php';

header('Content-Type: application/json; charset=utf-8');

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

// ── CHECK DISPONIBILITÉ ──────────────────────────────────────
if ($action === 'check' && $method === 'GET') {

    // Pas besoin d'être connecté pour vérifier la dispo
    $id_chambre   = isset($_GET['id_chambre'])   ? (int) $_GET['id_chambre']   : 0;
    $date_arrivee = $_GET['date_arrivee']  ?? '';
    $date_depart  = $_GET['date_depart']   ?? '';

    if (!$id_chambre || !validate_date($date_arrivee) || !validate_date($date_depart)) {
        send_error('Paramètres invalides (id_chambre, date_arrivee, date_depart requis au format YYYY-MM-DD).', 422);
    }
    if ($date_depart <= $date_arrivee) {
        send_error('La date de départ doit être postérieure à la date d\'arrivée.', 422);
    }

    $disponible = is_available(get_db(), $id_chambre, $date_arrivee, $date_depart);

    send_success('Vérification effectuée.', ['disponible' => $disponible]);
}

// ── CRÉER UNE RÉSERVATION ────────────────────────────────────
elseif ($action === 'create' && $method === 'POST') {

    $user_id = require_auth();   // 401 si non connecté
    $body    = get_json_body();

    $error = validate_required($body, ['id_chambre', 'date_arrivee', 'date_depart']);
    if ($error) {
        send_error($error, 422);
    }

    $id_chambre   = (int)    $body['id_chambre'];
    $date_arrivee = trim($body['date_arrivee']);
    $date_depart  = trim($body['date_depart']);

    if (!validate_date($date_arrivee) || !validate_date($date_depart)) {
        send_error('Dates invalides. Format attendu : YYYY-MM-DD.', 422);
    }
    if ($date_depart <= $date_arrivee) {
        send_error('La date de départ doit être postérieure à la date d\'arrivée.', 422);
    }
    if (strtotime($date_arrivee) < strtotime('today')) {
        send_error('La date d\'arrivée ne peut pas être dans le passé.', 422);
    }

    $db = get_db();

    // Vérification que la chambre existe
    $stmt = $db->prepare('SELECT id, statut FROM chambres WHERE id = ?');
    $stmt->execute([$id_chambre]);
    $chambre = $stmt->fetch();
    if (!$chambre) {
        send_error('Chambre introuvable.', 404);
    }

    // Vérification de la disponibilité sur les dates demandées
    if (!is_available($db, $id_chambre, $date_arrivee, $date_depart)) {
        send_error('La chambre est déjà réservée sur cette période.', 409);
    }

    // Création de la réservation
    $stmt = $db->prepare(
        'INSERT INTO reservations (id_utilisateur, id_chambre, date_arrivee, date_depart)
         VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$user_id, $id_chambre, $date_arrivee, $date_depart]);
    $reservation_id = (int) $db->lastInsertId();

    // Mise à jour du statut de la chambre
    $db->prepare('UPDATE chambres SET statut = "occupee" WHERE id = ?')->execute([$id_chambre]);

    send_success('Réservation créée avec succès.', [
        'reservation' => [
            'id'           => $reservation_id,
            'id_chambre'   => $id_chambre,
            'date_arrivee' => $date_arrivee,
            'date_depart'  => $date_depart,
        ]
    ], 201);
}

// ── ANNULER UNE RÉSERVATION ──────────────────────────────────
elseif ($action === 'cancel' && $method === 'POST') {

    $user_id = require_auth();
    $res_id  = isset($_GET['id']) ? (int) $_GET['id'] : 0;

    if (!$res_id) {
        send_error('Identifiant de réservation manquant.', 422);
    }

    $db   = get_db();
    $stmt = $db->prepare(
        'SELECT id, id_chambre, statut FROM reservations WHERE id = ? AND id_utilisateur = ?'
    );
    $stmt->execute([$res_id, $user_id]);
    $reservation = $stmt->fetch();

    if (!$reservation) {
        send_error('Réservation introuvable ou accès non autorisé.', 404);
    }
    if ($reservation['statut'] === 'annulee') {
        send_error('Cette réservation est déjà annulée.', 409);
    }

    // Annulation
    $db->prepare('UPDATE reservations SET statut = "annulee" WHERE id = ?')
       ->execute([$res_id]);

    // Libération de la chambre si aucune autre réservation active ne la concerne
    $stmt = $db->prepare(
        'SELECT COUNT(*) FROM reservations
         WHERE id_chambre = ? AND statut = "en_cours" AND id != ?'
    );
    $stmt->execute([$reservation['id_chambre'], $res_id]);
    if ((int) $stmt->fetchColumn() === 0) {
        $db->prepare('UPDATE chambres SET statut = "disponible" WHERE id = ?')
           ->execute([$reservation['id_chambre']]);
    }

    send_success('Réservation annulée.');
}

// ── ROUTE INCONNUE ────────────────────────────────────────────
else {
    send_error('Action inconnue ou méthode non autorisée.', 404);
}

// ── FONCTION UTILITAIRE ───────────────────────────────────────

/**
 * Vérifie si une chambre est disponible sur une période donnée.
 * Utilise un chevauchement de dates : deux périodes se chevauchent si
 *   arrivee_A < depart_B  ET  depart_A > arrivee_B
 */
function is_available(PDO $db, int $id_chambre, string $arrivee, string $depart): bool
{
    $stmt = $db->prepare(
        'SELECT COUNT(*) FROM reservations
         WHERE id_chambre  = ?
           AND statut      = "en_cours"
           AND date_arrivee < ?
           AND date_depart  > ?'
    );
    $stmt->execute([$id_chambre, $depart, $arrivee]);
    return (int) $stmt->fetchColumn() === 0;
}
