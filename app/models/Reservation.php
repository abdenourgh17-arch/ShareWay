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
}
