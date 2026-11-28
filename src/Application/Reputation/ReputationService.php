<?php

declare(strict_types=1);

namespace App\Application\Reputation;

use DomainException;
use PDO;

final class ReputationService
{
    public function __construct(private readonly PDO $connection)
    {
    }

    public function lockAccount(int $profileId): array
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

    public function lockProfile(int $profileId): array|false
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

    public function recalculateReputation(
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

    public function writeReviewEvent(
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

}
