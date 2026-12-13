<h1>Connexion</h1>

<?php if ($erreur): ?>
    <p class="erreur"><?= e($erreur) ?></p>
<?php endif; ?>

<form method="post" action="index.php?page=connexion" class="formulaire">
    <label>Email
        <input type="email" name="email" required value="<?= e($email) ?>">
    </label>
    <label>Mot de passe
        <input type="password" name="mot_de_passe" required>
    </label>
    <button type="submit">Se connecter</button>
</form>

<p>Pas encore de compte ? <a href="index.php?page=inscription">Inscrivez-vous</a></p>
