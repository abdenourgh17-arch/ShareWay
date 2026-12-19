# ShareWay — Guide de révision pour la soutenance

Ce guide explique les notions importantes du code. Pour chacune, il donne la question que le prof risque de poser et une réponse simple à savoir dire avec tes mots.

> Conseil : ouvre chaque fichier cité à côté de ce guide (clic sur le lien) et suis le code des yeux.

---

## 1. L'architecture : MVC

Le projet est découpé en **3 couches** :

| Couche | Dossier | Rôle |
|---|---|---|
| **M**odèle | `app/models/` | Parle à la base de données (requêtes SQL) |
| **V**ue | `app/views/` | Affiche le HTML, sans logique métier |
| **C**ontrôleur | `app/controllers/` | Reçoit la demande, vérifie, appelle le modèle, choisit la vue |

**Exemple concret, la recherche d'un trajet :**
1. Le navigateur demande `index.php?depart=Paris`.
2. [index.php](../public/index.php) appelle `TrajetController->accueil()`.
3. Le contrôleur lit `$_GET['depart']` et appelle `Trajet::rechercher(...)` (le modèle).
4. Le modèle fait la requête SQL et renvoie un tableau de trajets.
5. Le contrôleur passe ce tableau à la vue `trajets/liste.php`, qui affiche les cartes.

**❓ Question probable : « Pourquoi MVC ? »**
> Pour séparer les responsabilités. Si je change le design, je ne touche que les vues. Si je change la base, je ne touche que les modèles. Le code est plus lisible, plus facile à tester et à faire évoluer, et on peut travailler à plusieurs sans se marcher dessus.

---

## 2. Le point d'entrée unique (front controller) et le routeur

Toutes les pages passent par **un seul fichier** : [public/index.php](../public/index.php).
Le paramètre `?page=...` de l'URL dit quelle page afficher, et un `switch` appelle la bonne méthode du bon contrôleur (ligne 27).

```php
$page = $_GET['page'] ?? 'accueil';   // ?? = valeur par défaut si absent
switch ($page) {
    case 'trajet': (new TrajetController())->details(); break;
    ...
    default: http_response_code(404); // page inconnue
}
```

**Pourquoi seul `public/` est accessible ?** Les dossiers `app/`, `config/` et `database/` contiennent le code et les mots de passe. On ne veut pas qu'un visiteur puisse les ouvrir dans son navigateur.

**❓ « Que fait l'opérateur `??` ? »**
> C'est l'opérateur de fusion null : si `$_GET['page']` n'existe pas, on prend `'accueil'`, sans provoquer d'erreur.

**❓ « Où est le Router ? » (le fichier `notes/structure.txt` en parle)**
> Il n'y a pas de classe Router séparée : le routage est fait par le `switch` dans `index.php`. C'est suffisant pour 8 pages. Pour un projet plus gros, on en ferait une classe à part.

---

## 3. Le contrôleur de base et l'héritage

[app/core/Controller.php](../app/core/Controller.php) contient les méthodes communes. Tous les contrôleurs en héritent (`class TrajetController extends Controller`).

| Méthode | Ce qu'elle fait |
|---|---|
| `render($vue, $donnees)` | Inclut header + vue + footer |
| `redirect($page)` | Envoie le navigateur vers une autre page, puis `exit` |
| `exigerConnexion()` | Redirige vers la connexion si personne n'est connecté |
| `flash($message)` | Stocke un message affiché une seule fois |

**`extract($donnees)` (ligne 9)** transforme `['trajets' => [...]]` en une variable `$trajets` utilisable dans la vue.

**❓ « Pourquoi `exit` après `header('Location: ...')` ? »**
> `header()` dit seulement au navigateur d'aller ailleurs ; le script PHP, lui, continue. Sans `exit`, le code suivant s'exécuterait quand même, ce qui peut être une faille (par exemple afficher une page protégée).

**❓ « C'est quoi `protected` ? »**
> La méthode est utilisable dans la classe et dans ses classes filles (les contrôleurs), mais pas de l'extérieur.

---

## 4. La connexion à la base : PDO et le Singleton

