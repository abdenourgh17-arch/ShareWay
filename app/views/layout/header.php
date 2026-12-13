<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ShareWay - Covoiturage</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<header class="entete">
    <a href="index.php" class="logo">🚗 ShareWay</a>
    <nav>
        <a href="index.php">Rechercher</a>
        <?php if (!empty($_SESSION['utilisateur'])): ?>
            <a href="index.php?page=proposer">Proposer un trajet</a>
            <a href="index.php?page=compte">Mon compte (<?= e($_SESSION['utilisateur']['prenom']) ?>)</a>
            <a href="index.php?page=deconnexion">Déconnexion</a>
        <?php else: ?>
            <a href="index.php?page=connexion">Connexion</a>
            <a href="index.php?page=inscription">Inscription</a>
        <?php endif; ?>
    </nav>
</header>

<main class="contenu">
    <?php if (!empty($_SESSION['flash'])): ?>
        <p class="message"><?= e($_SESSION['flash']) ?></p>
        <?php unset($_SESSION['flash']); // le message ne s'affiche qu'une fois ?>
    <?php endif; ?>
