<?php
// Contrôleur "Mon compte" : mes trajets proposés + mes réservations

class CompteController extends Controller // hérite de render(), exigerConnexion()...
{
    // Page "Mon compte"
    public function index(): void
    {
        $this->exigerConnexion(); // il faut être connecté

        $id = $_SESSION['utilisateur']['id']; // id de l'utilisateur connecté

        $this->render('compte/index', [                       // affiche la vue du compte
            'mesTrajets'      => Trajet::parConducteur($id),  // trajets que je conduis
            'mesReservations' => Reservation::parPassager($id), // trajets que j'ai réservés
        ]);
    }
}
