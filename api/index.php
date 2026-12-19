<?php
// =========================================
//  ShareWay - API JSON
//  Toutes les requêtes du front React passent par ce fichier.
//  Exemple : GET  api/index.php/trajets?depart=Paris
//            POST api/index.php/auth/connexion   {"email": "...", "mot_de_passe": "..."}
// =========================================

date_default_timezone_set('Europe/Paris'); // dates correctes pour "demain", "vendredi"…

// Cookie de session protégé : inaccessible au JavaScript et non envoyé par d'autres sites
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../app/core/Database.php';
require_once __DIR__ . '/../app/core/ApiController.php';
require_once __DIR__ . '/../app/models/Utilisateur.php';
require_once __DIR__ . '/../app/models/Trajet.php';
require_once __DIR__ . '/../app/models/Reservation.php';
require_once __DIR__ . '/../app/services/ClaudeClient.php';
require_once __DIR__ . '/../app/services/IaService.php';
require_once __DIR__ . '/../app/api/AuthApi.php';
require_once __DIR__ . '/../app/api/TrajetApi.php';
require_once __DIR__ . '/../app/api/ReservationApi.php';
require_once __DIR__ . '/../app/api/MoiApi.php';
require_once __DIR__ . '/../app/api/IaApi.php';

// Toute erreur non prévue devient une réponse JSON propre (le détail reste dans les logs)
set_exception_handler(function (Throwable $e) {
    error_log('[ShareWay API] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    echo json_encode(['erreur' => 'Erreur interne du serveur.'], JSON_UNESCAPED_UNICODE);
});

$methode = $_SERVER['REQUEST_METHOD'];
// Le chemin après index.php : "trajets/3" pour api/index.php/trajets/3
$chemin = trim($_SERVER['PATH_INFO'] ?? ($_GET['route'] ?? ''), '/');

// Protection CSRF : un formulaire d'un autre site ne peut pas envoyer du JSON.
// On refuse donc toute requête POST qui n'est pas en JSON.
if ($methode === 'POST' && stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') === false) {
    http_response_code(415);
    echo json_encode(['erreur' => 'Les requêtes POST doivent être envoyées en JSON.'], JSON_UNESCAPED_UNICODE);
    exit;
}

// Table des routes : [méthode HTTP, motif du chemin, classe, méthode]
// (\d+) capture un nombre, transmis en paramètre à la méthode
$routes = [
    ['GET',  '#^auth/moi$#',                    AuthApi::class,        'moi'],
    ['POST', '#^auth/inscription$#',            AuthApi::class,        'inscription'],
    ['POST', '#^auth/connexion$#',              AuthApi::class,        'connexion'],
    ['POST', '#^auth/deconnexion$#',            AuthApi::class,        'deconnexion'],

    ['GET',  '#^trajets$#',                     TrajetApi::class,      'liste'],
    ['POST', '#^trajets$#',                     TrajetApi::class,      'creer'],
    ['GET',  '#^trajets/(\d+)$#',               TrajetApi::class,      'details'],

    ['POST', '#^trajets/(\d+)/reservations$#',  ReservationApi::class, 'reserver'],
    ['POST', '#^reservations/(\d+)/annuler$#',  ReservationApi::class, 'annuler'],

    ['GET',  '#^moi/trajets$#',                 MoiApi::class,         'trajets'],
    ['GET',  '#^moi/reservations$#',            MoiApi::class,         'reservations'],

    ['POST', '#^ia/recherche$#',                IaApi::class,          'recherche'],
    ['POST', '#^ia/description$#',              IaApi::class,          'description'],
    ['POST', '#^ia/prix$#',                     IaApi::class,          'prix'],
    ['POST', '#^ia/chat$#',                     IaApi::class,          'chat'],
];

foreach ($routes as [$verbe, $motif, $classe, $action]) {
    if ($verbe === $methode && preg_match($motif, $chemin, $morceaux)) {
        $parametres = array_map('intval', array_slice($morceaux, 1)); // les nombres capturés
        (new $classe())->$action(...$parametres);
        exit;
    }
}

http_response_code(404);
echo json_encode(['erreur' => "Route inconnue : $methode /$chemin"], JSON_UNESCAPED_UNICODE);
