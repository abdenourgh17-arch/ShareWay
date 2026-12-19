<?php
// Gère la connexion à la base de données (une seule connexion pour toute la page)

class Database
{
    private static ?PDO $pdo = null; // la connexion, partagée par tout le site (null au début)

    public static function getConnection(): PDO // renvoie la connexion PDO
    {
        // On crée la connexion seulement la première fois
        if (self::$pdo === null) {
            $config = require __DIR__ . '/../../config/config.php'; // lit les identifiants de la base

            // Adresse de la base : serveur, nom de la base et encodage
            $dsn = "mysql:host={$config['db_host']};dbname={$config['db_name']};charset={$config['db_charset']}";

            self::$pdo = new PDO($dsn, $config['db_user'], $config['db_pass'], [ // ouvre la connexion
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // erreur SQL = exception
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // résultats en tableaux associatifs
            ]);
        }

        return self::$pdo; // renvoie toujours la même connexion
    }
}
