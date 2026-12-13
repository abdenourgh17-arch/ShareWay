<h1>Trouver un covoiturage</h1>

<form method="get" action="index.php" class="recherche">
    <input type="hidden" name="page" value="accueil">
    <input type="text" name="depart" placeholder="Ville de départ" value="<?= e($depart) ?>">
    <input type="text" name="arrivee" placeholder="Ville d'arrivée" value="<?= e($arrivee) ?>">
    <input type="date" name="date" value="<?= e($date) ?>">
    <button type="submit">Rechercher</button>
</form>

<?php if (empty($trajets)): ?>
    <p>Aucun trajet trouvé.</p>
<?php else: ?>
    <div class="cartes">
        <?php foreach ($trajets as $trajet): ?>
            <div class="carte">
                <h2><?= e($trajet['ville_depart']) ?> → <?= e($trajet['ville_arrivee']) ?></h2>
                <p>📅 <?= date('d/m/Y à H:i', strtotime($trajet['date_depart'])) ?></p>
                <p>👤 Conducteur : <?= e($trajet['conducteur']) ?></p>
                <p>💺 <?= (int) $trajet['places_disponibles'] ?> place(s) disponible(s)</p>
                <p class="prix"><?= number_format($trajet['prix'], 2, ',', ' ') ?> €</p>
                <a href="index.php?page=trajet&id=<?= (int) $trajet['id'] ?>" class="bouton">Voir le trajet</a>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
