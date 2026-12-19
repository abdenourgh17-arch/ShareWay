<?php
// Contrôleur des trajets : accueil/recherche, détails, proposer, réserver

class TrajetController extends Controller // hérite de render(), redirect(), flash()...
{
    // Page d'accueil : formulaire de recherche + liste des trajets
    public function accueil(): void
    {
        $depart  = trim($_GET['depart'] ?? '');  // ville de départ tapée (vide par défaut)
        $arrivee = trim($_GET['arrivee'] ?? ''); // ville d'arrivée tapée
        $date    = trim($_GET['date'] ?? '');    // date choisie

        $trajets = Trajet::rechercher($depart, $arrivee, $date); // demande les trajets au modèle

        $this->render('trajets/liste', [ // affiche la vue de la liste
            'trajets' => $trajets,       // les trajets trouvés
            'depart'  => $depart,        // pour garder la saisie dans le formulaire
            'arrivee' => $arrivee,
            'date'    => $date,
        ]);
    }

    // Détails d'un trajet : index.php?page=trajet&id=3
    public function details(): void
    {
        $id = (int) ($_GET['id'] ?? 0);      // id du trajet dans l'URL, converti en nombre
        $trajet = Trajet::trouverParId($id); // cherche le trajet en base

        if ($trajet === null) {          // trajet inexistant
            http_response_code(404);     // code "introuvable"
            echo 'Trajet introuvable';   // message affiché
            return;                      // on s'arrête là
        }

        $this->render('trajets/details', ['trajet' => $trajet]); // affiche la page de détails
    }

    // Formulaire pour proposer un trajet
    public function proposer(): void
    {
        $this->exigerConnexion(); // il faut être connecté

        $erreurs = [];     // liste des erreurs de saisie
        $valeurs = $_POST; // pour re-remplir le formulaire en cas d'erreur

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {                  // le formulaire a été envoyé
            $depart      = trim($_POST['ville_depart'] ?? '');        // ville de départ
            $arrivee     = trim($_POST['ville_arrivee'] ?? '');       // ville d'arrivée
            $date        = $_POST['date_depart'] ?? '';               // date et heure
            $places      = (int) ($_POST['places'] ?? 0);             // nombre de places (entier)
            $prix        = (float) ($_POST['prix'] ?? -1);            // prix (nombre à virgule)
            $description = trim($_POST['description'] ?? '');         // texte libre

            // Vérifications
            if ($depart === '' || $arrivee === '') {                                // villes manquantes
                $erreurs[] = 'Les villes de départ et d\'arrivée sont obligatoires.';
            }
            if ($date === '' || strtotime($date) <= time()) {                       // date vide ou passée
                $erreurs[] = 'La date de départ doit être dans le futur.';
            }
            if ($places < 1 || $places > 8) {                                       // nombre de places hors limites
                $erreurs[] = 'Le nombre de places doit être entre 1 et 8.';
            }
            if ($prix < 0) {                                                        // prix négatif
                $erreurs[] = 'Le prix ne peut pas être négatif.';
            }

            if (empty($erreurs)) { // tout est correct
                // "2026-12-20T09:00" (format du formulaire) devient "2026-12-20 09:00:00" (format SQL)
                $dateSql = date('Y-m-d H:i:s', strtotime($date));

                // Enregistre le trajet avec l'utilisateur connecté comme conducteur
                Trajet::creer($_SESSION['utilisateur']['id'], $depart, $arrivee, $dateSql, $places, $prix, $description);

                $this->flash('Votre trajet a bien été publié !'); // message de succès
                $this->redirect('compte');                       // retour à "Mon compte"
            }
        }

        $this->render('trajets/proposer', ['erreurs' => $erreurs, 'valeurs' => $valeurs]); // affiche le formulaire
    }

    // Réserver des places (formulaire envoyé depuis la page détails)
    public function reserver(): void
    {
        $this->exigerConnexion(); // il faut être connecté

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { // accès direct par l'URL interdit
            $this->redirect('accueil');
        }

        $trajetId   = (int) ($_POST['trajet_id'] ?? 0);  // trajet à réserver
        $nbPlaces   = (int) ($_POST['nb_places'] ?? 1);  // nombre de places voulues
        $passagerId = $_SESSION['utilisateur']['id'];    // l'utilisateur connecté

        $trajet = Trajet::trouverParId($trajetId); // charge le trajet

        if ($trajet === null) {                                      // trajet inexistant
            $this->flash('Trajet introuvable.');
            $this->redirect('accueil');
        }
        if ($trajet['conducteur_id'] == $passagerId) {               // le conducteur ne peut pas réserver
            $this->flash('Vous ne pouvez pas réserver votre propre trajet.');
            $this->redirect('trajet&id=' . $trajetId);
        }
        if ($nbPlaces < 1) {                                         // nombre de places incorrect
            $this->flash('Nombre de places invalide.');
            $this->redirect('trajet&id=' . $trajetId);
        }
        if (Reservation::existe($trajetId, $passagerId)) {           // déjà réservé
            $this->flash('Vous avez déjà réservé ce trajet.');
            $this->redirect('trajet&id=' . $trajetId);
        }

        // Transaction : soit on retire les places ET on crée la réservation, soit rien du tout
        $pdo = Database::getConnection(); // la connexion à la base
        $pdo->beginTransaction();         // début de la transaction

        if (!Trajet::retirerPlaces($trajetId, $nbPlaces)) {          // pas assez de places
            $pdo->rollBack();                                        // on annule tout
            $this->flash('Il n\'y a plus assez de places disponibles.');
            $this->redirect('trajet&id=' . $trajetId);
        }

        Reservation::creer($trajetId, $passagerId, $nbPlaces); // enregistre la réservation
        $pdo->commit();                                        // valide la transaction

        $this->flash('Réservation confirmée !'); // message de succès
        $this->redirect('compte');               // retour à "Mon compte"
    }
}
