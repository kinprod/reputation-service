<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use App\Presentation\Http\Router;

$router = new Router();

$router->get('/', static function (): void {
    require dirname(__DIR__) . '/src/Presentation/Views/home.php';
});

$router->dispatch(
    $_SERVER['REQUEST_METHOD'] ?? 'GET',
    parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/'
);
