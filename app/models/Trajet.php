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
        $sql = 'SELECT t.*, u.prenom AS conducteur, u.nom AS conducteur_nom,
                       (SELECT ROUND(AVG(a.note), 1) FROM avis a WHERE a.destinataire_id = u.id) AS note_conducteur
                FROM trajets t
                JOIN utilisateurs u ON t.conducteur_id = u.id
                WHERE t.id = ?';
        $requete = Database::getConnection()->prepare($sql);
        $requete->execute([$id]);

        $trajet = $requete->fetch();
        return $trajet ?: null;
    }

    // Renvoie l'id du trajet créé
    public static function creer(int $conducteurId, string $depart, string $arrivee, string $date, int $places, float $prix, string $description): int
    {
        $sql = 'INSERT INTO trajets (conducteur_id, ville_depart, ville_arrivee, date_depart, places_total, places_disponibles, prix, description)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)';
        $pdo = Database::getConnection();
        $requete = $pdo->prepare($sql);
        // Au départ, toutes les places sont disponibles
        $requete->execute([$conducteurId, $depart, $arrivee, $date, $places, $places, $prix, $description]);
        return (int) $pdo->lastInsertId();
    }

    // Recherche avec tous les filtres de l'API (tous facultatifs) :
    // depart, arrivee, date (AAAA-MM-JJ), prix_max, places_min, limite
    public static function rechercherAvance(array $filtres): array
    {
        $sql = "SELECT t.*, u.prenom AS conducteur,
                       (SELECT ROUND(AVG(a.note), 1) FROM avis a WHERE a.destinataire_id = u.id) AS note_conducteur
                FROM trajets t
                JOIN utilisateurs u ON t.conducteur_id = u.id
                WHERE t.statut = 'ouvert'
                  AND t.date_depart >= CURRENT_TIMESTAMP";
        $params = [];

        if (!empty($filtres['depart'])) {
            $sql .= ' AND t.ville_depart LIKE ?';
            $params[] = '%' . $filtres['depart'] . '%';
        }
        if (!empty($filtres['arrivee'])) {
            $sql .= ' AND t.ville_arrivee LIKE ?';
            $params[] = '%' . $filtres['arrivee'] . '%';
        }
        if (!empty($filtres['date'])) {
            $sql .= ' AND DATE(t.date_depart) = ?';
            $params[] = $filtres['date'];
        }
        if (!empty($filtres['prix_max'])) {
            $sql .= ' AND t.prix <= ?';
            $params[] = (float) $filtres['prix_max'];
        }
        if (!empty($filtres['places_min'])) {
            $sql .= ' AND t.places_disponibles >= ?';
            $params[] = (int) $filtres['places_min'];
        }

        // La limite est un entier contrôlé par le code, pas par l'utilisateur
        $limite = max(1, min(100, (int) ($filtres['limite'] ?? 50)));
        $sql .= ' ORDER BY t.date_depart LIMIT ' . $limite;

        $requete = Database::getConnection()->prepare($sql);
        $requete->execute($params);
        return $requete->fetchAll();
    }

    // Rend des places à un trajet (annulation d'une réservation)
    public static function rendrePlaces(int $trajetId, int $nbPlaces): void
    {
        // Un trajet complet redevient ouvert ; un trajet annulé ou terminé ne change pas de statut
        $sql = "UPDATE trajets
                SET places_disponibles = places_disponibles + ?,
                    statut = CASE WHEN statut = 'complet' THEN 'ouvert' ELSE statut END
                WHERE id = ?";
        Database::getConnection()->prepare($sql)->execute([$nbPlaces, $trajetId]);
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
