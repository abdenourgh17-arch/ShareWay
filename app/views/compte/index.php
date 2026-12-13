<h1>Mon compte</h1>

<h2>Mes trajets proposés</h2>
<?php if (empty($mesTrajets)): ?>
    <p>Vous n'avez proposé aucun trajet. <a href="index.php?page=proposer">Proposer un trajet</a></p>
<?php else: ?>
    <table>
        <tr><th>Trajet</th><th>Date</th><th>Places libres</th><th>Prix</th><th>Statut</th></tr>
        <?php foreach ($mesTrajets as $t): ?>
            <tr>
                <td><a href="index.php?page=trajet&id=<?= (int) $t['id'] ?>"><?= e($t['ville_depart']) ?> → <?= e($t['ville_arrivee']) ?></a></td>
                <td><?= date('d/m/Y H:i', strtotime($t['date_depart'])) ?></td>
                <td><?= (int) $t['places_disponibles'] ?> / <?= (int) $t['places_total'] ?></td>
                <td><?= number_format($t['prix'], 2, ',', ' ') ?> €</td>
                <td><?= e($t['statut']) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<h2>Mes réservations</h2>
<?php if (empty($mesReservations)): ?>
    <p>Vous n'avez aucune réservation.</p>
<?php else: ?>
    <table>
        <tr><th>Trajet</th><th>Date</th><th>Places</th><th>Total</th><th>Statut</th></tr>
        <?php foreach ($mesReservations as $r): ?>
            <tr>
                <td><a href="index.php?page=trajet&id=<?= (int) $r['trajet_id'] ?>"><?= e($r['ville_depart']) ?> → <?= e($r['ville_arrivee']) ?></a></td>
                <td><?= date('d/m/Y H:i', strtotime($r['date_depart'])) ?></td>
                <td><?= (int) $r['nb_places'] ?></td>
                <td><?= number_format($r['prix'] * $r['nb_places'], 2, ',', ' ') ?> €</td>
                <td><?= e($r['statut']) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>