[app/core/Database.php](../app/core/Database.php) crée **une seule connexion** et la réutilise : c'est le patron de conception **Singleton**, avec une propriété `static`.

```php
if (self::$pdo === null) {   // seulement la première fois
    self::$pdo = new PDO(...);
}
return self::$pdo;
```

Les options importantes :
- `ERRMODE_EXCEPTION` : une erreur SQL lance une exception au lieu de passer inaperçue.
- `FETCH_ASSOC` : les lignes arrivent sous forme `['prenom' => 'Lucas', ...]`.

**❓ « Pourquoi PDO plutôt que mysqli ? »**
> PDO fonctionne avec plusieurs bases de données (MySQL, PostgreSQL, SQLite…) et gère bien les requêtes préparées.

**❓ « Pourquoi une seule connexion ? »**
> Ouvrir une connexion coûte du temps. Une seule par page suffit, et c'est indispensable pour les transactions : tout doit passer par la même connexion.

---

## 5. ⭐ Sécurité 1 : les requêtes préparées (injection SQL)

**C'est LA question classique.** Toutes les requêtes utilisent `prepare()` + `execute()` avec des `?`, par exemple dans [Trajet.php](../app/models/Trajet.php) ligne 32.

```php
$requete = $pdo->prepare('SELECT * FROM utilisateurs WHERE email = ?');
$requete->execute([$email]);
```

