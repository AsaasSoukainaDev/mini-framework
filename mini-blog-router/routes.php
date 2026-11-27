<?php
// Les routes du blog. Ce fichier est inclus par public/index.php, qui fournit la variable $router.
// Comme dans l'ancien projet, chaque fichier charge lui-même ce dont il a besoin (require_once).
require_once __DIR__ . '/app/Controllers/ArticleController.php';
require_once __DIR__ . '/app/Controllers/CategorieController.php';

// {id:\d+} : paramètre "id" limité aux chiffres (ainsi /articles/create n'est jamais pris pour un id).

// --- Articles (entité principale) ---
$router->get('/',                          [ArticleController::class, 'index']);
$router->get('/articles',                  [ArticleController::class, 'index']);
$router->get('/articles/create',           [ArticleController::class, 'create']);
$router->post('/articles',                 [ArticleController::class, 'store']);
$router->get('/articles/{id:\d+}',         [ArticleController::class, 'show']);
$router->get('/articles/{id:\d+}/edit',    [ArticleController::class, 'edit']);
$router->post('/articles/{id:\d+}/update', [ArticleController::class, 'update']);
$router->post('/articles/{id:\d+}/delete', [ArticleController::class, 'delete']);

// --- Catégories (classification) ---
$router->get('/categories',                [CategorieController::class, 'index']);
$router->get('/categories/{id:\d+}',       [CategorieController::class, 'show']);
$router->post('/categories',               [CategorieController::class, 'store']);
$router->get('/categories/{idCategorie:\d+}/articles', [ArticleController::class, 'parCategorie']);

// --- API JSON : groupe de routes avec préfixe /api ---
$router->group('/api', function (Router $api) {
    $api->get('/articles', fn(): array => ['ressource' => 'articles']);
    $api->get('/articles/{id:\d+}', fn(int $id): array => ['ressource' => 'article', 'id' => $id]);
});
