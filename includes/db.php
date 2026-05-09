<?php
// ============================================================
// includes/db.php — Connexion PDO (singleton)
// ============================================================

require_once __DIR__ . '/../config/database.php';

/**
 * Retourne une instance PDO unique (pattern Singleton).
 * Lance une exception si la connexion échoue.
 */
function get_db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            DB_HOST,
            DB_NAME,
            DB_CHARSET
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,   // lève des exceptions sur erreur
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,         // résultats en tableau associatif
            PDO::ATTR_EMULATE_PREPARES   => false,                     // requêtes préparées réelles (protection SQLi)
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Ne jamais exposer les détails de connexion en production
            http_response_code(500);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Erreur de connexion à la base de données.']);
            exit;
        }
    }

    return $pdo;
}
