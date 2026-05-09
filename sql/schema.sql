-- ============================================================
-- Système de Réservation Hôtelière — Schéma de base de données
-- Compatible MySQL / MariaDB
-- ============================================================

CREATE DATABASE IF NOT EXISTS hotel_reservation
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE hotel_reservation;

-- ------------------------------------------------------------
-- Table : utilisateurs
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS utilisateurs (
    id            INT          NOT NULL AUTO_INCREMENT,
    nom           VARCHAR(100) NOT NULL,
    email         VARCHAR(150) NOT NULL,
    mot_de_passe  VARCHAR(255) NOT NULL,          -- haché avec bcrypt (password_hash)
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    UNIQUE KEY uq_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table : chambres
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS chambres (
    id        INT            NOT NULL AUTO_INCREMENT,
    numero    VARCHAR(10)    NOT NULL,
    type      VARCHAR(50)    NOT NULL DEFAULT 'standard',  -- ex: standard, suite, double
    prix      DECIMAL(10,2)  NOT NULL,
    statut    ENUM('disponible','occupee') NOT NULL DEFAULT 'disponible',
    photo_url VARCHAR(255)   DEFAULT NULL,
    description TEXT         DEFAULT NULL,
    created_at DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    UNIQUE KEY uq_numero (numero),
    INDEX idx_statut (statut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table : reservations
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS reservations (
    id              INT     NOT NULL AUTO_INCREMENT,
    id_utilisateur  INT     NOT NULL,
    id_chambre      INT     NOT NULL,
    date_arrivee    DATE    NOT NULL,
    date_depart     DATE    NOT NULL,
    statut          ENUM('en_cours','terminee','annulee') NOT NULL DEFAULT 'en_cours',
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    CONSTRAINT fk_reservation_utilisateur
        FOREIGN KEY (id_utilisateur) REFERENCES utilisateurs(id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_reservation_chambre
        FOREIGN KEY (id_chambre) REFERENCES chambres(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_dates CHECK (date_depart > date_arrivee),
    INDEX idx_utilisateur (id_utilisateur),
    INDEX idx_chambre     (id_chambre),
    INDEX idx_dates       (date_arrivee, date_depart)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Données de démonstration (chambres)
-- ------------------------------------------------------------
INSERT INTO chambres (numero, type, prix, statut, description) VALUES
  ('101', 'standard', 80.00,  'disponible', 'Chambre standard avec vue sur jardin'),
  ('102', 'standard', 80.00,  'disponible', 'Chambre standard avec vue sur parking'),
  ('201', 'double',   120.00, 'disponible', 'Chambre double avec grand lit'),
  ('202', 'double',   120.00, 'occupee',    'Chambre double avec balcon'),
  ('301', 'suite',    200.00, 'disponible', 'Suite junior avec salon séparé'),
  ('302', 'suite',    250.00, 'disponible', 'Suite prestige avec jacuzzi');
