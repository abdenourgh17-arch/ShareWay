<?php
// API "mon compte" : mes trajets proposés et mes réservations

class MoiApi extends ApiController
{
    // GET moi/trajets
    public function trajets(): void
    {
        $moi = $this->exigerConnexion();
        $trajets = array_map(function ($t) use ($moi) {
            $t['conducteur'] = $moi['prenom'];
            return $this->formaterTrajet($t);
        }, Trajet::parConducteur($moi['id']));

        $this->json(['trajets' => $trajets]);
    }

    // GET moi/reservations
    public function reservations(): void
    {
        $moi = $this->exigerConnexion();
        $reservations = array_map(fn ($r) => [
            'id'            => (int) $r['id'],
            'trajet_id'     => (int) $r['trajet_id'],
            'ville_depart'  => $r['ville_depart'],
            'ville_arrivee' => $r['ville_arrivee'],
            'date_depart'   => $r['date_depart'],
            'nb_places'     => (int) $r['nb_places'],
            'prix_total'    => round((float) $r['prix'] * (int) $r['nb_places'], 2),
            'statut'        => $r['statut'],
        ], Reservation::parPassager($moi['id']));

        $this->json(['reservations' => $reservations]);
    }
}
