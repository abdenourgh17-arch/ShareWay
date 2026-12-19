<?php // Vue : formulaire pour proposer un nouveau trajet ?>
<h1>Proposer un trajet</h1> <?php // titre de la page ?>

<?php foreach ($erreurs as $erreur): // affiche chaque erreur de saisie ?>
    <p class="erreur"><?= e($erreur) ?></p> <?php // message en rouge ?>
<?php endforeach; ?>

<form method="post" action="index.php?page=proposer" class="formulaire"> <?php // envoi en POST ?>
    <label>Ville de départ
        <input type="text" name="ville_depart" required value="<?= e($valeurs['ville_depart'] ?? '') ?>"> <?php // required = champ obligatoire ?>
    </label>
    <label>Ville d'arrivée
        <input type="text" name="ville_arrivee" required value="<?= e($valeurs['ville_arrivee'] ?? '') ?>"> <?php // garde la saisie en cas d'erreur ?>
    </label>
    <label>Date et heure de départ
        <input type="datetime-local" name="date_depart" required value="<?= e($valeurs['date_depart'] ?? '') ?>"> <?php // date + heure ?>
    </label>
    <label>Nombre de places
        <input type="number" name="places" min="1" max="8" required value="<?= e($valeurs['places'] ?? '3') ?>"> <?php // 3 par défaut ?>
    </label>
    <label>Prix par passager (€)
        <input type="number" name="prix" min="0" step="0.5" required value="<?= e($valeurs['prix'] ?? '') ?>"> <?php // par pas de 0,50 € ?>
    </label>
    <label>Description (facultatif)
        <textarea name="description" rows="3"><?= e($valeurs['description'] ?? '') ?></textarea> <?php // texte libre ?>
    </label>
    <button type="submit">Publier le trajet</button> <?php // envoie le formulaire ?>
</form>
