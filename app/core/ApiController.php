<?php
// Contrôleur de base de l'API : réponses JSON, lecture du corps, authentification

class ApiController
{
    // Envoie une réponse JSON et arrête le script
    protected function json($donnees, int $code = 200): void
    {
        http_response_code($code);
        echo json_encode($donnees, JSON_UNESCAPED_UNICODE);
        exit;
    }

    protected function erreur(string $message, int $code = 400): void
    {
        $this->json(['erreur' => $message], $code);
    }

    // Lit le corps JSON de la requête et le renvoie en tableau
    protected function corps(): array
    {
        $donnees = json_decode(file_get_contents('php://input'), true);
        return is_array($donnees) ? $donnees : [];
    }

    // Renvoie l'utilisateur connecté, ou répond 401 s'il n'y en a pas
    protected function exigerConnexion(): array
    {
        if (empty($_SESSION['utilisateur'])) {
            $this->erreur('Vous devez être connecté.', 401);
        }
        return $_SESSION['utilisateur'];
    }

    // Met en forme un trajet pour le JSON (types corrects : nombres en nombres)
    protected function formaterTrajet(array $t): array
    {
        return [
            'id'                 => (int) $t['id'],
            'conducteur_id'      => (int) $t['conducteur_id'],
            'conducteur'         => $t['conducteur'] ?? null,
            'conducteur_nom'     => $t['conducteur_nom'] ?? null,
            'note_conducteur'    => isset($t['note_conducteur']) ? (float) $t['note_conducteur'] : null,
            'ville_depart'       => $t['ville_depart'],
            'ville_arrivee'      => $t['ville_arrivee'],
            'date_depart'        => $t['date_depart'],
            'places_total'       => (int) $t['places_total'],
            'places_disponibles' => (int) $t['places_disponibles'],
            'prix'               => (float) $t['prix'],
            'description'        => $t['description'] ?? null,
            'statut'             => $t['statut'],
        ];
    }
}
