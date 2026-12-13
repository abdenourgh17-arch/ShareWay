<h1>Inscription</h1>

<?php foreach ($erreurs as $erreur): ?>
    <p class="erreur"><?= e($erreur) ?></p>
<?php endforeach; ?>

<form method="post" action="index.php?page=inscription" class="formulaire">
    <label>Nom
        <input type="text" name="nom" required value="<?= e($valeurs['nom'] ?? '') ?>">
    </label>
    <label>Prénom
        <input type="text" name="prenom" required value="<?= e($valeurs['prenom'] ?? '') ?>">
    </label>
    <label>Email
        <input type="email" name="email" required value="<?= e($valeurs['email'] ?? '') ?>">
    </label>
    <label>Mot de passe (6 caractères minimum)
        <input type="password" name="mot_de_passe" required minlength="6">
    </label>
    <label>Confirmer le mot de passe
        <input type="password" name="confirmation" required>
    </label>
    <button type="submit">Créer mon compte</button>
</form>

<p>Déjà inscrit ? <a href="index.php?page=connexion">Connectez-vous</a></p>
