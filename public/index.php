<?php
// =========================================
//  ShareWay - Point d'entrée unique (front controller)
//  Toutes les pages passent par ce fichier : index.php?page=...
// =========================================

session_start();

// Le "moteur"
require_once __DIR__ . '/../app/core/Database.php';
require_once __DIR__ . '/../app/core/Controller.php';

// Les modèles (accès à la base de données)
require_once __DIR__ . '/../app/models/Utilisateur.php';
require_once __DIR__ . '/../app/models/Trajet.php';
require_once __DIR__ . '/../app/models/Reservation.php';

// Les contrôleurs
require_once __DIR__ . '/../app/controllers/TrajetController.php';
require_once __DIR__ . '/../app/controllers/AuthController.php';
require_once __DIR__ . '/../app/controllers/CompteController.php';

// Quelle page est demandée ? Par défaut : l'accueil
$page = $_GET['page'] ?? 'accueil';

// Le routeur : chaque page appelle la méthode d'un contrôleur
switch ($page) {
    case 'accueil':
        (new TrajetController())->accueil();
        break;
    case 'trajet':
        (new TrajetController())->details();
        break;
    case 'proposer':
        (new TrajetController())->proposer();
        break;
    case 'reserver':
        (new TrajetController())->reserver();
        break;
    case 'inscription':
        (new AuthController())->inscription();
        break;
    case 'connexion':
        (new AuthController())->connexion();
        break;
    case 'deconnexion':
        (new AuthController())->deconnexion();
        break;
    case 'compte':
        (new CompteController())->index();
        break;
    default:
        http_response_code(404);
        echo 'Page introuvable';
}
