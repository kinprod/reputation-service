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

        <p>
            <a href="/projects">Все игровые проекты</a>
        </p>
    </main>
</body>
</html>