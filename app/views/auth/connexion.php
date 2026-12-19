<?php // Vue : formulaire de connexion ?>
<h1>Connexion</h1> <?php // titre de la page ?>

<?php if ($erreur): // affiche l'erreur s'il y en a une ?>
    <p class="erreur"><?= e($erreur) ?></p> <?php // message en rouge ?>
<?php endif; ?>

<form method="post" action="index.php?page=connexion" class="formulaire"> <?php // envoi en POST ?>
    <label>Email
        <input type="email" name="email" required value="<?= e($email) ?>"> <?php // garde l'email tapé ?>
    </label>
    <label>Mot de passe
        <input type="password" name="mot_de_passe" required> <?php // caractères masqués ?>
    </label>
    <button type="submit">Se connecter</button> <?php // envoie le formulaire ?>
</form>

<p>Pas encore de compte ? <a href="index.php?page=inscription">Inscrivez-vous</a></p> <?php // lien vers l'inscription ?>
