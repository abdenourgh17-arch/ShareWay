<?php
// API des réservations : réserver, annuler

class ReservationApi extends ApiController
{
    // POST trajets/{id}/reservations   {"nb_places": 1}
    public function reserver(int $trajetId): void
    {
        $moi = $this->exigerConnexion();
        $nbPlaces = (int) ($this->corps()['nb_places'] ?? 1);

        $trajet = Trajet::trouverParId($trajetId);
        if ($trajet === null) {
            $this->erreur('Trajet introuvable.', 404);
        }
        if ((int) $trajet['conducteur_id'] === $moi['id']) {
            $this->erreur('Vous ne pouvez pas réserver votre propre trajet.', 409);
        }
        if ($nbPlaces < 1 || $nbPlaces > 8) {
            $this->erreur('Nombre de places invalide.', 422);
        }

        $existante = Reservation::trouver($trajetId, $moi['id']);
        if ($existante !== null && $existante['statut'] === 'confirmee') {
            $this->erreur('Vous avez déjà réservé ce trajet.', 409);
        }

        // Transaction : retirer les places ET enregistrer la réservation, ou rien du tout
        $pdo = Database::getConnection();
        $pdo->beginTransaction();

        if (!Trajet::retirerPlaces($trajetId, $nbPlaces)) {
            $pdo->rollBack();
            $this->erreur("Il n'y a plus assez de places disponibles.", 409);
        }

        if ($existante !== null) {
            Reservation::reactiver((int) $existante['id'], $nbPlaces); // ancienne réservation annulée
        } else {
            Reservation::creer($trajetId, $moi['id'], $nbPlaces);
        }
        $pdo->commit();

        $this->json(['ok' => true, 'message' => 'Réservation confirmée !'], 201);
    }

    // POST reservations/{id}/annuler
    public function annuler(int $reservationId): void
    {
        $moi = $this->exigerConnexion();

        $pdo = Database::getConnection();
        $pdo->beginTransaction();

        $reservation = Reservation::annuler($reservationId, $moi['id']);
        if ($reservation === null) {
            $pdo->rollBack();
            $this->erreur('Réservation introuvable.', 404);
        }

        Trajet::rendrePlaces((int) $reservation['trajet_id'], (int) $reservation['nb_places']);
        $pdo->commit();

        $this->json(['ok' => true, 'message' => 'Réservation annulée.']);
    }
}
