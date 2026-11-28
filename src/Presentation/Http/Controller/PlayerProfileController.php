<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controller;

use App\Infrastructure\Persistence\Database\TransactionManager;
use PDO;
use PDOException;

final class PlayerProfileController
{
    public function __construct(
        private readonly PDO $connection
    ) {}

    public function showCreate(): void
    {
        if (!$this->requireUser()) {
            return;
        }

        $projectId = $this->getPositiveId($_GET['project_id'] ?? null);

        if ($projectId === null) {
            $this->showNotFound();

            return;
        }

        $project = $this->findProject($projectId);

        if ($project === false) {
            $this->showNotFound();

            return;
        }

        $errors = [];
        $nickname = '';
        $externalId = '';
        $csrfToken = $this->getCsrfToken();

        require dirname(__DIR__, 2) . '/Views/profiles/create.php';
    }

    public function create(): void
    {
        if (!$this->requireUser()) {
            return;
        }

        if (!$this->validateCsrfToken()) {
            return;
        }

        $projectId = $this->getPositiveId($_POST['project_id'] ?? null);

        if ($projectId === null) {
            $this->showNotFound();

            return;
        }

        $project = $this->findProject($projectId);

        if ($project === false) {
            $this->showNotFound();

            return;
        }

        $nickname = trim($this->postString('nickname'));
        $externalId = trim($this->postString('external_id'));
        $userId = $_SESSION['user_id'];

        $errors = [];

        if (
            $nickname === ''
            || preg_match('//u', $nickname) !== 1
            || mb_strlen($nickname, 'UTF-8') > 100
        ) {
            $errors[] = 'Никнейм должен содержать от 1 до 100 символов.';
        }

        if (
            preg_match('//u', $externalId) !== 1
            || mb_strlen($externalId, 'UTF-8') > 255
        ) {
            $errors[] = 'Игровой идентификатор должен содержать не более 255 символов.';
        }

        if ($errors !== []) {
            $this->renderCreateWithErrors(
                $project,
                $errors,
                $nickname,
                $externalId
            );

            return;
        }

        $transactionManager = new TransactionManager($this->connection);

        try {
            $profileId = $transactionManager->run(
                function () use (
                    $projectId,
                    $userId,
                    $nickname,
                    $externalId
                ): int {
                    $profileStatement = $this->connection->prepare(
                        'INSERT INTO player_profiles (
                            user_id,
                            project_id,
                            nickname,
                            external_id
                        ) VALUES (
                            :user_id,
                            :project_id,
                            :nickname,
                            :external_id
                        )'
                    );

                    $profileStatement->execute([
                        'user_id' => $userId,
                        'project_id' => $projectId,
                        'nickname' => $nickname,
                        'external_id' => $externalId === '' ? null : $externalId,
                    ]);

                    $profileId = (int) $this->connection->lastInsertId();

                    $accountStatement = $this->connection->prepare(
                        'INSERT INTO reputation_accounts (
                            player_profile_id,
                            score
                        ) VALUES (
                            :player_profile_id,
                            50
                        )'
                    );

                    $accountStatement->execute([
                        'player_profile_id' => $profileId,
                    ]);

                    return $profileId;
                }
            );
        } catch (PDOException $exception) {
            if (($exception->errorInfo[1] ?? null) === 1062) {
                $this->renderCreateWithErrors(
                    $project,
                    [
                        'У вас уже может быть профиль в этом проекте или указанный игровой идентификатор уже занят.',
                    ],
                    $nickname,
                    $externalId
                );

                return;
            }

            throw $exception;
        }

        header(
            'Location: /profile?id=' . $profileId,
            true,
            303
        );

        exit;
    }

    public function show(): void
    {
        $profileId = $this->getPositiveId($_GET['id'] ?? null);

        if ($profileId === null) {
            $this->showNotFound();

            return;
        }

        $statement = $this->connection->prepare(
            'SELECT
                pp.id,
                pp.nickname,
                pp.external_id,
                pp.created_at,
                p.name AS project_name,
                p.slug AS project_slug,
                ra.score
             FROM player_profiles pp
             INNER JOIN projects p ON p.id = pp.project_id
             INNER JOIN reputation_accounts ra
                ON ra.player_profile_id = pp.id
             WHERE pp.id = :id
               AND pp.deleted_at IS NULL
             LIMIT 1'
        );

        $statement->execute([
            'id' => $profileId,
        ]);

        $profile = $statement->fetch();

        if ($profile === false) {
            $this->showNotFound();

            return;
        }

        $reviewsStatement = $this->connection->prepare(
            'SELECT
        r.id,
        r.author_id,
        r.rating,
        r.comment,
        r.created_at,
        r.updated_at,
        u.username AS author_username
        FROM reviews r
        INNER JOIN users u ON u.id = r.author_id
        WHERE r.player_profile_id = :profile_id
        AND r.is_hidden = FALSE
        AND r.deleted_at IS NULL
        ORDER BY r.created_at DESC, r.id DESC'
        );

        $reviewsStatement->execute([
            'profile_id' => $profileId,
        ]);

        $reviews = $reviewsStatement->fetchAll();
        $currentUserId = $_SESSION['user_id'] ?? null;

        require dirname(__DIR__, 2) . '/Views/profiles/show.php';
    }

    private function findProject(int $projectId): array|false
    {
        $statement = $this->connection->prepare(
            'SELECT id, name, slug
             FROM projects
             WHERE id = :id
             LIMIT 1'
        );

        $statement->execute([
            'id' => $projectId,
        ]);

        return $statement->fetch();
    }

    private function requireUser(): bool
    {
        $userId = $_SESSION['user_id'] ?? null;

        if (!is_int($userId) || $userId < 1) {
            header('Location: /login', true, 303);

            return false;
        }

        return true;
    }

    private function getPositiveId(mixed $value): ?int
    {
        if (!is_string($value) || !ctype_digit($value)) {
            return null;
        }

        $id = filter_var(
            $value,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,
                ],
            ]
        );

        return $id === false ? null : $id;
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
        array $project,
        array $errors,
        string $nickname,
        string $externalId
    ): void {
        http_response_code(422);

        $csrfToken = $this->getCsrfToken();

        require dirname(__DIR__, 2) . '/Views/profiles/create.php';
    }

    private function showNotFound(): void
    {
        http_response_code(404);
        echo 'Страница не найдена.';
    }
}
