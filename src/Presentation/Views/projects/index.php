<!doctype html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Игровые проекты</title>
    <link rel="stylesheet" href="/assets/css/main.css">
</head>
<body>
    <?php require dirname(__DIR__) . '/partials/header.php'; ?>
    <main class="container">
        <h1>Игровые проекты</h1>

        <p>
            <a href="/">На главную</a>
        </p>

        <?php if ($isAdmin): ?>
            <p>
                <a href="/admin/projects/create">Добавить проект</a>
            </p>
        <?php endif; ?>

        <?php if ($projects === []): ?>
            <p>Игровые проекты пока не добавлены.</p>
        <?php else: ?>
            <ul>
                <?php foreach ($projects as $project): ?>
                    <li>
                        <a href="/project?slug=<?= rawurlencode($project['slug']) ?>">
                            <?= htmlspecialchars(
                                $project['name'],
                                ENT_QUOTES | ENT_SUBSTITUTE,
                                'UTF-8'
                            ) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </main>
    <?php require dirname(__DIR__) . '/partials/footer.php'; ?>
</body>
</html>