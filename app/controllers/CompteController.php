<?php
// Contrôleur "Mon compte" : mes trajets proposés + mes réservations

class CompteController extends Controller
{
    public function index(): void
    {
        $this->exigerConnexion();

        $id = $_SESSION['utilisateur']['id'];

        $this->render('compte/index', [
            'mesTrajets'      => Trajet::parConducteur($id),
            'mesReservations' => Reservation::parPassager($id),
        ]);
    }
}
