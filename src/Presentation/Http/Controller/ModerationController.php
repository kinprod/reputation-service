<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controller;

use App\Application\Reputation\ReputationService;
use App\Infrastructure\Persistence\Database\TransactionManager;
use DomainException;
use PDO;
use PDOException;

final class ModerationController
{
    private readonly ReputationService $reputation;
    private readonly TransactionManager $transactions;

    public function __construct(private readonly PDO $connection)
    {
        $this->reputation = new ReputationService($connection);
        $this->transactions = new TransactionManager($connection);
    }

    public function report(): void
    {
        $userId = $this->user();
        $this->csrf();
        $reviewId = $this->id($_POST['review_id'] ?? null);
        $reason = $this->text($_POST['reason'] ?? null);
        $description = trim($this->text($_POST['description'] ?? null));
        $reasons = ['INSULT', 'SPAM', 'FALSE_INFORMATION', 'PROVOCATION', 'OTHER'];
        if (!in_array($reason, $reasons, true) || preg_match('//u', $description) !== 1 || mb_strlen($description, 'UTF-8') > 2000) {
            $this->fail(422, 'Укажите допустимую причину и описание длиной до 2000 символов.');
        }
        try {
            $profileId = $this->transactions->run(function () use ($reviewId, $userId, $reason, $description): int {
                $q = $this->connection->prepare('SELECT r.player_profile_id, r.is_hidden, r.deleted_at, pp.deleted_at AS profile_deleted FROM reviews r JOIN player_profiles pp ON pp.id = r.player_profile_id WHERE r.id = :id FOR UPDATE');
                $q->execute(['id' => $reviewId]);
                $review = $q->fetch();
                if (!$review || (int) $review['is_hidden'] !== 0 || $review['deleted_at'] !== null || $review['profile_deleted'] !== null) {
                    throw new DomainException('Отзыв недоступен для жалобы.');
                }
                $q = $this->connection->prepare('INSERT INTO review_reports (review_id, reporter_id, reason, description) VALUES (:review_id, :reporter_id, :reason, :description)');
                $q->execute(['review_id' => $reviewId, 'reporter_id' => $userId, 'reason' => $reason, 'description' => $description === '' ? null : $description]);
                return (int) $review['player_profile_id'];
            });
        } catch (DomainException $e) {
            $this->fail(409, $e->getMessage());
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? null) === 1062) {
                $this->fail(409, 'У вас уже есть активная жалоба на этот отзыв.');
            }
            throw $e;
        }
        $this->redirect('/profile?id=' . $profileId);
    }

    public function index(): void
    {
        $this->admin();
        $reports = $this->connection->query('SELECT rr.id, rr.review_id, rr.reason, rr.description, rr.created_at, u.username AS reporter, r.comment, r.rating, r.is_hidden, r.deleted_at, pp.nickname FROM review_reports rr JOIN users u ON u.id = rr.reporter_id JOIN reviews r ON r.id = rr.review_id JOIN player_profiles pp ON pp.id = r.player_profile_id WHERE rr.status = \'PENDING\' ORDER BY rr.created_at, rr.id')->fetchAll();
        $reviews = $this->connection->query('SELECT r.id, r.player_profile_id, r.rating, r.comment, r.is_hidden, r.deleted_at, r.deleted_by, pp.nickname, u.username FROM reviews r JOIN player_profiles pp ON pp.id = r.player_profile_id JOIN users u ON u.id = r.author_id ORDER BY r.id DESC LIMIT 200')->fetchAll();
        $actions = $this->connection->query('SELECT ma.review_id, ma.report_id, ma.action, ma.reason, ma.created_at, u.username FROM moderation_actions ma JOIN users u ON u.id = ma.moderator_id ORDER BY ma.id DESC LIMIT 200')->fetchAll();
        $token = $this->token();
        require dirname(__DIR__, 2) . '/Views/moderation/index.php';
    }

    public function handleReport(): void
    {
        $adminId = $this->admin();
        $this->csrf();
        $reportId = $this->id($_POST['report_id'] ?? null);
        $action = $this->text($_POST['action'] ?? null);
        if (!in_array($action, ['RESOLVE', 'REJECT'], true)) {
            $this->fail(422, 'Недопустимое действие.');
        }
        try {
            $this->transactions->run(function () use ($reportId, $action, $adminId): void {
                $q = $this->connection->prepare('SELECT id, review_id, status FROM review_reports WHERE id = :id FOR UPDATE');
                $q->execute(['id' => $reportId]);
                $report = $q->fetch();
                if (!$report || $report['status'] !== 'PENDING') {
                    throw new DomainException('Жалоба не найдена или уже рассмотрена.');
                }
                $q = $this->connection->prepare('UPDATE review_reports SET status = :status, handled_by = :admin, handled_at = CURRENT_TIMESTAMP(6) WHERE id = :id');
                $q->execute(['status' => $action === 'RESOLVE' ? 'RESOLVED' : 'REJECTED', 'admin' => $adminId, 'id' => $reportId]);
                $q = $this->connection->prepare('INSERT INTO moderation_actions (review_id, report_id, moderator_id, action) VALUES (:review, :report, :admin, :action)');
                $q->execute(['review' => $report['review_id'], 'report' => $reportId, 'admin' => $adminId, 'action' => $action]);
            });
        } catch (DomainException $e) {
            $this->fail(409, $e->getMessage());
        }
        $this->redirect('/admin/moderation');
    }

    public function moderate(): void
    {
        $adminId = $this->admin();
        $this->csrf();
        $reviewId = $this->id($_POST['review_id'] ?? null);
        $action = $this->text($_POST['action'] ?? null);
        $reason = trim($this->text($_POST['reason'] ?? null));
        if (!in_array($action, ['HIDE', 'RESTORE', 'DELETE'], true) || preg_match('//u', $reason) !== 1 || mb_strlen($reason, 'UTF-8') > 2000) {
            $this->fail(422, 'Недопустимое действие или причина.');
        }
        $q = $this->connection->prepare('SELECT player_profile_id FROM reviews WHERE id = :id');
        $q->execute(['id' => $reviewId]);
        $profileId = $q->fetchColumn();
        if ($profileId === false) {
            $this->fail(404, 'Отзыв не найден.');
        }
        $profileId = (int) $profileId;
        try {
            $this->transactions->run(function () use ($reviewId, $profileId, $adminId, $action, $reason): void {
                $account = $this->reputation->lockAccount($profileId);
                $profile = $this->reputation->lockProfile($profileId);
                if (!$profile || $profile['deleted_at'] !== null) {
                    throw new DomainException('Игровой профиль недоступен.');
                }
                $q = $this->connection->prepare('SELECT id, rating, comment, is_hidden, deleted_at FROM reviews WHERE id = :id AND player_profile_id = :profile FOR UPDATE');
                $q->execute(['id' => $reviewId, 'profile' => $profileId]);
                $review = $q->fetch();
                if (!$review) {
                    throw new DomainException('Отзыв не найден.');
                }
                $hidden = (int) $review['is_hidden'] === 1;
                $deleted = $review['deleted_at'] !== null;
                if (($action === 'HIDE' && ($hidden || $deleted)) || ($action === 'DELETE' && $deleted) || ($action === 'RESTORE' && !$hidden && !$deleted)) {
                    throw new DomainException('Действие недоступно для текущего состояния отзыва.');
                }
                if ($action === 'HIDE') {
                    $sql = 'UPDATE reviews SET is_hidden = TRUE WHERE id = :id';
                    $event = 'HIDE';
                    $history = 'REVIEW_HIDDEN';
                } elseif ($action === 'DELETE') {
                    $sql = "UPDATE reviews SET deleted_at = CURRENT_TIMESTAMP(6), deleted_by = 'ADMIN' WHERE id = :id";
                    $event = 'DELETE';
                    $history = 'REVIEW_DELETED';
                } else {
                    $sql = 'UPDATE reviews SET is_hidden = FALSE, deleted_at = NULL, deleted_by = NULL WHERE id = :id';
                    $event = 'RESTORE';
                    $history = 'REVIEW_RESTORED';
                }
                $this->connection->prepare($sql)->execute(['id' => $reviewId]);
                $this->reputation->writeReviewEvent($reviewId, $adminId, $event, $review['rating'], $review['rating'], $review['comment'], $review['comment']);
                $this->reputation->recalculateReputation($account, $profileId, $reviewId, $history);
                $q = $this->connection->prepare('INSERT INTO moderation_actions (review_id, moderator_id, action, reason) VALUES (:review, :admin, :action, :reason)');
                $q->execute(['review' => $reviewId, 'admin' => $adminId, 'action' => $action, 'reason' => $reason === '' ? null : $reason]);
            });
        } catch (DomainException $e) {
            $this->fail(409, $e->getMessage());
        }
        $this->redirect('/admin/moderation');
    }

    private function admin(): int
    {
        $id = $this->user();
        $q = $this->connection->prepare('SELECT role FROM users WHERE id = :id');
        $q->execute(['id' => $id]);
        if ($q->fetchColumn() !== 'ADMIN') {
            $this->fail(403, 'Доступ разрешён только администратору.');
        }
        return $id;
    }

    private function user(): int
    {
        $id = $_SESSION['user_id'] ?? null;
        if (!is_int($id) || $id < 1) {
            $this->redirect('/login');
        }
        return $id;
    }

    private function token(): string
    {
        if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token']) || $_SESSION['csrf_token'] === '') {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    private function csrf(): void
    {
        $token = $_SESSION['csrf_token'] ?? null;
        $submitted = $_POST['csrf_token'] ?? null;
        if (!is_string($token) || $token === '' || !is_string($submitted) || !hash_equals($token, $submitted)) {
            $this->fail(403, 'Недействительный токен формы.');
        }
    }

    private function id(mixed $value): int
    {
        if (!is_string($value) || !ctype_digit($value)) {
            $this->fail(400, 'Некорректный идентификатор.');
        }
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            $this->fail(400, 'Некорректный идентификатор.');
        }
        return $id;
    }

    private function text(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }

    private function fail(int $status, string $message): never
    {
        http_response_code($status);
        echo htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        exit;
    }

    private function redirect(string $path): never
    {
        header('Location: ' . $path, true, 303);
        exit;
    }
}
