<!doctype html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>
        <?= htmlspecialchars(
            $project['name'],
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
                $project['name'],
                ENT_QUOTES | ENT_SUBSTITUTE,
                'UTF-8'
            ) ?>
        </h1>

        <?php if ($project['description'] !== null && $project['description'] !== ''): ?>
            <p>
                <?= nl2br(htmlspecialchars(
                    $project['description'],
                    ENT_QUOTES | ENT_SUBSTITUTE,
                    'UTF-8'
                )) ?>
            </p>
        <?php else: ?>
            <p>Описание проекта пока не добавлено.</p>
        <?php endif; ?>

        <p>
            <a href="/projects">К списку проектов</a>
        </p>

        <p>
            <a href="/ranking?slug=<?= rawurlencode($project['slug']) ?>">
                Посмотреть рейтинг игроков
            </a>
        </p>

        <h2>Игроки</h2>

        <?php if ($isAuthenticated): ?>
            <p>
                <a href="/profiles/create?project_id=<?= (int) $project['id'] ?>">
                    Создать игровой профиль
                </a>
            </p>
        <?php else: ?>
            <p>
                <a href="/login">Войдите</a>, чтобы создать игровой профиль.
            </p>
        <?php endif; ?>

        <?php if ($profiles === []): ?>
            <p>В этом проекте пока нет игровых профилей.</p>
        <?php else: ?>
            <ul>
                <?php foreach ($profiles as $playerProfile): ?>
                    <li>
                        <a href="/profile?id=<?= (int) $playerProfile['id'] ?>">
                            <?= htmlspecialchars(
                                $playerProfile['nickname'],
                                ENT_QUOTES | ENT_SUBSTITUTE,
                                'UTF-8'
                            ) ?>
                        </a>

                        — репутация <?= (int) $playerProfile['score'] ?> / 100
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </main>
    <?php require dirname(__DIR__) . '/partials/footer.php'; ?>
</body>

</html>