**❓ « C'est quoi une injection SQL, et comment tu t'en protèges ? »**
> Si on colle directement la saisie de l'utilisateur dans la requête, il peut taper du SQL, par exemple `' OR 1=1 --`, et modifier la requête pour voler ou supprimer des données. Avec une requête préparée, la requête et les valeurs sont envoyées **séparément** : la valeur est toujours traitée comme du texte, jamais comme du code SQL.

**Remarque sur la recherche :** les filtres sont ajoutés seulement si le champ est rempli (`$sql .= ' AND ...'`), mais les valeurs passent toujours par `?`. C'est sécurisé.

---

## 6. ⭐ Sécurité 2 : les mots de passe

[Utilisateur.php](../app/models/Utilisateur.php) ligne 25 :

```php
password_hash($motDePasse, PASSWORD_DEFAULT)   // à l'inscription
password_verify($motDePasse, $hashStocke)      // à la connexion
```

**❓ « Comment sont stockés les mots de passe ? »**
> Jamais en clair : on stocke un **hash**, une empreinte à sens unique, avec l'algorithme bcrypt et un **sel** aléatoire ajouté automatiquement. Même si la base est volée, on ne peut pas retrouver les mots de passe. C'est pour ça que la colonne fait `VARCHAR(255)`.

**❓ « Pourquoi pas MD5 ou SHA1 ? »**
> Ils sont trop rapides : un attaquant peut tester des milliards de mots de passe par seconde. bcrypt est volontairement lent, et le sel empêche d'utiliser des tables précalculées.

**❓ « Pourquoi le message "Email ou mot de passe incorrect" est-il vague ? »** ([AuthController.php](../app/controllers/AuthController.php))
> Pour ne pas dire à un attaquant si l'email existe sur le site.

---

## 7. ⭐ Sécurité 3 : la faille XSS et la fonction `e()`

Dans les vues, tout ce qui vient de l'utilisateur est affiché avec `e(...)`, définie dans [Controller.php](../app/core/Controller.php) ligne 42 :

```php
function e(?string $texte): string {
    return htmlspecialchars($texte ?? '', ENT_QUOTES, 'UTF-8');
}
```

**❓ « C'est quoi une faille XSS ? »**
> Si un utilisateur écrit `<script>...</script>` dans la description d'un trajet et qu'on l'affiche tel quel, le script s'exécute chez tous les visiteurs, par exemple pour voler leur session. `htmlspecialchars` transforme `<` en `&lt;`, etc. : le navigateur affiche le texte au lieu de l'exécuter.

**❓ « Pourquoi `(int)` à certains endroits au lieu de `e()` ? »**
> Un nombre converti avec `(int)` ne peut contenir aucun code, c'est déjà sûr.

---

## 8. ⭐ Sécurité 4 : les sessions

- `session_start()` dans [index.php](../public/index.php) ligne 7 : permet de se souvenir de l'utilisateur entre les pages, grâce à un cookie qui contient un identifiant.
- L'utilisateur connecté est stocké dans `$_SESSION['utilisateur']` (id, prénom, nom). **Jamais le mot de passe.**
- `session_regenerate_id(true)` à la connexion et à l'inscription.

**❓ « Pourquoi `session_regenerate_id` ? »**
> Contre la **fixation de session** : un attaquant pourrait imposer un identifiant de session à la victime avant qu'elle se connecte. En changeant l'identifiant au moment de la connexion, l'ancien ne sert plus à rien.

**❓ « Comment fonctionne la déconnexion ? »**
> On vide `$_SESSION`, on détruit la session avec `session_destroy()`, puis on en recrée une vide juste pour afficher le message « Vous êtes déconnecté ».

---

## 9. ⭐ La réservation : transaction et accès concurrent

C'est la partie la plus technique : [TrajetController::reserver()](../app/controllers/TrajetController.php) (lignes 116 à 126) et [Trajet::retirerPlaces()](../app/models/Trajet.php) (lignes 75 à 88).

**Étapes :**
1. Vérifications : connecté ? méthode POST ? le trajet existe ? ce n'est pas mon trajet ? pas déjà réservé ?
2. `beginTransaction()`
3. Retirer les places avec une requête qui **vérifie et modifie en une seule fois** :
   ```sql
   UPDATE trajets SET places_disponibles = places_disponibles - ?
   WHERE id = ? AND statut = 'ouvert' AND places_disponibles >= ?
   ```
4. Si `rowCount() === 0` (aucune ligne modifiée) → pas assez de places → `rollBack()`.
5. Sinon, on crée la réservation et on fait `commit()`.
6. S'il ne reste plus de places, le statut passe à `complet`.

**❓ « C'est quoi une transaction ? »**
> Un groupe de requêtes qui réussissent **toutes ensemble ou pas du tout**. Ici, on ne veut pas retirer des places sans créer la réservation, ni l'inverse. `commit` valide, `rollBack` annule tout.

**❓ « Que se passe-t-il si deux personnes réservent la dernière place en même temps ? »**
> La condition `places_disponibles >= ?` est dans le `UPDATE` lui-même, et MySQL exécute cette ligne de façon atomique. Le premier `UPDATE` passe, le second ne trouve plus assez de places, modifie 0 ligne, et on annule. Si on avait d'abord fait un `SELECT` pour vérifier puis un `UPDATE`, les deux personnes auraient pu passer entre les deux.

**❓ « Pourquoi `==` et pas `===` pour comparer `conducteur_id` ? »**
> PDO renvoie les nombres de la base sous forme de texte (`"1"`), alors que l'id en session est un entier (`1`). `===` dirait qu'ils sont différents. (Une version plus propre : `(int) $trajet['conducteur_id'] === $passagerId`.)

---

## 10. Les formulaires : GET, POST, validation

- **Recherche → `GET`** : les filtres apparaissent dans l'URL, on peut la partager ou l'ajouter aux favoris, et ça ne modifie rien.
- **Inscription, connexion, proposer, réserver → `POST`** : on envoie des données ou on modifie la base, et le mot de passe ne doit pas apparaître dans l'URL.

**Double validation :**
- **Côté navigateur (HTML)** : `required`, `type="email"`, `min`, `max`. C'est confortable pour l'utilisateur, mais **contournable** (il suffit de modifier la page).
- **Côté serveur (PHP)** : dans les contrôleurs (`if ($places < 1 || $places > 8)`…). **C'est elle qui protège vraiment.**

**❓ « Pourquoi revalider en PHP alors que le HTML a déjà `required` ? »**
> Parce que n'importe qui peut envoyer une requête sans passer par le formulaire. Il ne faut jamais faire confiance aux données du client.

**❓ « Pourquoi rediriger après un formulaire réussi ? »**
> C'est le modèle **Post / Redirect / Get** : si l'utilisateur actualise la page après avoir réservé, le navigateur ne renvoie pas le formulaire, donc pas de double réservation.

**❓ « Comment le formulaire garde-t-il ce qu'on a tapé quand il y a une erreur ? »**
> Le contrôleur repasse `$_POST` à la vue sous le nom `$valeurs`, et chaque champ a `value="<?= e($valeurs['nom'] ?? '') ?>"`.

**Les messages flash :** stockés dans `$_SESSION['flash']`, affichés par [header.php](../app/views/layout/header.php), puis supprimés avec `unset` : ils n'apparaissent qu'une fois.

---

## 11. La base de données

Fichier : [database/schema.sql](../database/schema.sql). Il contient 4 tables : `utilisateurs`, `trajets`, `reservations`, `avis`.

```
utilisateurs 1 ──── n trajets        (un utilisateur conduit plusieurs trajets)
utilisateurs 1 ──── n reservations   (un utilisateur fait plusieurs réservations)
trajets      1 ──── n reservations   (un trajet a plusieurs passagers)
```

`reservations` est une **table d'association** entre utilisateurs et trajets : une relation plusieurs-à-plusieurs (n-n), avec en plus des informations propres (nombre de places, statut).

| Notion | Où | À savoir dire |
|---|---|---|
| `PRIMARY KEY AUTO_INCREMENT` | toutes les tables | identifiant unique, numéroté automatiquement |
| `FOREIGN KEY ... REFERENCES` | `conducteur_id`, `trajet_id`… | garantit qu'on ne peut pas référencer un utilisateur ou un trajet qui n'existe pas (intégrité référentielle) |
| `ON DELETE CASCADE` | clés étrangères | si on supprime un utilisateur, ses trajets et réservations sont supprimés aussi |
| `UNIQUE (trajet_id, passager_id)` | reservations | un passager ne peut réserver qu'une fois le même trajet (double protection avec le PHP) |
| `UNIQUE` sur `email` | utilisateurs | deux comptes ne peuvent pas avoir le même email |
| `CHECK` | places, prix, note | règles vérifiées par la base elle-même (MySQL 8.0.16+ / MariaDB 10.2+) |
| `ENUM` | statut | la colonne n'accepte qu'une liste de valeurs fixée |
| `INDEX idx_recherche` | trajets | accélère la recherche par villes et date |
| `DECIMAL(6,2)` | prix | nombre exact à 2 décimales (pas d'erreurs d'arrondi comme avec `FLOAT`) |
| `InnoDB` | toutes | moteur qui gère les clés étrangères **et les transactions** |
| `utf8mb4` | la base | gère tous les caractères, accents et emojis compris |

**❓ « Pourquoi stocker `places_disponibles` alors qu'on pourrait le calculer ? »**
> On pourrait faire `places_total - SUM(nb_places)` des réservations. C'est une **dénormalisation** volontaire : l'affichage est plus simple et rapide, et le `UPDATE` atomique de la réservation devient possible. En contrepartie, il faut garder la valeur à jour.

**❓ « Pourquoi une jointure (`JOIN`) dans `rechercher()` ? »**
> La table `trajets` ne contient que `conducteur_id`. Pour afficher le prénom du conducteur, on rejoint la table `utilisateurs` sur `t.conducteur_id = u.id`.

**❓ « Dans `seed.sql`, pourquoi supprimer dans cet ordre (avis, réservations, trajets, utilisateurs) ? »**
> À cause des clés étrangères : on supprime d'abord les tables « enfants » qui pointent vers les autres, sinon MySQL refuse.

---

## 12. L'installation et la configuration

- [install/install.php](../install/install.php) lit `schema.sql` puis `seed.sql`, enlève les commentaires, découpe à chaque `;` et exécute les requêtes une par une.
- [config/config.php](../config/config.php) contient les identifiants de la base. Il est dans **`.gitignore`** : il n'est jamais envoyé sur GitHub. `config.example.php` sert de modèle.

**❓ « Pourquoi `config.php` n'est pas sur GitHub ? »**
> Il contient des mots de passe, et chaque développeur a les siens. On partage seulement un modèle sans secrets.

**Mots de passe des comptes de test :** tous les comptes de `seed.sql` (`lucas@shareway.test`, `emma@shareway.test`…) ont le mot de passe `password123`.

---

## 13. Le CSS (si on te pose une question sur le design)

Fichier : [public/css/style.css](../public/css/style.css).

- **Flexbox** (`display: flex`) pour l'en-tête, la barre de recherche et les formulaires : des éléments alignés sur une ligne ou une colonne.
- **Grid** pour les cartes : `repeat(auto-fill, minmax(260px, 1fr))` met autant de colonnes que possible, d'au moins 260px. C'est **responsive** sans media query.
- `box-sizing: border-box` : la largeur d'un élément inclut son padding et sa bordure, ce qui rend les calculs plus simples.
- La balise `<meta name="viewport">` dans le header adapte l'affichage aux téléphones.
- Image de fond : `background-size: cover` + `background-attachment: fixed` (elle remplit l'écran et ne défile pas).

---

## 14. ⚠️ Les limites du projet (le prof adore « qu'est-ce que tu améliorerais ? »)

Reconnaître les limites montre que tu comprends ton code. Voici les vraies :

1. **Pas de protection CSRF.** Un site malveillant pourrait faire envoyer un formulaire (une réservation, par exemple) par un utilisateur connecté sans qu'il le sache.
   → *Amélioration :* un jeton aléatoire stocké en session et ajouté en champ caché dans chaque formulaire, vérifié à la réception.
2. **On peut réserver un trajet déjà passé** si on connaît son URL : la recherche cache les trajets passés, mais `reserver()` ne vérifie pas la date. Le statut ne passe pas non plus automatiquement à `termine`.
   → *Amélioration :* ajouter `AND date_depart > NOW()` dans le `UPDATE` de `retirerPlaces()`.
3. **Fonctionnalités prévues dans la base mais pas codées :** la table `avis`, les colonnes `telephone`, `photo`, `bio`, `adresse_depart`… Il n'y a pas non plus d'annulation de réservation ni de trajet.
4. **Les réservations sont confirmées directement** : le statut `en_attente`, prévu pour que le conducteur accepte ou refuse, n'est pas utilisé.
5. **`install.php` est accessible à tout le monde** et efface toutes les données. Il faut le supprimer ou le protéger en production.
6. **Les erreurs SQL ne sont pas attrapées** dans le site : une erreur afficherait un message technique au visiteur.
   → *Amélioration :* un `try/catch` global et une page d'erreur propre.
7. **Pas de limite au nombre d'essais de connexion** : on pourrait tester beaucoup de mots de passe (attaque par force brute).

---

## 15. Questions rapides (révision express)

| Question | Réponse courte |
|---|---|
| Différence entre `require` et `require_once` ? | `_once` n'inclut pas deux fois le même fichier (évite « classe déjà déclarée »). |
| Différence entre `include` et `require` ? | Si le fichier manque, `require` arrête le script, `include` affiche seulement un avertissement. |
| `$_GET` / `$_POST` / `$_SESSION` ? | Paramètres de l'URL / données d'un formulaire POST / données gardées côté serveur entre les pages. |
| `static` dans `Trajet::rechercher()` ? | On appelle la méthode sans créer d'objet (`new`). |
| `?array` dans une signature ? | Le type peut être `array` **ou** `null`. |
| `fetch()` vs `fetchAll()` ? | Une ligne (ou `false`) / toutes les lignes dans un tableau. |
| `lastInsertId()` ? | L'id que MySQL vient de générer avec `AUTO_INCREMENT`. |
| `trim()` ? | Enlève les espaces au début et à la fin de la saisie. |
| `strtotime()` ? | Transforme une date texte en timestamp (secondes depuis 1970), pratique pour comparer avec `time()`. |
| Pourquoi `<?= ... ?>` ? | Raccourci pour `<?php echo ... ?>`. |
| `LIKE '%Paris%'` ? | Contient « Paris » n'importe où (`%` = n'importe quels caractères). |
| Code HTTP 404 ? | « Page introuvable », renvoyé avec `http_response_code(404)`. |
| Pourquoi `htmlspecialchars` avec `ENT_QUOTES` ? | Pour échapper aussi les apostrophes et guillemets (important dans les attributs `value="..."`). |

---

**Bonne chance pour ta soutenance !** Si une partie n'est pas claire, demande à Claude de te l'expliquer avec un exemple.
