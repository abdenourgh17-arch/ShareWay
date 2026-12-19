<?php
// Modèle Reservation : toutes les requêtes sur la table "reservations"

class Reservation
{
    public static function existe(int $trajetId, int $passagerId): bool
    {
        $sql = 'SELECT COUNT(*) FROM reservations WHERE trajet_id = ? AND passager_id = ?';
        $requete = Database::getConnection()->prepare($sql);
        $requete->execute([$trajetId, $passagerId]);
        return $requete->fetchColumn() > 0;
    }

    public static function creer(int $trajetId, int $passagerId, int $nbPlaces): void
    {
        $sql = "INSERT INTO reservations (trajet_id, passager_id, nb_places, statut) VALUES (?, ?, ?, 'confirmee')";
        $requete = Database::getConnection()->prepare($sql);
        $requete->execute([$trajetId, $passagerId, $nbPlaces]);
    }

    public static function parPassager(int $passagerId): array
    {
        $sql = 'SELECT r.*, t.ville_depart, t.ville_arrivee, t.date_depart, t.prix
                FROM reservations r
                JOIN trajets t ON r.trajet_id = t.id
                WHERE r.passager_id = ?
                ORDER BY t.date_depart DESC';
        $requete = Database::getConnection()->prepare($sql);
        $requete->execute([$passagerId]);
        return $requete->fetchAll();
    }

    // Annule une réservation confirmée de ce passager.
    // Renvoie la réservation (pour rendre les places) ou null si elle n'existe pas / n'est pas à lui.
    public static function annuler(int $reservationId, int $passagerId): ?array
    {
        $pdo = Database::getConnection();

        // "passager_id = ?" empêche d'annuler la réservation de quelqu'un d'autre
        $requete = $pdo->prepare("SELECT * FROM reservations WHERE id = ? AND passager_id = ? AND statut = 'confirmee'");
        $requete->execute([$reservationId, $passagerId]);
        $reservation = $requete->fetch();

        if (!$reservation) {
            return null;
        }

        $pdo->prepare("UPDATE reservations SET statut = 'annulee' WHERE id = ?")->execute([$reservationId]);
        return $reservation;
    }

    // Renvoie la réservation de ce passager sur ce trajet (quel que soit son statut), ou null
    public static function trouver(int $trajetId, int $passagerId): ?array
    {
        $requete = Database::getConnection()->prepare('SELECT * FROM reservations WHERE trajet_id = ? AND passager_id = ?');
        $requete->execute([$trajetId, $passagerId]);
        $reservation = $requete->fetch();
        return $reservation ?: null;
    }

    // Réactive une réservation annulée (la contrainte UNIQUE interdit d'en créer une deuxième)
    public static function reactiver(int $reservationId, int $nbPlaces): void
    {
        $sql = "UPDATE reservations SET statut = 'confirmee', nb_places = ?, date_reservation = CURRENT_TIMESTAMP WHERE id = ?";
        Database::getConnection()->prepare($sql)->execute([$nbPlaces, $reservationId]);
    }
}
