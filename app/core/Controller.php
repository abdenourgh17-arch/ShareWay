<?php
// Contrôleur de base : les autres contrôleurs héritent de ces méthodes

class Controller
{
    // Affiche une vue entourée de l'en-tête et du pied de page
    protected function render(string $vue, array $donnees = []): void
    {
        extract($donnees); // ['trajets' => ...] devient la variable $trajets

        require __DIR__ . '/../views/layout/header.php';
        require __DIR__ . '/../views/' . $vue . '.php';
        require __DIR__ . '/../views/layout/footer.php';
    }

    // Envoie l'utilisateur vers une autre page
    protected function redirect(string $page): void
    {
        header('Location: index.php?page=' . $page);
        exit;
    }

    // Bloque la page si l'utilisateur n'est pas connecté
    protected function exigerConnexion(): void
    {
        if (empty($_SESSION['utilisateur'])) {
            $_SESSION['flash'] = 'Vous devez être connecté pour accéder à cette page.';
            $this->redirect('connexion');
        }
    }

    // Message affiché une seule fois sur la page suivante
    protected function flash(string $message): void
    {
        $_SESSION['flash'] = $message;
    }
}

// Petite fonction pour afficher du texte sans risque (protection XSS)
function e(?string $texte): string
{
    return htmlspecialchars($texte ?? '', ENT_QUOTES, 'UTF-8');
}
