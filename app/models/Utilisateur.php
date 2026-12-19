<?php
// Modèle Utilisateur : toutes les requêtes sur la table "utilisateurs"

class Utilisateur
{
    public static function trouverParEmail(string $email): ?array
    {
        $sql = 'SELECT * FROM utilisateurs WHERE email = ?';
        $requete = Database::getConnection()->prepare($sql);
        $requete->execute([$email]);

        $utilisateur = $requete->fetch();
        return $utilisateur ?: null; // fetch() renvoie false si rien trouvé
    }

    // $telephone est facultatif : une chaîne vide est enregistrée comme NULL
    public static function creer(string $nom, string $prenom, string $email, string $motDePasse, string $telephone = ''): int
    {
        $sql = 'INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, telephone) VALUES (?, ?, ?, ?, ?)';
        $pdo = Database::getConnection();
        $requete = $pdo->prepare($sql);

        // On ne stocke JAMAIS le mot de passe en clair
        $requete->execute([$nom, $prenom, $email, password_hash($motDePasse, PASSWORD_DEFAULT), $telephone !== '' ? $telephone : null]);

        return (int) $pdo->lastInsertId();
    }
}
