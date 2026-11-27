<?php
// Lancer : php tests/RouterTest.php   (fichier autonome : l'outil de test est défini ici)
require_once dirname(__DIR__) . '/app/Core/Router.php';
require_once dirname(__DIR__) . '/app/Controllers/ArticleController.php';
require_once dirname(__DIR__) . '/app/Controllers/CategorieController.php';

error_reporting(E_ALL);
ini_set('display_errors', '1');

// ---------------------------------------------------------------------------
// Mini outil de test
// ---------------------------------------------------------------------------
class Mini
{
    public static int $ok = 0;
    public static int $ko = 0;

    public static function section(string $titre): void
    {
        echo "\n=== {$titre} ===\n";
    }

    public static function test(string $description, callable $test): void
    {
        try {
            $test();
            self::$ok++;
            echo "[OK]   {$description}\n";
        } catch (Throwable $e) {
            self::$ko++;
            echo "[FAIL] {$description}\n       -> " . $e->getMessage() . "\n";
        }
    }

    public static function egal($attendu, $obtenu): void
    {
        if ($attendu !== $obtenu) {
            throw new RuntimeException(
                'attendu ' . var_export($attendu, true) . ', obtenu ' . var_export($obtenu, true)
            );
        }
    }

    public static function exception(string $classe, callable $action): void
    {
        try {
            $action();
        } catch (Throwable $e) {
            if ($e instanceof $classe) {
                return;
            }
            throw new RuntimeException("exception attendue {$classe}, obtenue " . get_class($e));
        }
        throw new RuntimeException("exception attendue {$classe}, aucune exception levée");
    }
}

register_shutdown_function(function () {
    echo "\nRésumé : " . Mini::$ok . " réussi(s), " . Mini::$ko . " échec(s)\n";
    if (Mini::$ko > 0) {
        exit(1);
    }
});

// ---------------------------------------------------------------------------
// Outils du test
// ---------------------------------------------------------------------------

/** Fabrique un routeur avec les vraies routes du blog (routes.php, comme public/index.php). */
function blog(string $basePath = ''): Router
{
    $router = new Router(null, $basePath);
    require dirname(__DIR__) . '/routes.php';

    return $router;
}

/** Contrôleur de test dont la construction a besoin d'un argument (injection par le resolver). */
class FauxControleur
{
    private string $nom;

    public function __construct(string $nom)
    {
        $this->nom = $nom;
    }

    public function dire(string $mot): string
    {
        return $this->nom . ':' . $mot;
    }
}

// ---------------------------------------------------------------------------
Mini::section('1. Requêtes du blog dirigées vers le bon contrôleur et la bonne méthode');

$cas = [
    ['GET',  '/',                       'ArticleController::index'],
    ['GET',  '/articles',               'ArticleController::index'],
    ['GET',  '/articles/create',        'ArticleController::create'],
    ['POST', '/articles',               'ArticleController::store'],
    ['GET',  '/articles/3',             'ArticleController::show(3)'],
    ['GET',  '/articles/12/edit',       'ArticleController::edit(12)'],
    ['POST', '/articles/12/update',     'ArticleController::update(12)'],
    ['POST', '/articles/12/delete',     'ArticleController::delete(12)'],
    ['GET',  '/categories',             'CategorieController::index'],
    ['GET',  '/categories/2',           'CategorieController::show(2)'],
    ['POST', '/categories',             'CategorieController::store'],
    ['GET',  '/categories/2/articles',  'ArticleController::parCategorie(2)'],
];

foreach ($cas as [$methode, $uri, $attendu]) {
    Mini::test("{$methode} {$uri} -> {$attendu}", fn() => Mini::egal($attendu, blog()->dispatch($methode, $uri)));
}

// ---------------------------------------------------------------------------
Mini::section("2. Normalisation de l'URL");

Mini::test('la requête (?page=2) est ignorée : GET /articles/3?page=2 -> show(3)', function () {
    Mini::egal('ArticleController::show(3)', blog()->dispatch('GET', '/articles/3?page=2'));
});

Mini::test('le slash final est ignoré : GET /articles/ -> index', function () {
    Mini::egal('ArticleController::index', blog()->dispatch('GET', '/articles/'));
});

Mini::test('la méthode HTTP est insensible à la casse : get /articles/3', function () {
    Mini::egal('ArticleController::show(3)', blog()->dispatch('get', '/articles/3'));
});

Mini::test("« create » n'est jamais pris pour un identifiant", function () {
    Mini::egal('ArticleController::create', blog()->dispatch('GET', '/articles/create'));
});

// ---------------------------------------------------------------------------
Mini::section('3. Paramètres de route');

Mini::test('match() expose les paramètres sous forme de texte', function () {
    $route = blog()->match('GET', '/categories/5/articles');

    Mini::egal(['idCategorie' => '5'], $route['params']);
    Mini::egal('/categories/{idCategorie:\d+}/articles', $route['path']);
});

Mini::test('un paramètre typé int est converti en entier', function () {
    $routeur = new Router();
    $routeur->get('/x/{id}', fn(int $id): string => gettype($id));

    Mini::egal('integer', $routeur->dispatch('GET', '/x/42'));
});

