<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
$_SESSION['popup'] ??= [];
$_SESSION['user'] ??= null;

$routes = [
    'administrace' => 'AdministraceController',
    'chyba' => 'ChybaController',
    'objednavka' => 'ObjednavkaController',
    'prodejce' => 'ProdejceController',
    'produkt' => 'ProduktController',
    'uzivatel' => 'UzivatelController',
    'vstup' => 'VstupController',
];
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$segments = array_values(array_filter(explode('/', trim($path, '/')), 'strlen'));

if ($segments === []) {
    header('Location: /vstup/index');
    exit;
}

if (count($segments) > 2 || !isset($routes[$segments[0]])) {
    header('Location: /chyba/404');
    exit;
}

try {
    $controllerClass = 'Http\\Controllers\\' . $routes[$segments[0]];
    $controller = new $controllerClass();
    $controller->item($segments[1] ?? 'index');
} catch (Throwable $error) {
    error_log($error->__toString());
    http_response_code(500);
    echo '<!doctype html><html lang="cs"><meta charset="utf-8"><title>Chyba serveru</title><main><h1>500</h1><p>Nastala vnitřní chyba serveru.</p><a href="/vstup/index">Zpět na úvod</a></main></html>';
}