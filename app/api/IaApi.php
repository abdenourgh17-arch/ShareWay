<?php
// API des fonctions IA. Chaque appel coûte un peu d'argent : on limite le nombre d'appels par session.

class IaApi extends ApiController
{
    // POST ia/recherche   {"texte": "Lyon vendredi matin moins de 30 €"}
    public function recherche(): void
    {
        $texte = $this->texteValide($this->corps()['texte'] ?? '', 300, 'Décrivez le trajet recherché.');
        $ia = $this->ia();

        $filtres = $ia->filtresDepuisTexte($texte);
        $trajets = array_map([$this, 'formaterTrajet'], Trajet::rechercherAvance($filtres));

        $this->json(['filtres' => $filtres, 'trajets' => $trajets]);
    }

    // POST ia/description   {"ville_depart", "ville_arrivee", "date_depart", "places", "prix", "notes"}
    public function description(): void
    {
        $this->exigerConnexion();
        $d = $this->corps();
        $infos = [
            'ville_depart'  => mb_substr(trim($d['ville_depart'] ?? ''), 0, 100),
            'ville_arrivee' => mb_substr(trim($d['ville_arrivee'] ?? ''), 0, 100),
            'date_depart'   => mb_substr(trim($d['date_depart'] ?? ''), 0, 30),
            'places'        => (int) ($d['places'] ?? 0),
            'prix'          => isset($d['prix']) && $d['prix'] !== '' ? (float) $d['prix'] : '',
            'notes'         => mb_substr(trim($d['notes'] ?? ''), 0, 500),
        ];
        if ($infos['ville_depart'] === '' || $infos['ville_arrivee'] === '') {
            $this->erreur("Indiquez d'abord les villes de départ et d'arrivée.", 422);
        }

        $this->json(['description' => $this->ia()->description($infos)]);
    }

    // POST ia/prix   {"ville_depart", "ville_arrivee"}
    public function prix(): void
    {
        $this->exigerConnexion();
        $d = $this->corps();
        $depart  = mb_substr(trim($d['ville_depart'] ?? ''), 0, 100);
        $arrivee = mb_substr(trim($d['ville_arrivee'] ?? ''), 0, 100);
        if ($depart === '' || $arrivee === '') {
            $this->erreur("Indiquez d'abord les villes de départ et d'arrivée.", 422);
        }

        $this->json(['suggestion' => $this->ia()->prix($depart, $arrivee)]);
    }

    // POST ia/chat   {"messages": [{"role": "user", "content": "..."}, ...]}
    public function chat(): void
    {
        $messages = $this->messagesValides($this->corps()['messages'] ?? []);
        $ia = $this->ia();

        $trajets = array_map([$this, 'formaterTrajet'], Trajet::rechercherAvance(['limite' => 15]));
        $reponse = $ia->chat($messages, $_SESSION['utilisateur'] ?? null, $trajets);

        $this->json(['reponse' => $reponse]);
    }

    // Crée le service IA après avoir vérifié la configuration et la limite d'appels
    private function ia(): IaService
    {
        $config = require __DIR__ . '/../../config/config.php';
        $cle = $config['anthropic_api_key'] ?? '';

        if ($cle === '' || strpos($cle, 'VOTRE') !== false) {
            $this->erreur("L'IA n'est pas configurée : ajoutez votre clé API dans config/config.php.", 503);
        }

        // Limite : N appels par heure et par session (protège contre les abus et les coûts)
        $limite = (int) ($config['ia_limite_par_heure'] ?? 30);
        $ilYaUneHeure = time() - 3600;
        $_SESSION['ia_appels'] = array_values(array_filter($_SESSION['ia_appels'] ?? [], fn ($t) => $t > $ilYaUneHeure));
        if (count($_SESSION['ia_appels']) >= $limite) {
            $this->erreur("Limite d'utilisation de l'IA atteinte. Réessayez dans un moment.", 429);
        }
        $_SESSION['ia_appels'][] = time();

        $client = new ClaudeClient($cle, $config['anthropic_model'] ?? 'claude-haiku-5-5');
        return new IaService($client);
    }

    private function texteValide($texte, int $max, string $siVide): string
    {
        $texte = trim((string) $texte);
        if ($texte === '') {
            $this->erreur($siVide, 422);
        }
        return mb_substr($texte, 0, $max);
    }

    // Garde les 10 derniers messages, vérifie les rôles et la longueur
    private function messagesValides($messages): array
    {
        if (!is_array($messages)) {
            $this->erreur('Format de messages invalide.', 422);
        }

        $propres = [];
        foreach (array_slice($messages, -10) as $m) {
            $role = $m['role'] ?? '';
            $contenu = trim((string) ($m['content'] ?? ''));
            if (in_array($role, ['user', 'assistant'], true) && $contenu !== '') {
                $propres[] = ['role' => $role, 'content' => mb_substr($contenu, 0, 1000)];
            }
        }

        // L'API Claude veut une conversation qui commence et finit par l'utilisateur
        while ($propres && $propres[0]['role'] !== 'user') {
            array_shift($propres);
        }
        if (!$propres || end($propres)['role'] !== 'user') {
            $this->erreur('Le dernier message doit venir de vous.', 422);
        }
        return $propres;
    }
}
