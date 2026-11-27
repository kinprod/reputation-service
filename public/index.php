<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Database\PdoFactory;
use App\Presentation\Http\Controller\AuthController;
use App\Presentation\Http\Router;

require dirname(__DIR__) . '/vendor/autoload.php';

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);

session_start();

$router = new Router();

$router->get('/', static function (): void {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    $username = $_SESSION['username'] ?? null;
    $csrfToken = $_SESSION['csrf_token'];

    require dirname(__DIR__) . '/src/Presentation/Views/home.php';
});

$router->get('/register', static function (): void {
    $controller = new AuthController(PdoFactory::create());
    $controller->showRegister();
});

$router->post('/register', static function (): void {
    $controller = new AuthController(PdoFactory::create());
    $controller->register();
});

$router->get('/login', static function (): void {
    $controller = new AuthController(PdoFactory::create());
    $controller->showLogin();
});

$router->post('/login', static function (): void {
    $controller = new AuthController(PdoFactory::create());
    $controller->login();
});

$router->post('/logout', static function (): void {
    $controller = new AuthController(PdoFactory::create());
    $controller->logout();
});

$router->dispatch(
    $_SERVER['REQUEST_METHOD'] ?? 'GET',
    parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/'
);