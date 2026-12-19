<?php // Vue : page d'accueil avec la recherche et la liste des trajets ?>
<h1>Trouver un covoiturage</h1> <?php // titre de la page ?>

<form method="get" action="index.php" class="recherche"> <?php // GET : les filtres apparaissent dans l'URL ?>
    <input type="hidden" name="page" value="accueil"> <?php // reste sur la page d'accueil ?>
    <input type="text" name="depart" placeholder="Ville de départ" value="<?= e($depart) ?>"> <?php // garde la saisie ?>
    <input type="text" name="arrivee" placeholder="Ville d'arrivée" value="<?= e($arrivee) ?>"> <?php // ville d'arrivée ?>
    <input type="date" name="date" value="<?= e($date) ?>"> <?php // sélecteur de date ?>
    <button type="submit">Rechercher</button> <?php // lance la recherche ?>
</form>

<?php if (empty($trajets)): // aucun résultat ?>
    <p>Aucun trajet trouvé.</p>
<?php else: // au moins un trajet ?>
    <div class="cartes"> <?php // grille de cartes ?>
        <?php foreach ($trajets as $trajet): // une carte par trajet ?>
            <div class="carte">
                <h2><?= e($trajet['ville_depart']) ?> → <?= e($trajet['ville_arrivee']) ?></h2> <?php // départ → arrivée ?>
                <p>📅 <?= date('d/m/Y à H:i', strtotime($trajet['date_depart'])) ?></p> <?php // date au format français ?>
                <p>👤 Conducteur : <?= e($trajet['conducteur']) ?></p> <?php // prénom du conducteur ?>
                <p>💺 <?= (int) $trajet['places_disponibles'] ?> place(s) disponible(s)</p> <?php // places restantes ?>
                <p class="prix"><?= number_format($trajet['prix'], 2, ',', ' ') ?> €</p> <?php // prix avec 2 décimales ?>
                <a href="index.php?page=trajet&id=<?= (int) $trajet['id'] ?>" class="bouton">Voir le trajet</a> <?php // lien vers les détails ?>
            </div>
        <?php endforeach; // fin de la boucle ?>
    </div>
<?php endif; ?>
