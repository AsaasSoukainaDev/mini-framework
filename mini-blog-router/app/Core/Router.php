<?php
// Aucune dépendance : ce fichier n'a pas besoin d'autre require_once.

/** Aucune route ne correspond à l'URL : réponse HTTP 404. */
class RouteNotFoundException extends RuntimeException
{
    public function __construct(string $methode, string $chemin)
    {
        parent::__construct("Aucune route pour {$methode} {$chemin}", 404);
    }
}

/** L'URL existe, mais pas pour cette méthode HTTP : réponse HTTP 405. */
class MethodNotAllowedException extends RuntimeException
{
    private array $autorisees;

    public function __construct(array $autorisees, string $methode, string $chemin)
    {
        $this->autorisees = $autorisees;

        parent::__construct(
            "Méthode {$methode} non autorisée pour {$chemin} (autorisées : " . implode(', ', $autorisees) . ')',
            405
        );
    }

    public function getAutorisees(): array
    {
        return $this->autorisees;
    }
}

/**
 * Router : associe (méthode HTTP + URL) à un contrôleur et une action.
 *
 * Déclaration :
 *   $router->get('/articles/{id:\d+}', [ArticleController::class, 'show']);
 *
 * Responsabilités : trouver la route, extraire les paramètres, appeler l'action.
 * Il ne contient aucune logique métier et ne produit aucun HTML.
 */
class Router
{
    private array $routes = [];
    private string $prefix = '';
    private string $basePath;
    private Closure $resolver;

    /**
     * @param Closure|null $resolver fabrique les contrôleurs : fn(string $classe): object
     *                               (par défaut : new $classe())
     * @param string       $basePath dossier de l'application dans l'URL (ex. /mini-blog/public)
     */
    public function __construct(?Closure $resolver = null, string $basePath = '')
    {
        $this->resolver = $resolver ?? static fn(string $classe): object => new $classe();
        $this->basePath = rtrim($basePath, '/');
    }

    // ------------------------------------------------------------------
    // Déclaration des routes
    // ------------------------------------------------------------------

    public function get(string $path, array|Closure $handler): self
    {
        return $this->add('GET', $path, $handler);
    }

    public function post(string $path, array|Closure $handler): self
    {
        return $this->add('POST', $path, $handler);
    }

    public function add(string $method, string $path, array|Closure $handler): self
    {
        if (is_array($handler)
            && (count($handler) !== 2 || !is_string($handler[0] ?? null) || !is_string($handler[1] ?? null))
        ) {
            throw new InvalidArgumentException("Le handler doit être [Classe::class, 'action'] ou une fonction");
        }

        $complet = $this->normaliser($this->prefix . '/' . $path);
        [$regex, $noms] = $this->compiler($complet);

        $this->routes[] = [
            'method'  => strtoupper($method),
            'path'    => $complet,
            'regex'   => $regex,
            'noms'    => $noms,
            'handler' => $handler,
        ];

        return $this;
    }

    /** Regroupe des routes sous un préfixe commun (ex. /api). */
    public function group(string $prefix, Closure $declaration): void
    {
        $ancien = $this->prefix;
        $this->prefix = $ancien . '/' . trim($prefix, '/');

        $declaration($this);

        $this->prefix = $ancien;
    }

    /** Liste des routes déclarées : [['method' => ..., 'path' => ..., 'handler' => ...], ...] */
    public function routes(): array
    {
        return array_map(static function (array $route): array {
            $handler = $route['handler'];

            return [
                'method'  => $route['method'],
                'path'    => $route['path'],
                'handler' => is_array($handler) ? $handler[0] . '::' . $handler[1] : 'Closure',
            ];
        }, $this->routes);
    }

    // ------------------------------------------------------------------
    // Recherche et exécution
    // ------------------------------------------------------------------

