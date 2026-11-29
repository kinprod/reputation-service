<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Database\PdoFactory;
use App\Presentation\Http\Controller\AuthController;
use App\Presentation\Http\Router;
use App\Presentation\Http\Controller\ProjectController;
use App\Presentation\Http\Controller\PlayerProfileController;
use App\Presentation\Http\Controller\ReviewController;
use App\Presentation\Http\Controller\ModerationController;
use App\Presentation\Http\Controller\ReputationViewController;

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

$router->get('/projects', static function (): void {
    $controller = new ProjectController(PdoFactory::create());
    $controller->index();
});

$router->get('/project', static function (): void {
    $controller = new ProjectController(PdoFactory::create());
    $controller->show();
});

$router->get('/admin/projects/create', static function (): void {
    $controller = new ProjectController(PdoFactory::create());
    $controller->showCreate();
});

$router->post('/admin/projects/create', static function (): void {
    $controller = new ProjectController(PdoFactory::create());
    $controller->create();
});

$router->get('/profiles/create', static function (): void {
    $controller = new PlayerProfileController(PdoFactory::create());
    $controller->showCreate();
});

$router->post('/profiles/create', static function (): void {
    $controller = new PlayerProfileController(PdoFactory::create());
    $controller->create();
});

$router->get('/profile', static function (): void {
    $controller = new PlayerProfileController(PdoFactory::create());
    $controller->show();
});

$router->get('/reviews/create', static function (): void {
    $controller = new ReviewController(PdoFactory::create());
    $controller->showCreate();
});

$router->post('/reviews/create', static function (): void {
    $controller = new ReviewController(PdoFactory::create());
    $controller->create();
});

$router->get('/reviews/edit', static function (): void {
    $controller = new ReviewController(PdoFactory::create());
    $controller->showEdit();
});

$router->post('/reviews/edit', static function (): void {
    $controller = new ReviewController(PdoFactory::create());
    $controller->update();
});

$router->post('/reports/create', static function (): void {
    $controller = new ModerationController(PdoFactory::create());
    $controller->report();
});

$router->get('/admin/moderation', static function (): void {
    $controller = new ModerationController(PdoFactory::create());
    $controller->index();
});

$router->post('/admin/reports/handle', static function (): void {
    $controller = new ModerationController(PdoFactory::create());
    $controller->handleReport();
});

$router->post('/admin/reviews/moderate', static function (): void {
    $controller = new ModerationController(PdoFactory::create());
    $controller->moderate();
});

$router->get('/ranking', static function (): void {
    $controller = new ReputationViewController(PdoFactory::create());
    $controller->ranking();
});

$router->get('/reputation/history', static function (): void {
    $controller = new ReputationViewController(PdoFactory::create());
    $controller->history();
});

$router->dispatch(
    $_SERVER['REQUEST_METHOD'] ?? 'GET',
    parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/'
);