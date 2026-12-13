<?php
// Contrôleur des trajets : accueil/recherche, détails, proposer, réserver

class TrajetController extends Controller
{
    // Page d'accueil : formulaire de recherche + liste des trajets
    public function accueil(): void
    {
        $depart  = trim($_GET['depart'] ?? '');
        $arrivee = trim($_GET['arrivee'] ?? '');
        $date    = trim($_GET['date'] ?? '');

        $trajets = Trajet::rechercher($depart, $arrivee, $date);

        $this->render('trajets/liste', [
            'trajets' => $trajets,
            'depart'  => $depart,
            'arrivee' => $arrivee,
            'date'    => $date,
        ]);
    }

    // Détails d'un trajet : index.php?page=trajet&id=3
    public function details(): void
    {
        $id = (int) ($_GET['id'] ?? 0);
        $trajet = Trajet::trouverParId($id);

        if ($trajet === null) {
            http_response_code(404);
            echo 'Trajet introuvable';
            return;
        }

        $this->render('trajets/details', ['trajet' => $trajet]);
    }

    // Formulaire pour proposer un trajet
    public function proposer(): void
    {
        $this->exigerConnexion();

        $erreurs = [];
        $valeurs = $_POST; // pour re-remplir le formulaire en cas d'erreur

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $depart      = trim($_POST['ville_depart'] ?? '');
            $arrivee     = trim($_POST['ville_arrivee'] ?? '');
            $date        = $_POST['date_depart'] ?? '';
            $places      = (int) ($_POST['places'] ?? 0);
            $prix        = (float) ($_POST['prix'] ?? -1);
            $description = trim($_POST['description'] ?? '');

            // Vérifications
            if ($depart === '' || $arrivee === '') {
                $erreurs[] = 'Les villes de départ et d\'arrivée sont obligatoires.';
            }
            if ($date === '' || strtotime($date) <= time()) {
                $erreurs[] = 'La date de départ doit être dans le futur.';
            }
            if ($places < 1 || $places > 8) {
                $erreurs[] = 'Le nombre de places doit être entre 1 et 8.';
            }
            if ($prix < 0) {
                $erreurs[] = 'Le prix ne peut pas être négatif.';
            }

            if (empty($erreurs)) {
                // "2026-12-20T09:00" (format du formulaire) devient "2026-12-20 09:00:00" (format SQL)
                $dateSql = date('Y-m-d H:i:s', strtotime($date));

                Trajet::creer($_SESSION['utilisateur']['id'], $depart, $arrivee, $dateSql, $places, $prix, $description);

                $this->flash('Votre trajet a bien été publié !');
                $this->redirect('compte');
            }
        }

        $this->render('trajets/proposer', ['erreurs' => $erreurs, 'valeurs' => $valeurs]);
    }

    // Réserver des places (formulaire envoyé depuis la page détails)
    public function reserver(): void
    {
        $this->exigerConnexion();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('accueil');
        }

        $trajetId   = (int) ($_POST['trajet_id'] ?? 0);
        $nbPlaces   = (int) ($_POST['nb_places'] ?? 1);
        $passagerId = $_SESSION['utilisateur']['id'];

        $trajet = Trajet::trouverParId($trajetId);

        if ($trajet === null) {
            $this->flash('Trajet introuvable.');
            $this->redirect('accueil');
        }
        if ($trajet['conducteur_id'] == $passagerId) {
            $this->flash('Vous ne pouvez pas réserver votre propre trajet.');
            $this->redirect('trajet&id=' . $trajetId);
        }
        if ($nbPlaces < 1) {
            $this->flash('Nombre de places invalide.');
            $this->redirect('trajet&id=' . $trajetId);
        }
        if (Reservation::existe($trajetId, $passagerId)) {
            $this->flash('Vous avez déjà réservé ce trajet.');
            $this->redirect('trajet&id=' . $trajetId);
        }

        // Transaction : soit on retire les places ET on crée la réservation, soit rien du tout
        $pdo = Database::getConnection();
        $pdo->beginTransaction();

        if (!Trajet::retirerPlaces($trajetId, $nbPlaces)) {
            $pdo->rollBack();
            $this->flash('Il n\'y a plus assez de places disponibles.');
            $this->redirect('trajet&id=' . $trajetId);
        }

        Reservation::creer($trajetId, $passagerId, $nbPlaces);
        $pdo->commit();

        $this->flash('Réservation confirmée !');
        $this->redirect('compte');
    }
}
