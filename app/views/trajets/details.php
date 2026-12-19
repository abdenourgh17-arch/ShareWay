<?php // Vue : détails d'un trajet et formulaire de réservation ?>
<h1><?= e($trajet['ville_depart']) ?> → <?= e($trajet['ville_arrivee']) ?></h1> <?php // titre : départ → arrivée ?>

<div class="carte"> <?php // carte d'informations ?>
    <p>📅 Départ le <?= date('d/m/Y à H:i', strtotime($trajet['date_depart'])) ?></p> <?php // date et heure ?>
    <p>👤 Conducteur : <?= e($trajet['conducteur']) ?> <?= e($trajet['conducteur_nom']) ?></p> <?php // prénom et nom ?>
    <p>💺 Places disponibles : <?= (int) $trajet['places_disponibles'] ?> / <?= (int) $trajet['places_total'] ?></p> <?php // libres / total ?>
    <p>💶 Prix par passager : <?= number_format($trajet['prix'], 2, ',', ' ') ?> €</p> <?php // prix formaté ?>
    <p>📌 Statut : <?= e($trajet['statut']) ?></p> <?php // ouvert, complet, annulé... ?>
    <?php if (!empty($trajet['description'])): // description seulement si elle existe ?>
        <p>📝 <?= e($trajet['description']) ?></p>
    <?php endif; ?>
</div>

<?php if (empty($_SESSION['utilisateur'])): // visiteur non connecté ?>
    <p><a href="index.php?page=connexion">Connectez-vous</a> pour réserver ce trajet.</p>

<?php elseif ($trajet['conducteur_id'] == $_SESSION['utilisateur']['id']): // c'est le conducteur lui-même ?>
    <p>C'est votre trajet.</p>

<?php elseif ($trajet['statut'] === 'ouvert' && $trajet['places_disponibles'] > 0): // on peut réserver ?>
    <form method="post" action="index.php?page=reserver" class="formulaire"> <?php // envoi en POST ?>
        <input type="hidden" name="trajet_id" value="<?= (int) $trajet['id'] ?>"> <?php // id du trajet, invisible ?>
        <label>Nombre de places
            <input type="number" name="nb_places" value="1" min="1" max="<?= (int) $trajet['places_disponibles'] ?>"> <?php // max = places libres ?>
        </label>
        <button type="submit">Réserver</button> <?php // valide la réservation ?>
    </form>

<?php else: // trajet complet, annulé ou terminé ?>
    <p>Ce trajet n'est plus disponible à la réservation.</p>
<?php endif; ?>

<p><a href="index.php">← Retour à la recherche</a></p> <?php // lien de retour ?>
