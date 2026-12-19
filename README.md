# ShareWay v2 — covoiturage avec React et IA

ShareWay est une plateforme de covoiturage en deux parties :

- **API PHP** (`api/`, `app/`) : une API JSON en MVC qui gère utilisateurs, trajets, réservations et appels à l'IA. Base MySQL/MariaDB.
- **Front React** (`frontend/`) : l'interface moderne, construite avec Vite, animée avec Framer Motion, avec une carte Leaflet + OpenStreetMap.

L'ancienne version en PHP classique (`public/`) fonctionne toujours.

## Fonctions IA (API Claude d'Anthropic)

| Fonction | Où | Route API |
| --- | --- | --- |
| Recherche en une phrase | Accueil, onglet « En une phrase » | `POST /ia/recherche` |
| Suggestion de prix | Proposer un trajet | `POST /ia/prix` |
| Rédaction de la description | Proposer un trajet | `POST /ia/description` |
| Assistant (chat) | Bouton « Une question ? » sur toutes les pages | `POST /ia/chat` |

La clé API reste sur le serveur (`config/config.php`) : le navigateur ne la voit jamais.

## Interface (v2.1)

- Recherche instantanée : les résultats se mettent à jour pendant la frappe (délai de 350 ms, une seule requête à la fois), avec suggestions des villes connues.
- Animations Framer Motion : arrivée de l'accueil, transitions entre pages, lignes de résultats, assistant, notifications. Elles sont désactivées si le système demande de réduire les animations (`MotionConfig reducedMotion="user"`).
- Carte du trajet : villes trouvées avec Nominatim, itinéraire, distance et durée calculés par OSRM, fond de carte OpenStreetMap. Sans connexion, la page affiche un message à la place de la carte.

## Installation

### 1. Base de données et API

1. Copier le projet dans `C:\xampp\htdocs\ShareWay` (ou un autre nom de dossier).
2. Copier `config/config.example.php` en `config/config.php`, puis le remplir :
   - `db_user` : `root`, `db_pass` : `''` avec XAMPP ;
   - `anthropic_api_key` : votre clé, créée sur https://console.anthropic.com.
3. Démarrer Apache et MySQL dans XAMPP.
4. Ouvrir `http://localhost/ShareWay/install/install.php` et lancer l'installation.
5. Vérifier l'API : `http://localhost/ShareWay/api/index.php/trajets` doit afficher du JSON.

### 2. Front React

Il faut **Node.js** (version 20 ou plus, https://nodejs.org).

```bash
cd frontend
npm install
npm run dev
```

Puis ouvrir `http://localhost:5173`.

Si le dossier ne s'appelle pas `ShareWay` (par exemple `ShareWay-main`), lancer plutôt, dans PowerShell :

```powershell
$env:SHAREWAY_DIR="ShareWay-main"; npm run dev
```

### 3. Version finale (sans Node pour la consulter)

```bash
cd frontend
npm run build
```

Le site est alors dans `frontend/dist/` : `http://localhost/ShareWay/frontend/dist/`.

## Routes de l'API

| Méthode | Route | Rôle | Connexion |
| --- | --- | --- | --- |
| GET | `/auth/moi` | Utilisateur connecté | non |
| POST | `/auth/inscription` | Créer un compte | non |
| POST | `/auth/connexion` | Se connecter | non |
| POST | `/auth/deconnexion` | Se déconnecter | non |
| GET | `/trajets?depart=&arrivee=&date=&prix_max=&places_min=` | Rechercher | non |
| GET | `/trajets/{id}` | Détails d'un trajet | non |
| POST | `/trajets` | Publier un trajet | oui |
| POST | `/trajets/{id}/reservations` | Réserver | oui |
| POST | `/reservations/{id}/annuler` | Annuler sa réservation | oui |
| GET | `/moi/trajets` | Mes trajets proposés | oui |
| GET | `/moi/reservations` | Mes réservations | oui |
| POST | `/ia/recherche`, `/ia/chat` | IA | non (limitées par session) |
| POST | `/ia/prix`, `/ia/description` | IA | oui |

## Sécurité

- Mots de passe : `password_hash()` / `password_verify()`.
- Injections SQL : requêtes préparées partout.
- XSS : React échappe automatiquement tout texte affiché.
- CSRF : les POST doivent être en JSON (un formulaire d'un autre site ne peut pas en envoyer) et le cookie de session est `SameSite=Lax` et `HttpOnly`.
- Surréservation : `UPDATE ... WHERE places_disponibles >= ?` dans une transaction.
- IA : clé côté serveur, limite d'appels par session et par heure, réponses de l'IA vérifiées (dates, prix, longueurs) avant d'être utilisées.

## Problèmes fréquents

| Message | Solution |
| --- | --- |
| « L'IA n'est pas configurée » | Ajouter `anthropic_api_key` dans `config/config.php` |
| « API Claude (HTTP 401) » | Clé API invalide |
| « Impossible de joindre l'API Claude : SSL certificate problem » | Dans `C:\xampp\php\php.ini`, mettre `curl.cainfo="C:\xampp\apache\bin\curl-ca-bundle.crt"` (si ce fichier n'existe pas, télécharger `cacert.pem` sur https://curl.se/docs/caextract.html et indiquer son chemin), puis redémarrer Apache |
| « Call to undefined function curl_init » | Dans `php.ini`, retirer le `;` devant `extension=curl`, puis redémarrer Apache |
| « Serveur injoignable » dans React | Apache n'est pas démarré, ou mauvais nom de dossier (`SHAREWAY_DIR`) |