    /**
     * Trouve la route correspondante et retourne ['handler' => ..., 'params' => ..., 'path' => ...].
     *
     * @throws RouteNotFoundException     si aucune URL ne correspond (404)
     * @throws MethodNotAllowedException  si l'URL existe avec d'autres méthodes (405)
     */
    public function match(string $method, string $uri): array
    {
        $methode = strtoupper($method);
        $chemin  = $this->cheminDepuis($uri);

        $autorisees = [];

        foreach ($this->routes as $route) {
            if (preg_match($route['regex'], $chemin, $trouve) !== 1) {
                continue;
            }

            if ($route['method'] !== $methode) {
                $autorisees[] = $route['method'];
                continue;
            }

            $params = [];
            foreach ($route['noms'] as $nom) {
                $params[$nom] = rawurldecode($trouve[$nom]);
            }

            return ['handler' => $route['handler'], 'params' => $params, 'path' => $route['path']];
        }

        if ($autorisees !== []) {
            throw new MethodNotAllowedException(array_values(array_unique($autorisees)), $methode, $chemin);
        }

        throw new RouteNotFoundException($methode, $chemin);
    }

    /** Trouve la route puis appelle le contrôleur (ou la fonction) et retourne son résultat. */
    public function dispatch(string $method, string $uri)
    {
        $route = $this->match($method, $uri);

        return $this->appeler($route['handler'], $route['params']);
    }

    // ------------------------------------------------------------------
    // Internes
    // ------------------------------------------------------------------

    private function appeler(array|Closure $handler, array $params)
    {
        if ($handler instanceof Closure) {
            $reflexion = new ReflectionFunction($handler);

            return $reflexion->invokeArgs($this->arguments($reflexion, $params));
        }

        [$classe, $action] = $handler;
        $controleur = ($this->resolver)($classe);

        if (!method_exists($controleur, $action)) {
            throw new LogicException("Action {$classe}::{$action}() introuvable");
        }

        $reflexion = new ReflectionMethod($controleur, $action);

        return $reflexion->invokeArgs($controleur, $this->arguments($reflexion, $params));
    }

    /** Associe les paramètres de l'URL aux arguments de l'action, par nom, avec conversion int/float. */
    private function arguments(ReflectionFunctionAbstract $reflexion, array $params): array
    {
        $arguments = [];

        foreach ($reflexion->getParameters() as $parametre) {
            $nom = $parametre->getName();

            if (array_key_exists($nom, $params)) {
                $valeur = $params[$nom];
                $type   = $parametre->getType();

                if ($type instanceof ReflectionNamedType && $type->isBuiltin()) {
                    $valeur = match ($type->getName()) {
                        'int'   => (int) $valeur,
                        'float' => (float) $valeur,
                        default => $valeur,
                    };
                }

                $arguments[] = $valeur;
            } elseif ($parametre->isDefaultValueAvailable()) {
                $arguments[] = $parametre->getDefaultValue();
            } else {
                throw new LogicException("Paramètre « {$nom} » absent de la route");
            }
        }

        return $arguments;
    }

    /** Retire la requête (?a=b) et le dossier de base, puis normalise. */
    private function cheminDepuis(string $uri): string
    {
        $chemin = parse_url($uri, PHP_URL_PATH);
        $chemin = $this->normaliser(is_string($chemin) ? $chemin : '/');

        if ($this->basePath !== ''
            && ($chemin === $this->basePath || str_starts_with($chemin, $this->basePath . '/'))
        ) {
            $chemin = $this->normaliser(substr($chemin, strlen($this->basePath)));
        }

        return $chemin;
    }

    /** "/articles/" -> "/articles" ; "//a///b" -> "/a/b" ; "" -> "/" */
    private function normaliser(string $chemin): string
    {
        $chemin = (string) preg_replace('#/+#', '/', '/' . $chemin);

        return $chemin === '/' ? '/' : rtrim($chemin, '/');
    }

    /** Transforme "/articles/{id:\d+}" en [expression régulière, noms des paramètres]. */
    private function compiler(string $chemin): array
    {
        $noms     = [];
        $segments = [];

        foreach (explode('/', trim($chemin, '/')) as $segment) {
            if (preg_match('/^\{(\w+)(?::(.+))?\}$/', $segment, $m) === 1) {
                $noms[]     = $m[1];
                $segments[] = '(?P<' . $m[1] . '>' . ($m[2] ?? '[^/]+') . ')';
            } else {
                $segments[] = preg_quote($segment, '#');
            }
        }

        return ['#^/' . implode('/', $segments) . '$#', $noms];
    }
}
