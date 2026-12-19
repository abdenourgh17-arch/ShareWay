<?php // En-tête commun à toutes les pages (inclus par Controller::render) ?>
<!DOCTYPE html>
<html lang="fr"> <?php // page en français ?>
<head>
    <meta charset="UTF-8"> <?php // encodage des accents ?>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"> <?php // adapte la page aux téléphones ?>
    <title>ShareWay - Covoiturage</title> <?php // titre de l'onglet ?>
    <link rel="stylesheet" href="css/style.css"> <?php // feuille de style du site ?>
</head>
<body>
<header class="entete"> <?php // bandeau du haut ?>
    <a href="index.php" class="logo">🚗 ShareWay</a> <?php // logo, ramène à l'accueil ?>
    <nav> <?php // menu de navigation ?>
        <a href="index.php">Rechercher</a> <?php // lien vers la recherche ?>
        <?php if (!empty($_SESSION['utilisateur'])): // menu si l'utilisateur est connecté ?>
            <a href="index.php?page=proposer">Proposer un trajet</a> <?php // créer un trajet ?>
            <a href="index.php?page=compte">Mon compte (<?= e($_SESSION['utilisateur']['prenom']) ?>)</a> <?php // affiche le prénom ?>
            <a href="index.php?page=deconnexion">Déconnexion</a> <?php // se déconnecter ?>
        <?php else: // menu si personne n'est connecté ?>
            <a href="index.php?page=connexion">Connexion</a> <?php // se connecter ?>
            <a href="index.php?page=inscription">Inscription</a> <?php // créer un compte ?>
        <?php endif; // fin du menu ?>
    </nav>
</header>

<main class="contenu"> <?php // zone centrale, fermée dans footer.php ?>
    <?php if (!empty($_SESSION['flash'])): // y a-t-il un message à afficher ?>
        <p class="message"><?= e($_SESSION['flash']) ?></p> <?php // affiche le message en vert ?>
        <?php unset($_SESSION['flash']); // le message ne s'affiche qu'une fois ?>
    <?php endif; ?>
