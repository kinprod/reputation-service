<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controller;

use App\Infrastructure\Persistence\Database\TransactionManager;
use DomainException;
use PDO;
use PDOException;

final class ReviewController
{
    public function __construct(
        private readonly PDO $connection
    ) {
    }

    public function showCreate(): void
    {
        if (!$this->requireUser()) {
            return;
        }

        $profileId = $this->getPositiveId($_GET['profile_id'] ?? null);

        if ($profileId === null) {
            $this->notFound();

            return;
        }

        $profile = $this->findProfile($profileId);

        if ($profile === false) {
            $this->notFound();

            return;
        }

        $errors = [];
        $rating = 'POSITIVE';
        $comment = '';
        $csrfToken = $this->getCsrfToken();

        require dirname(__DIR__, 2) . '/Views/reviews/create.php';
    }

    public function create(): void
    {
        if (!$this->requireUser() || !$this->validateCsrfToken()) {
            return;
        }

        $profileId = $this->getPositiveId($_POST['profile_id'] ?? null);

        if ($profileId === null) {
            $this->notFound();

            return;
        }

        $profile = $this->findProfile($profileId);

        if ($profile === false) {
            $this->notFound();

            return;
        }

        $rating = $this->postString('rating');
        $comment = trim($this->postString('comment'));
        $errors = $this->validateReview($rating, $comment);

        if ($errors !== []) {
            $this->renderCreate($profile, $errors, $rating, $comment);

            return;
        }

        $userId = $_SESSION['user_id'];
        $transactions = new TransactionManager($this->connection);

        try {
            $transactions->run(function () use (
                $profileId,
                $userId,
                $rating,
                $comment
            ): void {
                $account = $this->lockAccount($profileId);
                $profile = $this->lockProfile($profileId);

                if ($profile === false || $profile['deleted_at'] !== null) {
                    throw new DomainException('Игровой профиль недоступен.');
                }

                if ((int) $profile['user_id'] === $userId) {
                    throw new DomainException(
                        'Нельзя оставить отзыв на собственный профиль.'
                    );
                }

                $statement = $this->connection->prepare(
                    'INSERT INTO reviews (
                        author_id,
                        player_profile_id,
                        rating,
                        comment
                    ) VALUES (
                        :author_id,
                        :player_profile_id,
                        :rating,
                        :comment
                    )'
                );

                $statement->execute([
                    'author_id' => $userId,
                    'player_profile_id' => $profileId,
                    'rating' => $rating,
                    'comment' => $comment === '' ? null : $comment,
                ]);

                $reviewId = (int) $this->connection->lastInsertId();

                $this->writeReviewEvent(
                    $reviewId,
                    $userId,
                    'CREATE',
                    null,
                    $rating,
                    null,
                    $comment === '' ? null : $comment
                );

                $this->recalculateReputation(
                    $account,
                    $profileId,
                    $reviewId,
                    'REVIEW_CREATED'
                );
            });
        } catch (DomainException $exception) {
            $this->renderCreate(
                $profile,
                [$exception->getMessage()],
                $rating,
                $comment
            );

            return;
        } catch (PDOException $exception) {
            if (($exception->errorInfo[1] ?? null) === 1062) {
                $this->renderCreate(
                    $profile,
                    ['Вы уже оставили отзыв на этот игровой профиль.'],
                    $rating,
                    $comment
                );

                return;
            }

            throw $exception;
        }

