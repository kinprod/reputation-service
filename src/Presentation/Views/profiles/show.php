<!doctype html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>
        <?= htmlspecialchars(
            $profile['nickname'],
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        ) ?>
    </title>
    <link rel="stylesheet" href="/assets/css/main.css">
</head>

<body>
    <?php require dirname(__DIR__) . '/partials/header.php'; ?>
    <main class="container">
        <h1>
            <?= htmlspecialchars(
                $profile['nickname'],
                ENT_QUOTES | ENT_SUBSTITUTE,
                'UTF-8'
            ) ?>
        </h1>

        <p>
            Игровой проект:
            <a href="/project?slug=<?= rawurlencode($profile['project_slug']) ?>">
                <?= htmlspecialchars(
                    $profile['project_name'],
                    ENT_QUOTES | ENT_SUBSTITUTE,
                    'UTF-8'
                ) ?>
            </a>
        </p>

        <p>
            Репутация:
            <strong><?= (int) $profile['score'] ?> / 100</strong>
        </p>

        <?php if ($profile['external_id'] !== null): ?>
            <p>
                Игровой идентификатор:
                <?= htmlspecialchars(
                    $profile['external_id'],
                    ENT_QUOTES | ENT_SUBSTITUTE,
                    'UTF-8'
                ) ?>
            </p>
        <?php endif; ?>

        <p>
            Дата создания:
            <?= htmlspecialchars(
                $profile['created_at'],
                ENT_QUOTES | ENT_SUBSTITUTE,
                'UTF-8'
            ) ?>
        </p>

        <section>
            <h2>Отзывы</h2>

            <?php if ($currentUserId !== null): ?>
                <p>
                    <a href="/reviews/create?profile_id=<?= (int) $profile['id'] ?>">
                        Оставить отзыв
                    </a>
                </p>
            <?php else: ?>
                <p>
                    <a href="/login">Войдите</a>, чтобы оставить отзыв.
                </p>
            <?php endif; ?>

            <?php if ($reviews === []): ?>
                <p>Отзывов пока нет.</p>
            <?php else: ?>
                <?php foreach ($reviews as $review): ?>
                    <article>
                        <h3>
                            <?= $review['rating'] === 'POSITIVE'
                                ? 'Положительный отзыв'
                                : 'Отрицательный отзыв' ?>
                        </h3>

                        <p>
                            Автор:
                            <?= htmlspecialchars(
                                $review['author_username'],
                                ENT_QUOTES | ENT_SUBSTITUTE,
                                'UTF-8'
                            ) ?>
                        </p>

                        <?php if ($review['comment'] !== null && $review['comment'] !== ''): ?>
                            <p>
                                <?= nl2br(htmlspecialchars(
                                    $review['comment'],
                                    ENT_QUOTES | ENT_SUBSTITUTE,
                                    'UTF-8'
                                )) ?>
                            </p>
                        <?php endif; ?>

                        <p>
                            Создан:
                            <?= htmlspecialchars(
                                $review['created_at'],
                                ENT_QUOTES | ENT_SUBSTITUTE,
                                'UTF-8'
                            ) ?>
                        </p>

                        <?php if (
                            is_int($currentUserId)
                            && $currentUserId === (int) $review['author_id']
                        ): ?>
                            <p>
                                <a href="/reviews/edit?id=<?= (int) $review['id'] ?>">
                                    Изменить отзыв
                                </a>
                            </p>
                        <?php endif; ?>
                        <?php if (is_int($currentUserId)): ?>
                            <?php if (!isset($_SESSION['csrf_token'])) {
                                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                            } ?>
                            <details>
                                <summary>Пожаловаться</summary>
                                <form method="post" action="/reports/create">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                                    <input type="hidden" name="review_id" value="<?= (int) $review['id'] ?>">
                                    <label>Причина
                                        <select name="reason" required>
                                            <option value="INSULT">Оскорбления</option>
                                            <option value="SPAM">Спам</option>
                                            <option value="FALSE_INFORMATION">Ложная информация</option>
                                            <option value="PROVOCATION">Провокация</option>
                                            <option value="OTHER">Другое</option>
                                        </select>
                                    </label>
                                    <label>Описание <textarea name="description" maxlength="2000"></textarea></label>
                                    <button type="submit">Отправить жалобу</button>
                                </form>
                            </details>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>

        <p>
            <a href="/projects">Все игровые проекты</a>
        </p>

        <p>
            <a href="/reputation/history?id=<?= (int) $profile['id'] ?>">
                История репутации
            </a>
        </p>
    </main>
    <?php require dirname(__DIR__) . '/partials/footer.php'; ?>
</body>

</html>