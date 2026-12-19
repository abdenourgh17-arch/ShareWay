<?php
// Modèle de configuration
// Copier ce fichier en config.php et remplir avec vos identifiants

return [
    // Base de données
    'db_host'    => 'localhost',
    'db_name'    => 'shareway',
    'db_user'    => 'votre_utilisateur',
    'db_pass'    => 'votre_mot_de_passe',
    'db_charset' => 'utf8mb4',

    // Intelligence artificielle (API Claude d'Anthropic)
    // Clé à créer sur https://console.anthropic.com (ne JAMAIS la mettre sur GitHub)
    'anthropic_api_key'   => 'VOTRE_CLE_API',
    'anthropic_model'     => 'claude-haiku-5-5',
    'ia_limite_par_heure' => 30, // nombre d'appels IA autorisés par session et par heure
];
