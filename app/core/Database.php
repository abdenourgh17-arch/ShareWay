<?php
// Gère la connexion à la base de données (une seule connexion pour toute la page)

class Database
{
    private static ?PDO $pdo = null;

    public static function getConnection(): PDO
    {
        // On crée la connexion seulement la première fois
        if (self::$pdo === null) {
            $config = require __DIR__ . '/../../config/config.php';

            $dsn = "mysql:host={$config['db_host']};dbname={$config['db_name']};charset={$config['db_charset']}";

            self::$pdo = new PDO($dsn, $config['db_user'], $config['db_pass'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // erreur SQL = exception
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // résultats en tableaux associatifs
            ]);
        }

        return self::$pdo;
    }
}
