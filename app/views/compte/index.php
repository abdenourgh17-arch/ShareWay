<?php // Vue : page "Mon compte" ?>
<h1>Mon compte</h1> <?php // titre de la page ?>

<h2>Mes trajets proposés</h2> <?php // trajets où je suis conducteur ?>
<?php if (empty($mesTrajets)): // aucun trajet proposé ?>
    <p>Vous n'avez proposé aucun trajet. <a href="index.php?page=proposer">Proposer un trajet</a></p>
<?php else: // au moins un trajet ?>
    <table>
        <tr><th>Trajet</th><th>Date</th><th>Places libres</th><th>Prix</th><th>Statut</th></tr> <?php // en-têtes du tableau ?>
        <?php foreach ($mesTrajets as $t): // une ligne par trajet ?>
            <tr>
                <td><a href="index.php?page=trajet&id=<?= (int) $t['id'] ?>"><?= e($t['ville_depart']) ?> → <?= e($t['ville_arrivee']) ?></a></td> <?php // lien vers le trajet ?>
                <td><?= date('d/m/Y H:i', strtotime($t['date_depart'])) ?></td> <?php // date au format français ?>
                <td><?= (int) $t['places_disponibles'] ?> / <?= (int) $t['places_total'] ?></td> <?php // libres / total ?>
                <td><?= number_format($t['prix'], 2, ',', ' ') ?> €</td> <?php // prix par passager ?>
                <td><?= e($t['statut']) ?></td> <?php // état du trajet ?>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<h2>Mes réservations</h2> <?php // trajets où je suis passager ?>
<?php if (empty($mesReservations)): // aucune réservation ?>
    <p>Vous n'avez aucune réservation.</p>
<?php else: // au moins une réservation ?>
    <table>
        <tr><th>Trajet</th><th>Date</th><th>Places</th><th>Total</th><th>Statut</th></tr> <?php // en-têtes du tableau ?>
        <?php foreach ($mesReservations as $r): // une ligne par réservation ?>
            <tr>
                <td><a href="index.php?page=trajet&id=<?= (int) $r['trajet_id'] ?>"><?= e($r['ville_depart']) ?> → <?= e($r['ville_arrivee']) ?></a></td> <?php // lien vers le trajet ?>
                <td><?= date('d/m/Y H:i', strtotime($r['date_depart'])) ?></td> <?php // date du départ ?>
                <td><?= (int) $r['nb_places'] ?></td> <?php // places réservées ?>
                <td><?= number_format($r['prix'] * $r['nb_places'], 2, ',', ' ') ?> €</td> <?php // prix × nombre de places ?>
                <td><?= e($r['statut']) ?></td> <?php // état de la réservation ?>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>
