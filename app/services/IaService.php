<?php
// Les 4 fonctions IA de ShareWay. Chaque méthode prépare un "prompt", appelle Claude
// et nettoie la réponse avant de la renvoyer à l'API.

class IaService
{
    private ClaudeClient $claude;

    public function __construct(ClaudeClient $claude)
    {
        $this->claude = $claude;
    }

    // 1. Recherche en langage naturel → filtres de recherche
    public function filtresDepuisTexte(string $demande): array
    {
        $system = "Tu convertis une demande de covoiturage écrite en français en filtres de recherche.\n"
            . 'Nous sommes le ' . $this->aujourdhui() . ".\n"
            . "Règles : une date relative (demain, vendredi, ce week-end) devient une date AAAA-MM-JJ dans le futur ; "
            . "\"ce week-end\" = le samedi. Si une information n'est pas donnée, laisse une chaîne vide ou 0. "
            . "N'invente jamais une ville. Écris les villes avec une majuscule (ex. Lyon, Aix-en-Provence).";

        $schema = [
            'type' => 'object',
            'properties' => [
                'depart'     => ['type' => 'string', 'description' => 'Ville de départ, ou chaîne vide'],
                'arrivee'    => ['type' => 'string', 'description' => "Ville d'arrivée, ou chaîne vide"],
                'date'       => ['type' => 'string', 'description' => 'Date AAAA-MM-JJ, ou chaîne vide'],
                'prix_max'   => ['type' => 'number', 'description' => 'Prix maximum par passager en euros, 0 si non précisé'],
                'places_min' => ['type' => 'integer', 'description' => 'Nombre de places voulues, 0 si non précisé'],
                'resume'     => ['type' => 'string', 'description' => 'Une phrase courte qui reformule la recherche'],
            ],
            'required' => ['depart', 'arrivee', 'date', 'prix_max', 'places_min', 'resume'],
        ];

        $r = $this->claude->structure($system, $demande, 'filtres_recherche', 'Filtres de recherche de trajets', $schema);

        // On ne fait jamais confiance aveuglément à l'IA : on vérifie chaque valeur
        $date = (string) ($r['date'] ?? '');
        return [
            'depart'     => mb_substr(trim((string) ($r['depart'] ?? '')), 0, 100),
            'arrivee'    => mb_substr(trim((string) ($r['arrivee'] ?? '')), 0, 100),
            'date'       => preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? $date : '',
            'prix_max'   => max(0, (float) ($r['prix_max'] ?? 0)),
            'places_min' => max(0, min(8, (int) ($r['places_min'] ?? 0))),
            'resume'     => mb_substr(trim((string) ($r['resume'] ?? '')), 0, 200),
        ];
    }

    // 2. Rédaction d'une description de trajet
    public function description(array $infos): string
    {
        $system = "Tu rédiges la description d'une annonce de covoiturage pour le site ShareWay. "
            . "Écris 2 à 4 phrases en français, chaleureuses et pratiques, à la première personne (le conducteur parle). "
            . "Utilise uniquement les informations fournies : n'invente ni lieu de rendez-vous, ni horaire, ni règle. "
            . "Pas d'emoji, pas de titre, pas de guillemets : seulement le texte de la description.";

        $message = "Départ : {$infos['ville_depart']}\n"
            . "Arrivée : {$infos['ville_arrivee']}\n"
            . 'Date : ' . ($infos['date_depart'] ?: 'non précisée') . "\n"
            . 'Places : ' . ($infos['places'] ?: 'non précisé') . "\n"
            . 'Prix par passager : ' . ($infos['prix'] !== '' ? $infos['prix'] . ' €' : 'non précisé') . "\n"
            . 'Notes du conducteur : ' . ($infos['notes'] ?: 'aucune');

        $texte = $this->claude->texte($system, [['role' => 'user', 'content' => $message]], 400);
        return mb_substr($texte, 0, 1000);
    }

