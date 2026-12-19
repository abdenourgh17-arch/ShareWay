<?php // Vue : formulaire d'inscription ?>
<h1>Inscription</h1> <?php // titre de la page ?>

<?php foreach ($erreurs as $erreur): // affiche chaque erreur de saisie ?>
    <p class="erreur"><?= e($erreur) ?></p> <?php // message en rouge ?>
<?php endforeach; ?>

<form method="post" action="index.php?page=inscription" class="formulaire"> <?php // envoi en POST ?>
    <label>Nom
        <input type="text" name="nom" required value="<?= e($valeurs['nom'] ?? '') ?>"> <?php // garde la saisie en cas d'erreur ?>
    </label>
    <label>Prénom
        <input type="text" name="prenom" required value="<?= e($valeurs['prenom'] ?? '') ?>"> <?php // prénom ?>
    </label>
    <label>Email
        <input type="email" name="email" required value="<?= e($valeurs['email'] ?? '') ?>"> <?php // le navigateur vérifie le format ?>
    </label>
    <label>Mot de passe (6 caractères minimum)
        <input type="password" name="mot_de_passe" required minlength="6"> <?php // caractères masqués ?>
    </label>
    <label>Confirmer le mot de passe
        <input type="password" name="confirmation" required> <?php // doit être identique ?>
    </label>
    <button type="submit">Créer mon compte</button> <?php // envoie le formulaire ?>
</form>

<p>Déjà inscrit ? <a href="index.php?page=connexion">Connectez-vous</a></p> <?php // lien vers la connexion ?>
