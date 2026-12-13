<?php
// Modèle Trajet : toutes les requêtes sur la table "trajets"

class Trajet
{
    // Recherche des trajets ouverts et à venir, avec des filtres facultatifs
    public static function rechercher(string $depart, string $arrivee, string $date): array
    {
        $sql = "SELECT t.*, u.prenom AS conducteur
                FROM trajets t
                JOIN utilisateurs u ON t.conducteur_id = u.id
                WHERE t.statut = 'ouvert'
                  AND t.date_depart >= CURRENT_TIMESTAMP";
        $params = [];

        // On ajoute un filtre seulement si le champ a été rempli
        if ($depart !== '') {
            $sql .= ' AND t.ville_depart LIKE ?';
            $params[] = '%' . $depart . '%';
        }
        if ($arrivee !== '') {
            $sql .= ' AND t.ville_arrivee LIKE ?';
            $params[] = '%' . $arrivee . '%';
        }
        if ($date !== '') {
            $sql .= ' AND DATE(t.date_depart) = ?';
            $params[] = $date;
        }

        $sql .= ' ORDER BY t.date_depart';

        $requete = Database::getConnection()->prepare($sql);
        $requete->execute($params);
        return $requete->fetchAll();
    }

    public static function trouverParId(int $id): ?array
    {
        $sql = 'SELECT t.*, u.prenom AS conducteur, u.nom AS conducteur_nom
                FROM trajets t
                JOIN utilisateurs u ON t.conducteur_id = u.id
                WHERE t.id = ?';
        $requete = Database::getConnection()->prepare($sql);
        $requete->execute([$id]);

        $trajet = $requete->fetch();
        return $trajet ?: null;
    }

    public static function creer(int $conducteurId, string $depart, string $arrivee, string $date, int $places, float $prix, string $description): void
    {
        $sql = 'INSERT INTO trajets (conducteur_id, ville_depart, ville_arrivee, date_depart, places_total, places_disponibles, prix, description)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)';
        $requete = Database::getConnection()->prepare($sql);
        // Au départ, toutes les places sont disponibles
        $requete->execute([$conducteurId, $depart, $arrivee, $date, $places, $places, $prix, $description]);
    }

    public static function parConducteur(int $conducteurId): array
    {
        $sql = 'SELECT * FROM trajets WHERE conducteur_id = ? ORDER BY date_depart DESC';
        $requete = Database::getConnection()->prepare($sql);
        $requete->execute([$conducteurId]);
        return $requete->fetchAll();
    }

    // Retire des places. Renvoie false s'il n'y en a pas assez.
    public static function retirerPlaces(int $trajetId, int $nbPlaces): bool
    {
        $pdo = Database::getConnection();

        // La condition "places_disponibles >= ?" empêche de réserver plus que possible
        $sql = "UPDATE trajets
                SET places_disponibles = places_disponibles - ?
                WHERE id = ? AND statut = 'ouvert' AND places_disponibles >= ?";
        $requete = $pdo->prepare($sql);
        $requete->execute([$nbPlaces, $trajetId, $nbPlaces]);

        if ($requete->rowCount() === 0) {
            return false; // aucune ligne modifiée = pas assez de places
        }

        // S'il ne reste plus de place, le trajet devient complet
        $sql = "UPDATE trajets SET statut = 'complet' WHERE id = ? AND places_disponibles = 0";
        $pdo->prepare($sql)->execute([$trajetId]);

        return true;
    }
}
