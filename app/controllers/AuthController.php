<?php
// Contrôleur d'authentification : inscription, connexion, déconnexion

class AuthController extends Controller
{
    public function inscription(): void
    {
        $erreurs = [];
        $valeurs = $_POST;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nom          = trim($_POST['nom'] ?? '');
            $prenom       = trim($_POST['prenom'] ?? '');
            $email        = trim($_POST['email'] ?? '');
            $motDePasse   = $_POST['mot_de_passe'] ?? '';
            $confirmation = $_POST['confirmation'] ?? '';

            if ($nom === '' || $prenom === '') {
                $erreurs[] = 'Le nom et le prénom sont obligatoires.';
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $erreurs[] = 'L\'adresse email n\'est pas valide.';
            } elseif (Utilisateur::trouverParEmail($email) !== null) {
                $erreurs[] = 'Cette adresse email est déjà utilisée.';
            }
            if (strlen($motDePasse) < 6) {
                $erreurs[] = 'Le mot de passe doit faire au moins 6 caractères.';
            }
            if ($motDePasse !== $confirmation) {
                $erreurs[] = 'Les deux mots de passe ne correspondent pas.';
            }

            if (empty($erreurs)) {
                $id = Utilisateur::creer($nom, $prenom, $email, $motDePasse);

                // On connecte directement le nouvel utilisateur
                session_regenerate_id(true);
                $_SESSION['utilisateur'] = ['id' => $id, 'prenom' => $prenom, 'nom' => $nom];

                $this->flash('Bienvenue sur ShareWay, ' . $prenom . ' !');
                $this->redirect('accueil');
            }
        }

        $this->render('auth/inscription', ['erreurs' => $erreurs, 'valeurs' => $valeurs]);
    }

    public function connexion(): void
    {
        $erreur = '';
        $email  = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email      = trim($_POST['email'] ?? '');
            $motDePasse = $_POST['mot_de_passe'] ?? '';

            $utilisateur = Utilisateur::trouverParEmail($email);

            // password_verify compare le mot de passe tapé avec le hash stocké
            if ($utilisateur !== null && password_verify($motDePasse, $utilisateur['mot_de_passe'])) {
                session_regenerate_id(true); // sécurité : nouvel identifiant de session
                $_SESSION['utilisateur'] = [
                    'id'     => (int) $utilisateur['id'],
                    'prenom' => $utilisateur['prenom'],
                    'nom'    => $utilisateur['nom'],
                ];

                $this->flash('Bonjour ' . $utilisateur['prenom'] . ' !');
                $this->redirect('accueil');
            }

            // Message volontairement vague : on ne dit pas si c'est l'email ou le mot de passe
            $erreur = 'Email ou mot de passe incorrect.';
        }

        $this->render('auth/connexion', ['erreur' => $erreur, 'email' => $email]);
    }

    public function deconnexion(): void
    {
        $_SESSION = [];
        session_destroy();

        session_start(); // nouvelle session vide, juste pour le message
        $this->flash('Vous êtes déconnecté.');
        $this->redirect('accueil');
    }
}
