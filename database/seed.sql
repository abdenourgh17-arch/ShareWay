-- =========================================
--  ShareWay - Données de test
-- =========================================

USE shareway;

-- On vide les tables pour pouvoir relancer ce fichier sans erreur
-- Vider les tables (enfants d'abord, parents ensuite)
DELETE FROM avis;
DELETE FROM reservations;
DELETE FROM trajets;
DELETE FROM utilisateurs;

-- Remettre les compteurs AUTO_INCREMENT à 1
ALTER TABLE avis AUTO_INCREMENT = 1;
ALTER TABLE reservations AUTO_INCREMENT = 1;
ALTER TABLE trajets AUTO_INCREMENT = 1;
ALTER TABLE utilisateurs AUTO_INCREMENT = 1;

-- -----------------------------------------
-- Utilisateurs (mot de passe pour tous : password123)
-- -----------------------------------------
INSERT INTO utilisateurs (id, nom, prenom, email, mot_de_passe, telephone, bio) VALUES
(1, 'Martin', 'Lucas', 'lucas@shareway.test', '$2y$10$4n4Ke3Rb.F5hhlswx71FDenl2b/28OdTroGrC8o8KHnjLfHCDZLsq', '0601020304', 'Conducteur régulier, musique calme et bonne humeur.'),
(2, 'Dubois', 'Emma', 'emma@shareway.test', '$2y$10$4n4Ke3Rb.F5hhlswx71FDenl2b/28OdTroGrC8o8KHnjLfHCDZLsq', '0611223344', 'Étudiante, je voyage souvent le week-end.'),
(3, 'Bernard', 'Hugo', 'hugo@shareway.test', '$2y$10$4n4Ke3Rb.F5hhlswx71FDenl2b/28OdTroGrC8o8KHnjLfHCDZLsq', NULL, 'Toujours à l''heure.'),
(4, 'Petit', 'Chloé', 'chloe@shareway.test', '$2y$10$4n4Ke3Rb.F5hhlswx71FDenl2b/28OdTroGrC8o8KHnjLfHCDZLsq', '0699887766', NULL),
(5, 'Moreau', 'Yanis', 'yanis@shareway.test', '$2y$10$4n4Ke3Rb.F5hhlswx71FDenl2b/28OdTroGrC8o8KHnjLfHCDZLsq', NULL, 'Non-fumeur, petits bagages.');

-- -----------------------------------------
-- Trajets
-- -----------------------------------------
INSERT INTO trajets (id, conducteur_id, ville_depart, ville_arrivee, date_depart, places_total, places_disponibles, prix, description, statut) VALUES
(1, 1, 'Paris', 'Lyon', '2026-12-15 08:00:00', 3, 1, 25.00, 'Départ porte d''Italie, pause café à mi-chemin.', 'ouvert'),
(2, 2, 'Marseille', 'Nice', '2026-12-18 14:30:00', 4, 4, 18.50, 'Trajet par l''autoroute.', 'ouvert'),
(3, 3, 'Lille', 'Bruxelles', '2026-12-20 09:00:00', 2, 0, 12.00, NULL, 'complet'),
(4, 1, 'Toulouse', 'Bordeaux', '2026-11-10 07:30:00', 3, 1, 20.00, 'Départ gare Matabiau.', 'termine'),
(5, 4, 'Nantes', 'Rennes', '2026-12-22 17:00:00', 3, 3, 10.00, 'Retour du travail, flexible sur le lieu de dépose.', 'ouvert'),
(6, 5, 'Lyon', 'Grenoble', '2026-12-05 10:00:00', 2, 2, 9.00, NULL, 'annule');

-- -----------------------------------------
-- Réservations
-- -----------------------------------------
INSERT INTO reservations (trajet_id, passager_id, nb_places, statut) VALUES
(1, 2, 1, 'confirmee'),
(1, 3, 1, 'confirmee'),
(2, 4, 2, 'en_attente'),
(3, 5, 2, 'confirmee'),
(4, 4, 1, 'confirmee'),
(4, 5, 1, 'confirmee'),
(5, 2, 1, 'refusee');

-- -----------------------------------------
-- Avis (seulement sur le trajet terminé n°4)
-- -----------------------------------------
INSERT INTO avis (trajet_id, auteur_id, destinataire_id, note, commentaire) VALUES
(4, 4, 1, 5, 'Super trajet, conducteur très sympa !'),
(4, 5, 1, 4, 'Bon trajet, un peu de retard au départ.'),
(4, 1, 4, 5, 'Passagère ponctuelle et agréable.');