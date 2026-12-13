<h1>Proposer un trajet</h1>

<?php foreach ($erreurs as $erreur): ?>
    <p class="erreur"><?= e($erreur) ?></p>
<?php endforeach; ?>

<form method="post" action="index.php?page=proposer" class="formulaire">
    <label>Ville de départ
        <input type="text" name="ville_depart" required value="<?= e($valeurs['ville_depart'] ?? '') ?>">
    </label>
    <label>Ville d'arrivée
        <input type="text" name="ville_arrivee" required value="<?= e($valeurs['ville_arrivee'] ?? '') ?>">
    </label>
    <label>Date et heure de départ
        <input type="datetime-local" name="date_depart" required value="<?= e($valeurs['date_depart'] ?? '') ?>">
    </label>
    <label>Nombre de places
        <input type="number" name="places" min="1" max="8" required value="<?= e($valeurs['places'] ?? '3') ?>">
    </label>
    <label>Prix par passager (€)
        <input type="number" name="prix" min="0" step="0.5" required value="<?= e($valeurs['prix'] ?? '') ?>">
    </label>
    <label>Description (facultatif)
        <textarea name="description" rows="3"><?= e($valeurs['description'] ?? '') ?></textarea>
    </label>
    <button type="submit">Publier le trajet</button>
</form>
