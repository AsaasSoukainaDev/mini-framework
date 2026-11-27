# Mini-blog : système de routage

Un `Router` qui permet de **déclarer les routes** du blog et de **diriger chaque requête** vers le bon contrôleur et la bonne méthode. Entités du blog : `Article` (principale) et `Catégorie` (classification).

Même style que l'ancien projet (`MVC_Template`) : classes globales, sans namespace, sans autoloader et sans fichier bootstrap. Chaque fichier charge ce dont il a besoin avec `require_once`. Seule la structure est nouvelle. Exigence : PHP 8.0 ou plus.

## Structure

```text
mini-blog-router/
├── public/
│   └── index.php                 ← point d'entrée unique (remplace backend/api/api.php)
├── routes.php                    ← la liste des routes du blog
├── app/
│   ├── Core/
│   │   └── Router.php            ← le système de routage (+ erreurs 404 et 405)
│   └── Controllers/
│       ├── ArticleController.php
│       └── CategorieController.php
└── tests/
    └── RouterTest.php            ← fichier autonome, 35 tests
```

## Chaîne de chargement (comme dans l'ancien projet)

```text
public/index.php  ──require_once──►  app/Core/Router.php
        └────────────require───────►  routes.php ──require_once──► app/Controllers/*.php
```

Ancien projet : `api.php` → `DisciplineController` → `DisciplineService` → ... Nouveau : `index.php` → `Router` → routes → contrôleurs (puis, plus tard, Services et DAO avec le même principe).

## Déclarer une route

```php
$router->get('/articles/{id:\d+}', [ArticleController::class, 'show']);
$router->post('/articles',         [ArticleController::class, 'store']);
```

- **Méthode HTTP** : `get()`, `post()` ou `add('PUT', ...)`.
- **Paramètre** : `{id}` accepte tout sauf `/` ; `{id:\d+}` limite aux chiffres.
- **Cible** : `[Classe::class, 'action']` ou une fonction anonyme.
- **Groupe** : `$router->group('/api', function (Router $api) { ... })` ajoute un préfixe.

Les paramètres de l'URL sont passés à l'action **par nom** (`{idCategorie}` alimente `parCategorie(int $idCategorie)`), avec conversion automatique en `int` ou `float`.

## Ce que fait le Router

1. Normalise l'URL : retire `?page=2`, le slash final et le dossier de base.
2. Parcourt les routes dans l'ordre de déclaration (la première qui correspond gagne).
3. Compare l'URL puis la méthode HTTP.
4. Extrait les paramètres, crée le contrôleur et appelle l'action.

| Situation | Résultat |
|---|---|
| URL et méthode trouvées | L'action est appelée, sa valeur est retournée |
| URL inconnue | `RouteNotFoundException` (404) |
| URL connue, mauvaise méthode | `MethodNotAllowedException` (405) + liste des méthodes autorisées |
| Action inexistante, argument sans paramètre de route | `LogicException` |

Par défaut le routeur crée les contrôleurs avec `new $classe()`. Pour leur injecter un Service : `new Router(fn(string $classe): object => new $classe($service))`.

## Routes du blog

| Méthode | URL | Action |
|---|---|---|
| GET | `/` et `/articles` | `ArticleController::index` |
| GET | `/articles/create` | `ArticleController::create` |
| POST | `/articles` | `ArticleController::store` |
| GET | `/articles/{id}` | `ArticleController::show` |
| GET | `/articles/{id}/edit` | `ArticleController::edit` |
| POST | `/articles/{id}/update` | `ArticleController::update` |
| POST | `/articles/{id}/delete` | `ArticleController::delete` |
| GET | `/categories` | `CategorieController::index` |
| GET | `/categories/{id}` | `CategorieController::show` |
| POST | `/categories` | `CategorieController::store` |
| GET | `/categories/{idCategorie}/articles` | `ArticleController::parCategorie` |
| GET | `/api/articles`, `/api/articles/{id}` | fonctions anonymes (JSON) |

Les mises à jour et suppressions passent par `POST` : un formulaire HTML ne sait envoyer que GET et POST.

## Tester

### Tests automatiques

```bash
php tests/RouterTest.php
```

35 tests en 7 sections : routes du blog, normalisation de l'URL, paramètres, groupe `/api`, erreurs 404 et 405, ordre/dossier de base/injection, erreurs de configuration. Sortie attendue (extrait) :

```text
=== 1. Requêtes du blog dirigées vers le bon contrôleur et la bonne méthode ===
[OK]   GET / -> ArticleController::index
[OK]   GET /articles/3 -> ArticleController::show(3)
...
Résumé : 35 réussi(s), 0 échec(s)
```

### Serveur local et curl

```bash
php -S localhost:8000 -t public public/index.php
```

```bash
curl -i localhost:8000/articles/3             # attendu : 200, ArticleController::show(3)
curl -i localhost:8000/articles/create        # attendu : 200, ArticleController::create
curl -i -X POST localhost:8000/articles       # attendu : 200, ArticleController::store
curl -i localhost:8000/categories/2/articles  # attendu : 200, ArticleController::parCategorie(2)
curl -i localhost:8000/api/articles/7         # attendu : 200, {"ressource":"article","id":7}
curl -i localhost:8000/articles/abc           # attendu : 404
curl -i -X POST localhost:8000/articles/3     # attendu : 405, en-tête Allow: GET
```

Sous PowerShell, utilisez `curl.exe`.

### Avec XAMPP ou Laragon

Placez le dossier dans `htdocs` (ou `www`). Pour que toute URL arrive sur `index.php`, créez `public/.htaccess` (avec `mod_rewrite` actif et `AllowOverride All`) :

```apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^ index.php [L]
```

Ouvrez ensuite `http://localhost/mini-blog-router/public/articles/3`. Le dossier de base est détecté automatiquement par `public/index.php`.

## Étapes suivantes

- Remplacer les textes des contrôleurs par : appel au Service, puis `View::render(...)`.
- Écrire les entités et DAO `Article` et `Categorie`, chargés avec `require_once` comme dans l'ancien projet.
