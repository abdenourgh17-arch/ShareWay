-- =========================================
--  ShareWay - Schéma de la base de données
-- =========================================

-- Crée la base si elle n'existe pas, avec l'encodage utf8mb4 (accents et emojis)
CREATE DATABASE IF NOT EXISTS shareway
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

-- Toutes les requêtes suivantes s'appliquent à cette base
USE shareway;

-- -----------------------------------------
-- Table des utilisateurs
-- -----------------------------------------
CREATE TABLE IF NOT EXISTS utilisateurs (
    id INT AUTO_INCREMENT PRIMARY KEY,              -- identifiant unique, généré automatiquement
    nom VARCHAR(50) NOT NULL,                       -- nom de famille (obligatoire)
    prenom VARCHAR(50) NOT NULL,                    -- prénom (obligatoire)
    email VARCHAR(100) NOT NULL UNIQUE,             -- email, deux comptes ne peuvent pas avoir le même
    mot_de_passe VARCHAR(255) NOT NULL,             -- mot de passe haché (jamais en clair)
    telephone VARCHAR(20),                          -- téléphone (facultatif)
    photo VARCHAR(255),                             -- chemin de la photo de profil (facultatif)
    bio TEXT,                                       -- courte présentation (facultatif)
    date_inscription DATETIME DEFAULT CURRENT_TIMESTAMP -- date de création du compte
) ENGINE=InnoDB;

-- -----------------------------------------
-- Table des trajets
-- -----------------------------------------
CREATE TABLE IF NOT EXISTS trajets (
    id INT AUTO_INCREMENT PRIMARY KEY,              -- identifiant unique du trajet
    conducteur_id INT NOT NULL,                     -- utilisateur qui conduit
    ville_depart VARCHAR(100) NOT NULL,             -- ville de départ
    adresse_depart VARCHAR(255),                    -- adresse précise de départ (facultatif)
    ville_arrivee VARCHAR(100) NOT NULL,            -- ville d'arrivée
    adresse_arrivee VARCHAR(255),                   -- adresse précise d'arrivée (facultatif)
    date_depart DATETIME NOT NULL,                  -- date et heure du départ
    places_total TINYINT NOT NULL,                  -- nombre de places proposées
    places_disponibles TINYINT NOT NULL,            -- places encore libres
    prix DECIMAL(6,2) NOT NULL,                     -- prix par passager (2 décimales)
    description TEXT,                               -- informations libres (facultatif)
    statut ENUM('ouvert', 'complet', 'annule', 'termine') DEFAULT 'ouvert', -- état du trajet
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP, -- date de publication

    FOREIGN KEY (conducteur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE, -- supprimé si le conducteur est supprimé
    CHECK (places_total BETWEEN 1 AND 8),           -- entre 1 et 8 places
    CHECK (places_disponibles BETWEEN 0 AND places_total), -- jamais plus que le total
    CHECK (prix >= 0),                              -- prix positif ou gratuit
    INDEX idx_recherche (ville_depart, ville_arrivee, date_depart) -- accélère la recherche
) ENGINE=InnoDB;

-- -----------------------------------------
-- Table des réservations
-- -----------------------------------------
CREATE TABLE IF NOT EXISTS reservations (
    id INT AUTO_INCREMENT PRIMARY KEY,              -- identifiant unique de la réservation
    trajet_id INT NOT NULL,                         -- trajet réservé
    passager_id INT NOT NULL,                       -- utilisateur qui réserve
    nb_places TINYINT NOT NULL DEFAULT 1,           -- nombre de places réservées
    statut ENUM('en_attente', 'confirmee', 'refusee', 'annulee') DEFAULT 'en_attente', -- état de la réservation
    date_reservation DATETIME DEFAULT CURRENT_TIMESTAMP, -- date de la réservation

    FOREIGN KEY (trajet_id) REFERENCES trajets(id) ON DELETE CASCADE,          -- supprimée avec le trajet
    FOREIGN KEY (passager_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,   -- supprimée avec le passager
    UNIQUE (trajet_id, passager_id),                -- une seule réservation par passager et par trajet
    CHECK (nb_places >= 1)                          -- au moins une place
) ENGINE=InnoDB;

-- -----------------------------------------
-- Table des avis
-- -----------------------------------------
CREATE TABLE IF NOT EXISTS avis (
    id INT AUTO_INCREMENT PRIMARY KEY,              -- identifiant unique de l'avis
    trajet_id INT NOT NULL,                         -- trajet concerné
    auteur_id INT NOT NULL,                         -- utilisateur qui écrit l'avis
    destinataire_id INT NOT NULL,                   -- utilisateur qui reçoit l'avis
    note TINYINT NOT NULL,                          -- note de 1 à 5
    commentaire TEXT,                               -- texte de l'avis (facultatif)
    date_avis DATETIME DEFAULT CURRENT_TIMESTAMP,   -- date de l'avis

    FOREIGN KEY (trajet_id) REFERENCES trajets(id) ON DELETE CASCADE,              -- supprimé avec le trajet
    FOREIGN KEY (auteur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,         -- supprimé avec l'auteur
    FOREIGN KEY (destinataire_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,   -- supprimé avec le destinataire
    UNIQUE (trajet_id, auteur_id, destinataire_id), -- un seul avis par personne et par trajet
    CHECK (note BETWEEN 1 AND 5)                    -- note entre 1 et 5
) ENGINE=InnoDB;
