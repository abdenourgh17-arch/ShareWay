<?php
// Contrôleur de base : les autres contrôleurs héritent de ces méthodes

class Controller
{
    // Affiche une vue entourée de l'en-tête et du pied de page
    protected function render(string $vue, array $donnees = []): void
    {
        extract($donnees); // ['trajets' => ...] devient la variable $trajets

        require __DIR__ . '/../views/layout/header.php'; // en-tête commun (menu)
        require __DIR__ . '/../views/' . $vue . '.php';  // contenu propre à la page
        require __DIR__ . '/../views/layout/footer.php'; // pied de page commun
    }

    // Envoie l'utilisateur vers une autre page
    protected function redirect(string $page): void
    {
        header('Location: index.php?page=' . $page); // demande au navigateur d'aller ailleurs
        exit;                                         // arrête le script tout de suite
    }

    // Bloque la page si l'utilisateur n'est pas connecté
    protected function exigerConnexion(): void
    {
        if (empty($_SESSION['utilisateur'])) {                                          // personne n'est connecté
            $_SESSION['flash'] = 'Vous devez être connecté pour accéder à cette page.'; // message à afficher
            $this->redirect('connexion');                                               // envoi vers la connexion
        }
    }

    // Message affiché une seule fois sur la page suivante
    protected function flash(string $message): void
    {
        $_SESSION['flash'] = $message; // stocké en session, effacé après affichage
    }
}

// Petite fonction pour afficher du texte sans risque (protection XSS)
function e(?string $texte): string
{
    return htmlspecialchars($texte ?? '', ENT_QUOTES, 'UTF-8'); // transforme < > " ' & en texte inoffensif
}
