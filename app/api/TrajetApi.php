<?php
// API des trajets : recherche, détails, publication

class TrajetApi extends ApiController
{
    // GET trajets?depart=&arrivee=&date=&prix_max=&places_min=
    public function liste(): void
    {
        $filtres = [
            'depart'     => trim($_GET['depart'] ?? ''),
            'arrivee'    => trim($_GET['arrivee'] ?? ''),
            'date'       => $this->dateValide($_GET['date'] ?? ''),
            'prix_max'   => (float) ($_GET['prix_max'] ?? 0),
            'places_min' => (int) ($_GET['places_min'] ?? 0),
        ];

        $trajets = array_map([$this, 'formaterTrajet'], Trajet::rechercherAvance($filtres));
        $this->json(['trajets' => $trajets]);
    }

    // GET trajets/{id}
    public function details(int $id): void
    {
        $trajet = Trajet::trouverParId($id);
        if ($trajet === null) {
            $this->erreur('Trajet introuvable.', 404);
        }

        $reponse = $this->formaterTrajet($trajet);

        // Si l'utilisateur est connecté, on lui dit s'il a déjà réservé ce trajet
        $reponse['ma_reservation'] = null;
        if (!empty($_SESSION['utilisateur'])) {
            $resa = Reservation::trouver($id, $_SESSION['utilisateur']['id']);
            if ($resa !== null && $resa['statut'] === 'confirmee') {
                $reponse['ma_reservation'] = ['id' => (int) $resa['id'], 'nb_places' => (int) $resa['nb_places']];
            }
        }

        $this->json(['trajet' => $reponse]);
    }

    // POST trajets
    public function creer(): void
    {
        $moi = $this->exigerConnexion();
        $d = $this->corps();

        $depart      = trim($d['ville_depart'] ?? '');
        $arrivee     = trim($d['ville_arrivee'] ?? '');
        $date        = (string) ($d['date_depart'] ?? '');
        $places      = (int) ($d['places'] ?? 0);
        $prix        = (float) ($d['prix'] ?? -1);
        $description = trim($d['description'] ?? '');

        $erreurs = [];
        if ($depart === '' || $arrivee === '') {
            $erreurs[] = "Les villes de départ et d'arrivée sont obligatoires.";
        }
        if ($date === '' || strtotime($date) === false || strtotime($date) <= time()) {
            $erreurs[] = 'La date de départ doit être dans le futur.';
        }
        if ($places < 1 || $places > 8) {
            $erreurs[] = 'Le nombre de places doit être entre 1 et 8.';
        }
        if ($prix < 0 || $prix > 500) {
            $erreurs[] = 'Le prix doit être entre 0 et 500 €.';
        }
        if (mb_strlen($description) > 1000) {
            $erreurs[] = 'La description ne doit pas dépasser 1000 caractères.';
        }
        if ($erreurs) {
            $this->json(['erreur' => $erreurs[0], 'erreurs' => $erreurs], 422);
        }

        $dateSql = date('Y-m-d H:i:s', strtotime($date));
        $id = Trajet::creer($moi['id'], $depart, $arrivee, $dateSql, $places, $prix, $description);

        $this->json(['id' => $id], 201);
    }

    // Accepte seulement une date AAAA-MM-JJ, sinon chaîne vide
    private function dateValide(string $date): string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? $date : '';
    }
}
