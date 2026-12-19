<?php
// =========================================
//  ShareWay - Point d'entrée unique (front controller)
//  Toutes les pages passent par ce fichier : index.php?page=...
// =========================================

session_start(); // démarre la session (garde l'utilisateur connecté entre les pages)

// Le "moteur"
require_once __DIR__ . '/../app/core/Database.php';   // connexion à la base de données
require_once __DIR__ . '/../app/core/Controller.php'; // classe mère de tous les contrôleurs

// Les modèles (accès à la base de données)
require_once __DIR__ . '/../app/models/Utilisateur.php'; // requêtes sur les utilisateurs
require_once __DIR__ . '/../app/models/Trajet.php';      // requêtes sur les trajets
require_once __DIR__ . '/../app/models/Reservation.php'; // requêtes sur les réservations

// Les contrôleurs
require_once __DIR__ . '/../app/controllers/TrajetController.php'; // pages des trajets
require_once __DIR__ . '/../app/controllers/AuthController.php';   // inscription / connexion
require_once __DIR__ . '/../app/controllers/CompteController.php'; // page "Mon compte"

// Quelle page est demandée ? Par défaut : l'accueil
$page = $_GET['page'] ?? 'accueil'; // lit ?page=... dans l'URL, sinon "accueil"

// Le routeur : chaque page appelle la méthode d'un contrôleur
switch ($page) {                                  // on choisit selon le nom de la page
    case 'accueil':                               // page d'accueil
        (new TrajetController())->accueil();      // recherche + liste des trajets
        break;                                    // on sort du switch
    case 'trajet':                                // page de détails d'un trajet
        (new TrajetController())->details();      // affiche un trajet précis
        break;
    case 'proposer':                              // page pour proposer un trajet
        (new TrajetController())->proposer();     // formulaire de création
        break;
    case 'reserver':                              // action de réservation
        (new TrajetController())->reserver();     // enregistre la réservation
        break;
    case 'inscription':                           // page d'inscription
        (new AuthController())->inscription();    // création de compte
        break;
    case 'connexion':                             // page de connexion
        (new AuthController())->connexion();      // vérifie email + mot de passe
        break;
    case 'deconnexion':                           // action de déconnexion
        (new AuthController())->deconnexion();    // vide la session
        break;
    case 'compte':                                // page "Mon compte"
        (new CompteController())->index();        // mes trajets + mes réservations
        break;
    default:                                      // nom de page inconnu
        http_response_code(404);                  // code HTTP "page introuvable"
        echo 'Page introuvable';                  // message affiché
}
