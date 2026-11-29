<!doctype html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Оставить отзыв</title>
    <link rel="stylesheet" href="/assets/css/main.css">
</head>
<body>
    <?php require dirname(__DIR__) . '/partials/header.php'; ?>
    <main class="container">
        <h1>Оставить отзыв</h1>

        <p>
            Игрок:
            <strong>
                <?= htmlspecialchars(
                    $profile['nickname'],
                    ENT_QUOTES | ENT_SUBSTITUTE,
                    'UTF-8'
                ) ?>
            </strong>
        </p>

        <p>
            Проект:
            <?= htmlspecialchars(
                $profile['project_name'],
                ENT_QUOTES | ENT_SUBSTITUTE,
                'UTF-8'
            ) ?>
        </p>

        <?php if ($errors !== []): ?>
            <div role="alert">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li>
                            <?= htmlspecialchars(
                                $error,
                                ENT_QUOTES | ENT_SUBSTITUTE,
                                'UTF-8'
                            ) ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="/reviews/create">
            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars(
                    $csrfToken,
                    ENT_QUOTES | ENT_SUBSTITUTE,
                    'UTF-8'
                ) ?>"
            >

            <input
                type="hidden"
                name="profile_id"
                value="<?= (int) $profile['id'] ?>"
            >

            <p>
                <label for="rating">Оценка</label><br>
                <select id="rating" name="rating" required>
                    <option
                        value="POSITIVE"
                        <?= $rating === 'POSITIVE' ? 'selected' : '' ?>
                    >
                        Положительная
                    </option>

                    <option
                        value="NEGATIVE"
                        <?= $rating === 'NEGATIVE' ? 'selected' : '' ?>
                    >
                        Отрицательная
                    </option>
                </select>
            </p>

            <p>
                <label for="comment">Текст отзыва</label><br>
                <textarea
                    id="comment"
                    name="comment"
                    rows="6"
                    maxlength="5000"
                ><?= htmlspecialchars(
                    $comment,
                    ENT_QUOTES | ENT_SUBSTITUTE,
                    'UTF-8'
                ) ?></textarea>
            </p>

            <button type="submit">Опубликовать отзыв</button>
        </form>

        <p>
            <a href="/profile?id=<?= (int) $profile['id'] ?>">
                Вернуться к профилю
            </a>
        </p>
    </main>
    <?php require dirname(__DIR__) . '/partials/footer.php'; ?>
</body>
</html>