Mini::test("un argument absent de l'URL reçoit sa valeur par défaut", function () {
    $routeur = new Router();
    $routeur->get('/d/{id}', fn(int $id, string $format = 'html'): string => "{$id}.{$format}");

    Mini::egal('5.html', $routeur->dispatch('GET', '/d/5'));
});

Mini::test('les paramètres sont décodés (%C3%A9t%C3%A9 -> été)', function () {
    $routeur = new Router();
    $routeur->get('/recherche/{terme}', fn(string $terme): string => $terme);

    Mini::egal('été', $routeur->dispatch('GET', '/recherche/%C3%A9t%C3%A9'));
});

// ---------------------------------------------------------------------------
Mini::section('4. Groupe de routes et fonctions anonymes (API JSON)');

Mini::test('GET /api/articles -> préfixe /api appliqué par group()', function () {
    Mini::egal(['ressource' => 'articles'], blog()->dispatch('GET', '/api/articles'));
});

Mini::test('GET /api/articles/7 -> paramètre id converti en entier', function () {
    Mini::egal(['ressource' => 'article', 'id' => 7], blog()->dispatch('GET', '/api/articles/7'));
});

// ---------------------------------------------------------------------------
Mini::section('5. Erreurs 404 et 405');

Mini::test("GET /articles/abc -> 404 (l'identifiant doit être numérique)", function () {
    Mini::exception(RouteNotFoundException::class, fn() => blog()->dispatch('GET', '/articles/abc'));
});

Mini::test('GET /inconnu -> 404', function () {
    try {
        blog()->dispatch('GET', '/inconnu');
    } catch (RouteNotFoundException $e) {
        Mini::egal(404, $e->getCode());
        return;
    }
    throw new RuntimeException('exception attendue');
});

Mini::test('POST /articles/3 -> 405, méthode autorisée : GET', function () {
    try {
        blog()->dispatch('POST', '/articles/3');
    } catch (MethodNotAllowedException $e) {
        Mini::egal(405, $e->getCode());
        Mini::egal(['GET'], $e->getAutorisees());
        return;
    }
    throw new RuntimeException('exception attendue');
});

Mini::test('GET /articles/3/delete -> 405, méthode autorisée : POST', function () {
    try {
        blog()->dispatch('GET', '/articles/3/delete');
    } catch (MethodNotAllowedException $e) {
        Mini::egal(['POST'], $e->getAutorisees());
        return;
    }
    throw new RuntimeException('exception attendue');
});

Mini::test('PUT /articles -> 405, méthodes autorisées : GET, POST', function () {
    try {
        blog()->dispatch('PUT', '/articles');
    } catch (MethodNotAllowedException $e) {
        Mini::egal(['GET', 'POST'], $e->getAutorisees());
        return;
    }
    throw new RuntimeException('exception attendue');
});

// ---------------------------------------------------------------------------
Mini::section('6. Ordre de déclaration, dossier de base, injection');

Mini::test('sans contrainte, la première route déclarée gagne', function () {
    $routeur = new Router();
    $routeur->get('/articles/create', [ArticleController::class, 'create']);
    $routeur->get('/articles/{id}', [ArticleController::class, 'show']);

    Mini::egal('ArticleController::create', $routeur->dispatch('GET', '/articles/create'));
    Mini::egal('ArticleController::show(0)', $routeur->dispatch('GET', '/articles/0'));
});

Mini::test('dossier de base : /mini-blog/public/articles/3 -> show(3)', function () {
    $routeur = blog('/mini-blog/public');

    Mini::egal('ArticleController::show(3)', $routeur->dispatch('GET', '/mini-blog/public/articles/3'));
    Mini::egal('ArticleController::index', $routeur->dispatch('GET', '/mini-blog/public'));
});

Mini::test("dossier de base : /blogger n'est pas confondu avec /blog", function () {
    $routeur = new Router(null, '/blog');
    $routeur->get('/', fn(): string => 'accueil');

    Mini::egal('accueil', $routeur->dispatch('GET', '/blog'));
    Mini::exception(RouteNotFoundException::class, fn() => $routeur->dispatch('GET', '/blogger'));
});

Mini::test('le resolver construit le contrôleur (injection de dépendance)', function () {
    $routeur = new Router(fn(string $classe): object => new $classe('injecté'));
    $routeur->get('/dire/{mot}', [FauxControleur::class, 'dire']);

    Mini::egal('injecté:bonjour', $routeur->dispatch('GET', '/dire/bonjour'));
});

// ---------------------------------------------------------------------------
Mini::section('7. Erreurs de configuration');

Mini::test('action inexistante -> LogicException', function () {
    $routeur = new Router();
    $routeur->get('/x', [ArticleController::class, 'inexistante']);

    Mini::exception(LogicException::class, fn() => $routeur->dispatch('GET', '/x'));
});

Mini::test('argument sans paramètre de route correspondant -> LogicException', function () {
    $routeur = new Router();
    $routeur->get('/x/{id}', fn(int $autre): string => 'jamais');

    Mini::exception(LogicException::class, fn() => $routeur->dispatch('GET', '/x/1'));
});

Mini::test('handler invalide à la déclaration -> InvalidArgumentException', function () {
    $routeur = new Router();

    Mini::exception(InvalidArgumentException::class, fn() => $routeur->get('/x', ['seulement-un-element']));
});

Mini::test('blog() déclare bien 14 routes', function () {
    Mini::egal(14, count(blog()->routes()));
});
