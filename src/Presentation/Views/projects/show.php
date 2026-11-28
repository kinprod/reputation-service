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
    </main>
</body>
</html>