    // 3. Suggestion de prix par passager
    public function prix(string $depart, string $arrivee): array
    {
        $system = "Tu es un assistant de covoiturage en France. Pour un trajet entre deux villes, estime la distance "
            . "routière en km et propose un prix juste PAR PASSAGER, en partage de frais (carburant et péages), "
            . "dans l'esprit du covoiturage : environ 0,06 à 0,09 € par km et par passager. "
            . "Si une ville est inconnue ou ambiguë, mets distance_km à 0 et explique-le.";

        $schema = [
            'type' => 'object',
            'properties' => [
                'distance_km'   => ['type' => 'integer', 'description' => 'Distance routière estimée en km'],
                'prix_conseille'=> ['type' => 'number', 'description' => 'Prix conseillé par passager en euros'],
                'prix_min'      => ['type' => 'number', 'description' => 'Bas de la fourchette en euros'],
                'prix_max'      => ['type' => 'number', 'description' => 'Haut de la fourchette en euros'],
                'explication'   => ['type' => 'string', 'description' => 'Une ou deux phrases qui justifient le prix'],
            ],
            'required' => ['distance_km', 'prix_conseille', 'prix_min', 'prix_max', 'explication'],
        ];

        $r = $this->claude->structure($system, "Trajet : $depart → $arrivee", 'suggestion_prix', 'Suggestion de prix', $schema);

        // Arrondi au demi-euro et bornes de sécurité
        $arrondi = fn ($v) => round(max(0, min(500, (float) $v)) * 2) / 2;
        $min = $arrondi($r['prix_min'] ?? 0);
        $max = max($min, $arrondi($r['prix_max'] ?? 0));
        return [
            'distance_km'    => max(0, (int) ($r['distance_km'] ?? 0)),
            'prix_conseille' => min($max, max($min, $arrondi($r['prix_conseille'] ?? 0))),
            'prix_min'       => $min,
            'prix_max'       => $max,
            'explication'    => mb_substr(trim((string) ($r['explication'] ?? '')), 0, 400),
        ];
    }

    // 4. Chatbot : $messages = [['role' => 'user'|'assistant', 'content' => '...'], ...]
    public function chat(array $messages, ?array $utilisateur, array $trajets): string
    {
        $liste = '';
        foreach ($trajets as $t) {
            $liste .= sprintf(
                "- n°%d : %s → %s, le %s, %s €/passager, %d place(s) libre(s), conducteur %s\n",
                $t['id'], $t['ville_depart'], $t['ville_arrivee'],
                date('d/m/Y à H:i', strtotime($t['date_depart'])),
                number_format((float) $t['prix'], 2, ',', ' '),
                $t['places_disponibles'], $t['conducteur']
            );
        }

        $system = "Tu es l'assistant de ShareWay, une plateforme de covoiturage. Réponds en français, "
            . "en 1 à 4 phrases, de façon simple et amicale.\n"
            . 'Nous sommes le ' . $this->aujourdhui() . ".\n"
            . ($utilisateur ? "L'utilisateur connecté s'appelle {$utilisateur['prenom']}.\n" : "L'utilisateur n'est pas connecté.\n")
            . "Fonctionnement du site : rechercher un trajet (page d'accueil, avec filtres ou recherche intelligente), "
            . "réserver depuis la page d'un trajet (il faut être connecté), proposer un trajet (menu \"Proposer\", "
            . "avec aide à la rédaction et suggestion de prix par IA), annuler une réservation dans \"Mon compte\".\n"
            . "Tu ne peux PAS réserver, payer ou modifier un compte à la place de l'utilisateur : indique-lui la page à utiliser.\n"
            . "Trajets ouverts à venir (n'en invente aucun ; pour en voir un, la page est /trajets/<n°>) :\n"
            . ($liste !== '' ? $liste : "(aucun trajet ouvert pour le moment)\n")
            . "Si on te demande autre chose que le covoiturage ou ShareWay, réponds poliment que tu es là pour aider sur ShareWay.";

        return mb_substr($this->claude->texte($system, $messages, 500), 0, 2000);
    }

    // "lundi 15 décembre 2026 (2026-12-15)" : aide l'IA à calculer les dates relatives
    private function aujourdhui(): string
    {
        $jours = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
        $mois  = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
        return $jours[(int) date('w')] . ' ' . (int) date('j') . ' ' . $mois[(int) date('n') - 1] . ' ' . date('Y') . ' (' . date('Y-m-d') . ')';
    }
}
