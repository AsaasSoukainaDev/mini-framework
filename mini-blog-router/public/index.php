<?php
// Point d'entrée unique (remplace backend/api/api.php de l'ancien projet).
require_once dirname(__DIR__) . '/app/Core/Router.php';

// Dossier de l'application dans l'URL (vide si le serveur pointe sur public/).
$base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');

$router = new Router(null, $base);
require dirname(__DIR__) . '/routes.php';

try {
    $reponse = $router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);

    if (is_array($reponse)) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($reponse, JSON_UNESCAPED_UNICODE);
    } else {
        header('Content-Type: text/plain; charset=utf-8');
        echo $reponse;
    }
} catch (RouteNotFoundException $e) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo '404 - Page introuvable';
} catch (MethodNotAllowedException $e) {
    http_response_code(405);
    header('Allow: ' . implode(', ', $e->getAutorisees()));
    header('Content-Type: text/plain; charset=utf-8');
    echo '405 - Méthode non autorisée';
}
