<h1><?= e($trajet['ville_depart']) ?> → <?= e($trajet['ville_arrivee']) ?></h1>

<div class="carte">
    <p>📅 Départ le <?= date('d/m/Y à H:i', strtotime($trajet['date_depart'])) ?></p>
    <p>👤 Conducteur : <?= e($trajet['conducteur']) ?> <?= e($trajet['conducteur_nom']) ?></p>
    <p>💺 Places disponibles : <?= (int) $trajet['places_disponibles'] ?> / <?= (int) $trajet['places_total'] ?></p>
    <p>💶 Prix par passager : <?= number_format($trajet['prix'], 2, ',', ' ') ?> €</p>
    <p>📌 Statut : <?= e($trajet['statut']) ?></p>
    <?php if (!empty($trajet['description'])): ?>
        <p>📝 <?= e($trajet['description']) ?></p>
    <?php endif; ?>
</div>

<?php if (empty($_SESSION['utilisateur'])): ?>
    <p><a href="index.php?page=connexion">Connectez-vous</a> pour réserver ce trajet.</p>

<?php elseif ($trajet['conducteur_id'] == $_SESSION['utilisateur']['id']): ?>
    <p>C'est votre trajet.</p>

<?php elseif ($trajet['statut'] === 'ouvert' && $trajet['places_disponibles'] > 0): ?>
    <form method="post" action="index.php?page=reserver" class="formulaire">
        <input type="hidden" name="trajet_id" value="<?= (int) $trajet['id'] ?>">
        <label>Nombre de places
            <input type="number" name="nb_places" value="1" min="1" max="<?= (int) $trajet['places_disponibles'] ?>">
        </label>
        <button type="submit">Réserver</button>
    </form>

<?php else: ?>
    <p>Ce trajet n'est plus disponible à la réservation.</p>
<?php endif; ?>

<p><a href="index.php">← Retour à la recherche</a></p>
