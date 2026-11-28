<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controller;

use PDO;
use PDOException;

final class ProjectController
{
    public function __construct(
        private readonly PDO $connection
    ) {}

    public function index(): void
    {
        $statement = $this->connection->query(
            'SELECT id, name, slug, description
             FROM projects
             ORDER BY name ASC, id ASC'
        );

        $projects = $statement->fetchAll();
        $isAdmin = $this->isAdmin();

        require dirname(__DIR__, 2) . '/Views/projects/index.php';
    }

    public function show(): void
    {
        $slug = $_GET['slug'] ?? '';

        if (!is_string($slug) || $slug === '') {
            http_response_code(404);
            echo 'Проект не найден.';

            return;
        }

        $statement = $this->connection->prepare(
            'SELECT id, name, slug, description, created_at
             FROM projects
             WHERE slug = :slug
             LIMIT 1'
        );

        $statement->execute([
            'slug' => $slug,
        ]);

        $project = $statement->fetch();

        if ($project === false) {
            http_response_code(404);
            echo 'Проект не найден.';

            return;
        }

        $profilesStatement = $this->connection->prepare(
            'SELECT
        pp.id,
        pp.nickname,
        ra.score
     FROM player_profiles pp
     INNER JOIN reputation_accounts ra
        ON ra.player_profile_id = pp.id
     WHERE pp.project_id = :project_id
       AND pp.deleted_at IS NULL
     ORDER BY pp.nickname ASC, pp.id ASC'
        );

        $profilesStatement->execute([
            'project_id' => $project['id'],
        ]);

        $profiles = $profilesStatement->fetchAll();
        $isAuthenticated = isset($_SESSION['user_id']);

        require dirname(__DIR__, 2) . '/Views/projects/show.php';
    }

    public function showCreate(): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        $errors = [];
        $name = '';
        $slug = '';
        $description = '';
        $csrfToken = $this->getCsrfToken();

        require dirname(__DIR__, 2) . '/Views/projects/create.php';
    }

    public function create(): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        if (!$this->validateCsrfToken()) {
            return;
        }

        $name = trim($this->postString('name'));
        $slug = trim($this->postString('slug'));
        $description = trim($this->postString('description'));

        $errors = [];

        if (
            $name === ''
            || preg_match('//u', $name) !== 1
            || mb_strlen($name, 'UTF-8') > 100
        ) {
            $errors[] = 'Название должно содержать от 1 до 100 символов.';
        }

        if (
            strlen($slug) > 100
            || !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug)
        ) {
            $errors[] = 'Slug должен содержать до 100 строчных латинских букв и цифр, разделённых дефисами.';
        }

        if (
            preg_match('//u', $description) !== 1
            || mb_strlen($description, 'UTF-8') > 5000
        ) {
            $errors[] = 'Описание должно содержать не более 5000 символов.';
        }

        if ($errors !== []) {
            $this->renderCreateWithErrors(
                $errors,
                $name,
                $slug,
                $description
            );

            return;
        }

        try {
            $statement = $this->connection->prepare(
                'INSERT INTO projects (name, slug, description)
                 VALUES (:name, :slug, :description)'
            );

            $statement->execute([
                'name' => $name,
                'slug' => $slug,
                'description' => $description === '' ? null : $description,
            ]);
        } catch (PDOException $exception) {
            if (($exception->errorInfo[1] ?? null) === 1062) {
                $this->renderCreateWithErrors(
                    ['Проект с таким slug уже существует.'],
                    $name,
                    $slug,
                    $description
                );

                return;
            }

            throw $exception;
        }

        header(
            'Location: /project?slug=' . rawurlencode($slug),
            true,
            303
        );

        exit;
    }

    private function isAdmin(): bool
    {
        $userId = $_SESSION['user_id'] ?? null;

        if (!is_int($userId) || $userId < 1) {
            return false;
        }

        $statement = $this->connection->prepare(
            'SELECT role
             FROM users
             WHERE id = :id
             LIMIT 1'
        );

        $statement->execute([
            'id' => $userId,
        ]);

        return $statement->fetchColumn() === 'ADMIN';
    }

    private function requireAdmin(): bool
    {
        if (!isset($_SESSION['user_id'])) {
            header('Location: /login', true, 303);

            return false;
        }

        if (!$this->isAdmin()) {
            http_response_code(403);
            echo 'Доступ разрешён только администратору.';

            return false;
        }

        return true;
    }

    private function getCsrfToken(): string
    {
        if (
            !isset($_SESSION['csrf_token'])
            || !is_string($_SESSION['csrf_token'])
            || $_SESSION['csrf_token'] === ''
        ) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    private function validateCsrfToken(): bool
    {
        $sessionToken = $_SESSION['csrf_token'] ?? '';
        $submittedToken = $_POST['csrf_token'] ?? '';

        if (
            !is_string($sessionToken)
            || !is_string($submittedToken)
            || $sessionToken === ''
            || !hash_equals($sessionToken, $submittedToken)
        ) {
            http_response_code(403);
            echo 'Недействительный токен формы. Обновите страницу и повторите попытку.';

            return false;
        }

        return true;
    }

    private function postString(string $name): string
    {
        $value = $_POST[$name] ?? '';

        return is_string($value) ? $value : '';
    }

    private function renderCreateWithErrors(
        array $errors,
        string $name,
        string $slug,
        string $description
    ): void {
        http_response_code(422);

        $csrfToken = $this->getCsrfToken();

        require dirname(__DIR__, 2) . '/Views/projects/create.php';
    }
}
