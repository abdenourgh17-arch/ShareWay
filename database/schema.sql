-- =========================================
--  ShareWay - Schéma de la base de données
-- =========================================

CREATE DATABASE IF NOT EXISTS shareway
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE shareway;

-- -----------------------------------------
-- Table des utilisateurs
-- -----------------------------------------
CREATE TABLE IF NOT EXISTS utilisateurs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(50) NOT NULL,
    prenom VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,
    telephone VARCHAR(20),
    photo VARCHAR(255),
    bio TEXT,
    date_inscription DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -----------------------------------------
-- Table des trajets
-- -----------------------------------------
CREATE TABLE IF NOT EXISTS trajets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    conducteur_id INT NOT NULL,
    ville_depart VARCHAR(100) NOT NULL,
    adresse_depart VARCHAR(255),
    ville_arrivee VARCHAR(100) NOT NULL,
    adresse_arrivee VARCHAR(255),
    date_depart DATETIME NOT NULL,
    places_total TINYINT NOT NULL,
    places_disponibles TINYINT NOT NULL,
    prix DECIMAL(6,2) NOT NULL,
    description TEXT,
    statut ENUM('ouvert', 'complet', 'annule', 'termine') DEFAULT 'ouvert',
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (conducteur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    CHECK (places_total BETWEEN 1 AND 8),
    CHECK (places_disponibles BETWEEN 0 AND places_total),
    CHECK (prix >= 0),
    INDEX idx_recherche (ville_depart, ville_arrivee, date_depart)
) ENGINE=InnoDB;

-- -----------------------------------------
-- Table des réservations
-- -----------------------------------------
CREATE TABLE IF NOT EXISTS reservations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    trajet_id INT NOT NULL,
    passager_id INT NOT NULL,
    nb_places TINYINT NOT NULL DEFAULT 1,
    statut ENUM('en_attente', 'confirmee', 'refusee', 'annulee') DEFAULT 'en_attente',
    date_reservation DATETIME DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (trajet_id) REFERENCES trajets(id) ON DELETE CASCADE,
    FOREIGN KEY (passager_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    UNIQUE (trajet_id, passager_id),
    CHECK (nb_places >= 1)
) ENGINE=InnoDB;

-- -----------------------------------------
-- Table des avis
-- -----------------------------------------
CREATE TABLE IF NOT EXISTS avis (
    id INT AUTO_INCREMENT PRIMARY KEY,
    trajet_id INT NOT NULL,
    auteur_id INT NOT NULL,
    destinataire_id INT NOT NULL,
    note TINYINT NOT NULL,
    commentaire TEXT,
    date_avis DATETIME DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (trajet_id) REFERENCES trajets(id) ON DELETE CASCADE,
    FOREIGN KEY (auteur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    FOREIGN KEY (destinataire_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    UNIQUE (trajet_id, auteur_id, destinataire_id),
    CHECK (note BETWEEN 1 AND 5)
) ENGINE=InnoDB;