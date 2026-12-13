<?php
// =========================================
//  ShareWay - Script d'installation
//  Crée la base de données et insère les données de test
// =========================================

// 1. Charger la configuration
$config = require __DIR__ . '/../config/config.php';

// 2. Fonction qui lit un fichier .sql et le découpe en requêtes
function lireRequetesSql(string $chemin): array
{
    if (!file_exists($chemin)) {
        throw new Exception("Fichier introuvable : $chemin");
    }

    $contenu = file_get_contents($chemin);

    // Enlever les lignes de commentaires (celles qui commencent par --)
    $contenu = preg_replace('/^\s*--.*$/m', '', $contenu);

    // Découper à chaque ";" suivi d'un retour à la ligne (ou de la fin du fichier)
    $requetes = preg_split('/;\s*(\r?\n|$)/', $contenu);

    // Enlever les espaces et les requêtes vides
    $requetes = array_map('trim', $requetes);
    return array_filter($requetes, fn($r) => $r !== '');
}

$message = '';
$erreur  = '';

// 3. L'installation se lance seulement quand on clique sur le bouton
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Connexion à MySQL SANS choisir de base (elle n'existe peut-être pas encore)
        $dsn = "mysql:host={$config['db_host']};charset={$config['db_charset']}";
        $pdo = new PDO($dsn, $config['db_user'], $config['db_pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);

        // Exécuter schema.sql puis seed.sql
        $fichiers = [
            __DIR__ . '/../database/schema.sql',
            __DIR__ . '/../database/seed.sql',
        ];

        $total = 0;
        foreach ($fichiers as $fichier) {
            foreach (lireRequetesSql($fichier) as $requete) {
                $pdo->exec($requete);
                $total++;
            }
        }

        $message = "Installation réussie ! $total requêtes exécutées.";
    } catch (Exception $e) {
        $erreur = "Erreur : " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Installation - ShareWay</title>
</head>
<body>
    <h1>Installation de ShareWay</h1>

    <?php if ($message): ?>
        <p style="color: green;"><?= htmlspecialchars($message) ?></p>
    <?php elseif ($erreur): ?>
        <p style="color: red;"><?= htmlspecialchars($erreur) ?></p>
    <?php endif; ?>

    <p>Ce script crée la base <strong><?= htmlspecialchars($config['db_name']) ?></strong>
       et la remplit avec les données de test.</p>
    <p><strong>Attention :</strong> les données existantes seront effacées.</p>

    <form method="post">
        <button type="submit">Lancer l'installation</button>
    </form>
</body>
</html>
