<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controller;

use PDO;

final class ReputationViewController
{
    private const PAGE_SIZE = 20;

    public function __construct(private readonly PDO $connection)
    {
    }

    public function ranking(): void
    {
        $slug = $_GET['slug'] ?? null;

        if (!is_string($slug) || $slug === '' || strlen($slug) > 100) {
            $this->notFound();
            return;
        }

        $statement = $this->connection->prepare(
            'SELECT id, name, slug FROM projects WHERE slug = :slug LIMIT 1'
        );
        $statement->execute(['slug' => $slug]);
        $project = $statement->fetch();

        if ($project === false) {
            $this->notFound();
            return;
        }

        $page = $this->page();
        $offset = ($page - 1) * self::PAGE_SIZE;
        $statement = $this->connection->prepare(
            'SELECT pp.id, pp.nickname, ra.score
             FROM player_profiles pp
             INNER JOIN reputation_accounts ra ON ra.player_profile_id = pp.id
             WHERE pp.project_id = :project_id AND pp.deleted_at IS NULL
             ORDER BY ra.score DESC, pp.id ASC
             LIMIT :row_limit OFFSET :row_offset'
        );
        $statement->bindValue(':project_id', (int) $project['id'], PDO::PARAM_INT);
        $statement->bindValue(':row_limit', self::PAGE_SIZE + 1, PDO::PARAM_INT);
        $statement->bindValue(':row_offset', $offset, PDO::PARAM_INT);
        $statement->execute();
        $profiles = $statement->fetchAll();
        $hasNext = count($profiles) > self::PAGE_SIZE;
        if ($hasNext) {
            array_pop($profiles);
        }

        require dirname(__DIR__, 2) . '/Views/reputation/ranking.php';
    }

    public function history(): void
    {
        $profileId = $this->positiveId($_GET['id'] ?? null);
        if ($profileId === null) {
            $this->notFound();
            return;
        }

        $statement = $this->connection->prepare(
            'SELECT pp.id, pp.nickname, ra.id AS account_id, ra.score, p.name AS project_name, p.slug AS project_slug
             FROM player_profiles pp
             INNER JOIN reputation_accounts ra ON ra.player_profile_id = pp.id
             INNER JOIN projects p ON p.id = pp.project_id
             WHERE pp.id = :id AND pp.deleted_at IS NULL LIMIT 1'
        );
        $statement->execute(['id' => $profileId]);
        $profile = $statement->fetch();
        if ($profile === false) {
            $this->notFound();
            return;
        }

        $page = $this->page();
        $offset = ($page - 1) * self::PAGE_SIZE;
        $statement = $this->connection->prepare(
            'SELECT previous_score, new_score, delta, reason, created_at
             FROM reputation_history
             WHERE reputation_account_id = :account_id
             ORDER BY created_at DESC, id DESC
             LIMIT :row_limit OFFSET :row_offset'
        );
        $statement->bindValue(':account_id', (int) $profile['account_id'], PDO::PARAM_INT);
        $statement->bindValue(':row_limit', self::PAGE_SIZE + 1, PDO::PARAM_INT);
        $statement->bindValue(':row_offset', $offset, PDO::PARAM_INT);
        $statement->execute();
        $history = $statement->fetchAll();
        $hasNext = count($history) > self::PAGE_SIZE;
        if ($hasNext) {
            array_pop($history);
        }

        $reasons = [
            'REVIEW_CREATED' => 'Добавление отзыва',
            'REVIEW_UPDATED' => 'Изменение отзыва',
            'REVIEW_DELETED' => 'Удаление отзыва',
            'REVIEW_RESTORED' => 'Восстановление отзыва',
            'REVIEW_HIDDEN' => 'Скрытие отзыва',
        ];

        require dirname(__DIR__, 2) . '/Views/reputation/history.php';
    }

    private function page(): int
    {
        $value = $_GET['page'] ?? '1';
        if (!is_string($value) || !ctype_digit($value)) {
            http_response_code(400);
            exit('Некорректный номер страницы.');
        }
        $page = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10000]]);
        if ($page === false) {
            http_response_code(400);
            exit('Некорректный номер страницы.');
        }
        return $page;
    }

    private function positiveId(mixed $value): ?int
    {
        if (!is_string($value) || !ctype_digit($value)) {
            return null;
        }
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $id === false ? null : $id;
    }

    private function notFound(): void
    {
        http_response_code(404);
        echo 'Страница не найдена.';
    }
}