        $this->redirect('/profile?id=' . $profileId);
    }

    public function showEdit(): void
    {
        if (!$this->requireUser()) {
            return;
        }

        $reviewId = $this->getPositiveId($_GET['id'] ?? null);

        if ($reviewId === null) {
            $this->notFound();

            return;
        }

        $review = $this->findEditableReview(
            $reviewId,
            $_SESSION['user_id']
        );

        if ($review === false) {
            $this->notFound();

            return;
        }

        $errors = [];
        $rating = $review['rating'];
        $comment = $review['comment'] ?? '';
        $csrfToken = $this->getCsrfToken();

        require dirname(__DIR__, 2) . '/Views/reviews/edit.php';
    }

    public function update(): void
    {
        if (!$this->requireUser() || !$this->validateCsrfToken()) {
            return;
        }

        $reviewId = $this->getPositiveId($_POST['review_id'] ?? null);

        if ($reviewId === null) {
            $this->notFound();

            return;
        }

        $userId = $_SESSION['user_id'];
        $review = $this->findEditableReview($reviewId, $userId);

        if ($review === false) {
            $this->notFound();

            return;
        }

        $rating = $this->postString('rating');
        $comment = trim($this->postString('comment'));
        $errors = $this->validateReview($rating, $comment);

        if ($errors !== []) {
            $this->renderEdit($review, $errors, $rating, $comment);

            return;
        }

        $profileId = (int) $review['player_profile_id'];
        $transactions = new TransactionManager($this->connection);

        try {
            $transactions->run(function () use (
                $reviewId,
                $profileId,
                $userId,
                $rating,
                $comment
            ): void {
                $account = $this->lockAccount($profileId);
                $profile = $this->lockProfile($profileId);

                if ($profile === false || $profile['deleted_at'] !== null) {
                    throw new DomainException('Игровой профиль недоступен.');
                }

                $statement = $this->connection->prepare(
                    'SELECT id, author_id, rating, comment, is_hidden, deleted_at
                     FROM reviews
                     WHERE id = :id
                       AND player_profile_id = :profile_id
                     FOR UPDATE'
                );

                $statement->execute([
                    'id' => $reviewId,
                    'profile_id' => $profileId,
                ]);

                $currentReview = $statement->fetch();

                if (
                    $currentReview === false
                    || (int) $currentReview['author_id'] !== $userId
                    || (int) $currentReview['is_hidden'] !== 0
                    || $currentReview['deleted_at'] !== null
                ) {
                    throw new DomainException(
                        'Отзыв недоступен для редактирования.'
                    );
                }

                $newComment = $comment === '' ? null : $comment;

                if (
                    $currentReview['rating'] === $rating
                    && $currentReview['comment'] === $newComment
                ) {
                    return;
                }

                $updateStatement = $this->connection->prepare(
                    'UPDATE reviews
                     SET rating = :rating,
                         comment = :comment
                     WHERE id = :id'
                );

                $updateStatement->execute([
                    'rating' => $rating,
                    'comment' => $newComment,
                    'id' => $reviewId,
                ]);

                $this->writeReviewEvent(
                    $reviewId,
                    $userId,
                    'UPDATE',
                    $currentReview['rating'],
                    $rating,
                    $currentReview['comment'],
                    $newComment
                );

                $this->recalculateReputation(
                    $account,
                    $profileId,
                    $reviewId,
                    'REVIEW_UPDATED'
                );
            });
        } catch (DomainException $exception) {
            $this->renderEdit(
                $review,
                [$exception->getMessage()],
                $rating,
                $comment
            );

            return;
        }

        $this->redirect('/profile?id=' . $profileId);
    }

    private function lockAccount(int $profileId): array
    {
        $statement = $this->connection->prepare(
            'SELECT id, score
             FROM reputation_accounts
             WHERE player_profile_id = :profile_id
             FOR UPDATE'
        );

        $statement->execute([
            'profile_id' => $profileId,
        ]);

        $account = $statement->fetch();

        if ($account === false) {
            throw new DomainException('Счёт репутации не найден.');
        }

        return $account;
    }

    private function lockProfile(int $profileId): array|false
    {
        $statement = $this->connection->prepare(
            'SELECT id, user_id, deleted_at
             FROM player_profiles
             WHERE id = :id
             FOR UPDATE'
        );

        $statement->execute([
            'id' => $profileId,
        ]);

        return $statement->fetch();
    }

    private function recalculateReputation(
        array $account,
        int $profileId,
        int $reviewId,
        string $reason
    ): void {
        $statement = $this->connection->prepare(
            'SELECT COALESCE(
                SUM(
                    CASE rating
                        WHEN \'POSITIVE\' THEN 5
                        WHEN \'NEGATIVE\' THEN -5
                    END
                ),
                0
             ) AS total_delta
             FROM reviews
             WHERE player_profile_id = :profile_id
               AND is_hidden = FALSE
               AND deleted_at IS NULL'
        );

        $statement->execute([
            'profile_id' => $profileId,
        ]);

        $totalDelta = (int) $statement->fetchColumn();
        $previousScore = (int) $account['score'];
        $newScore = min(100, max(0, 50 + $totalDelta));

        if ($previousScore === $newScore) {
            return;
        }

        $updateStatement = $this->connection->prepare(
            'UPDATE reputation_accounts
             SET score = :score
             WHERE id = :id'
        );

        $updateStatement->execute([
            'score' => $newScore,
            'id' => $account['id'],
        ]);

        $historyStatement = $this->connection->prepare(
            'INSERT INTO reputation_history (
                reputation_account_id,
                review_id,
                previous_score,
                new_score,
                delta,
                reason
            ) VALUES (
                :account_id,
                :review_id,
                :previous_score,
                :new_score,
                :delta,
                :reason
            )'
        );

        $historyStatement->execute([
            'account_id' => $account['id'],
            'review_id' => $reviewId,
            'previous_score' => $previousScore,
            'new_score' => $newScore,
            'delta' => $newScore - $previousScore,
            'reason' => $reason,
        ]);
    }

    private function writeReviewEvent(
        int $reviewId,
        int $actorId,
        string $action,
        ?string $oldRating,
        ?string $newRating,
        ?string $oldComment,
        ?string $newComment
    ): void {
        $statement = $this->connection->prepare(
            'INSERT INTO review_events (
                review_id,
                actor_id,
                action,
                old_rating,
                new_rating,
                old_comment,
                new_comment
            ) VALUES (
                :review_id,
                :actor_id,
                :action,
                :old_rating,
                :new_rating,
                :old_comment,
                :new_comment
            )'
        );

        $statement->execute([
            'review_id' => $reviewId,
            'actor_id' => $actorId,
            'action' => $action,
            'old_rating' => $oldRating,
            'new_rating' => $newRating,
            'old_comment' => $oldComment,
            'new_comment' => $newComment,
        ]);
    }

    private function findProfile(int $profileId): array|false
    {
        $statement = $this->connection->prepare(
            'SELECT pp.id, pp.nickname, p.name AS project_name
             FROM player_profiles pp
             INNER JOIN projects p ON p.id = pp.project_id
             WHERE pp.id = :id
               AND pp.deleted_at IS NULL
             LIMIT 1'
        );

        $statement->execute([
            'id' => $profileId,
        ]);

        return $statement->fetch();
    }

    private function findEditableReview(
        int $reviewId,
        int $userId
    ): array|false {
        $statement = $this->connection->prepare(
            'SELECT
                r.id,
                r.player_profile_id,
                r.rating,
                r.comment,
                pp.nickname
             FROM reviews r
             INNER JOIN player_profiles pp
                ON pp.id = r.player_profile_id
             WHERE r.id = :id
               AND r.author_id = :author_id
               AND r.is_hidden = FALSE
               AND r.deleted_at IS NULL
               AND pp.deleted_at IS NULL
             LIMIT 1'
        );

        $statement->execute([
            'id' => $reviewId,
            'author_id' => $userId,
        ]);

        return $statement->fetch();
    }

    private function validateReview(
        string $rating,
        string $comment
    ): array {
        $errors = [];

        if (!in_array($rating, ['POSITIVE', 'NEGATIVE'], true)) {
            $errors[] = 'Выберите допустимую оценку.';
        }

        if (
            preg_match('//u', $comment) !== 1
            || mb_strlen($comment, 'UTF-8') > 5000
        ) {
            $errors[] = 'Текст отзыва должен содержать не более 5000 символов.';
        }

        return $errors;
    }

    private function renderCreate(
        array $profile,
        array $errors,
        string $rating,
        string $comment
    ): void {
        http_response_code(422);

        $csrfToken = $this->getCsrfToken();

        require dirname(__DIR__, 2) . '/Views/reviews/create.php';
    }

    private function renderEdit(
        array $review,
        array $errors,
        string $rating,
        string $comment
    ): void {
        http_response_code(422);

        $csrfToken = $this->getCsrfToken();

        require dirname(__DIR__, 2) . '/Views/reviews/edit.php';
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
            echo 'Недействительный токен формы.';

            return false;
        }

        return true;
    }

    private function postString(string $name): string
    {
        $value = $_POST[$name] ?? '';

        return is_string($value) ? $value : '';
    }

    private function notFound(): void
    {
        http_response_code(404);
        echo 'Страница не найдена.';
    }

    private function redirect(string $path): never
    {
        header('Location: ' . $path, true, 303);

        exit;
    }
}