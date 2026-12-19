<?php
// Contrôleur d'authentification : inscription, connexion, déconnexion

class AuthController extends Controller // hérite de render(), redirect(), flash()...
{
    // Page d'inscription
    public function inscription(): void
    {
        $erreurs = [];     // liste des erreurs de saisie
        $valeurs = $_POST; // pour re-remplir le formulaire en cas d'erreur

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {           // le formulaire a été envoyé
            $nom          = trim($_POST['nom'] ?? '');         // nom
            $prenom       = trim($_POST['prenom'] ?? '');      // prénom
            $email        = trim($_POST['email'] ?? '');       // adresse email
            $motDePasse   = $_POST['mot_de_passe'] ?? '';      // mot de passe (pas de trim)
            $confirmation = $_POST['confirmation'] ?? '';      // mot de passe répété

            if ($nom === '' || $prenom === '') {                          // champs vides
                $erreurs[] = 'Le nom et le prénom sont obligatoires.';
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {             // format d'email invalide
                $erreurs[] = 'L\'adresse email n\'est pas valide.';
            } elseif (Utilisateur::trouverParEmail($email) !== null) {    // email déjà pris
                $erreurs[] = 'Cette adresse email est déjà utilisée.';
            }
            if (strlen($motDePasse) < 6) {                                // mot de passe trop court
                $erreurs[] = 'Le mot de passe doit faire au moins 6 caractères.';
            }
            if ($motDePasse !== $confirmation) {                          // les deux saisies diffèrent
                $erreurs[] = 'Les deux mots de passe ne correspondent pas.';
            }

            if (empty($erreurs)) { // tout est correct
                $id = Utilisateur::creer($nom, $prenom, $email, $motDePasse); // crée le compte

                // On connecte directement le nouvel utilisateur
                session_regenerate_id(true); // nouvel identifiant de session (sécurité)
                $_SESSION['utilisateur'] = ['id' => $id, 'prenom' => $prenom, 'nom' => $nom]; // mémorise l'utilisateur

                $this->flash('Bienvenue sur ShareWay, ' . $prenom . ' !'); // message de bienvenue
                $this->redirect('accueil');                                // retour à l'accueil
            }
        }

        $this->render('auth/inscription', ['erreurs' => $erreurs, 'valeurs' => $valeurs]); // affiche le formulaire
    }

    // Page de connexion
    public function connexion(): void
    {
        $erreur = ''; // message d'erreur (vide au départ)
        $email  = ''; // email tapé, pour le remettre dans le champ

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {       // le formulaire a été envoyé
            $email      = trim($_POST['email'] ?? '');     // email saisi
            $motDePasse = $_POST['mot_de_passe'] ?? '';    // mot de passe saisi

            $utilisateur = Utilisateur::trouverParEmail($email); // cherche le compte

            // password_verify compare le mot de passe tapé avec le hash stocké
            if ($utilisateur !== null && password_verify($motDePasse, $utilisateur['mot_de_passe'])) {
                session_regenerate_id(true); // sécurité : nouvel identifiant de session
                $_SESSION['utilisateur'] = [                 // mémorise l'utilisateur connecté
                    'id'     => (int) $utilisateur['id'],    // son identifiant
                    'prenom' => $utilisateur['prenom'],      // son prénom
                    'nom'    => $utilisateur['nom'],         // son nom
                ];

                $this->flash('Bonjour ' . $utilisateur['prenom'] . ' !'); // message d'accueil
                $this->redirect('accueil');                               // retour à l'accueil
            }

            // Message volontairement vague : on ne dit pas si c'est l'email ou le mot de passe
            $erreur = 'Email ou mot de passe incorrect.';
        }

        $this->render('auth/connexion', ['erreur' => $erreur, 'email' => $email]); // affiche le formulaire
    }

    // Déconnexion
    public function deconnexion(): void
    {
        $_SESSION = [];    // vide toutes les données de session
        session_destroy(); // supprime la session

        session_start(); // nouvelle session vide, juste pour le message
        $this->flash('Vous êtes déconnecté.'); // message de confirmation
        $this->redirect('accueil');            // retour à l'accueil
    }
}
