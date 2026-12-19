<?php
// API d'authentification : qui suis-je, inscription, connexion, déconnexion

class AuthApi extends ApiController
{
    // GET auth/moi : l'utilisateur connecté, ou null
    public function moi(): void
    {
        $this->json(['utilisateur' => $_SESSION['utilisateur'] ?? null]);
    }

    // POST auth/inscription
    public function inscription(): void
    {
        $d = $this->corps();
        $nom        = trim($d['nom'] ?? '');
        $prenom     = trim($d['prenom'] ?? '');
        $email      = trim($d['email'] ?? '');
        $telephone  = trim($d['telephone'] ?? '');
        $motDePasse = (string) ($d['mot_de_passe'] ?? '');

        $erreurs = [];
        if ($nom === '' || $prenom === '') {
            $erreurs[] = 'Le nom et le prénom sont obligatoires.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erreurs[] = "L'adresse email n'est pas valide.";
        } elseif (Utilisateur::trouverParEmail($email) !== null) {
            $erreurs[] = 'Cette adresse email est déjà utilisée.';
        }
        if (strlen($motDePasse) < 6) {
            $erreurs[] = 'Le mot de passe doit faire au moins 6 caractères.';
        }
        if ($telephone !== '' && !preg_match('/^\+?[0-9 .-]{8,20}$/', $telephone)) {
            $erreurs[] = "Le numéro de téléphone n'est pas valide.";
        }
        if ($erreurs) {
            $this->json(['erreur' => $erreurs[0], 'erreurs' => $erreurs], 422);
        }

        $id = Utilisateur::creer($nom, $prenom, $email, $motDePasse, $telephone);
        $this->ouvrirSession($id, $prenom, $nom);
        $this->json(['utilisateur' => $_SESSION['utilisateur']], 201);
    }

    // POST auth/connexion
    public function connexion(): void
    {
        $d = $this->corps();
        $utilisateur = Utilisateur::trouverParEmail(trim($d['email'] ?? ''));

        if ($utilisateur === null || !password_verify((string) ($d['mot_de_passe'] ?? ''), $utilisateur['mot_de_passe'])) {
            // Message volontairement vague : on ne dit pas si l'email existe
            $this->erreur('Email ou mot de passe incorrect.', 401);
        }

        $this->ouvrirSession((int) $utilisateur['id'], $utilisateur['prenom'], $utilisateur['nom']);
        $this->json(['utilisateur' => $_SESSION['utilisateur']]);
    }

    // POST auth/deconnexion
    public function deconnexion(): void
    {
        $_SESSION = [];
        session_destroy();
        $this->json(['ok' => true]);
    }

    private function ouvrirSession(int $id, string $prenom, string $nom): void
    {
        session_regenerate_id(true); // nouvel identifiant de session : protège contre le vol de session
        $_SESSION['utilisateur'] = ['id' => $id, 'prenom' => $prenom, 'nom' => $nom];
    }
}
