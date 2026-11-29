<!doctype html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Создание игрового профиля</title>
    <link rel="stylesheet" href="/assets/css/main.css">
</head>
<body>
    <?php require dirname(__DIR__) . '/partials/header.php'; ?>
    <main class="container">
        <h1>Создание игрового профиля</h1>

        <p>
            Игровой проект:
            <strong>
                <?= htmlspecialchars(
                    $project['name'],
                    ENT_QUOTES | ENT_SUBSTITUTE,
                    'UTF-8'
                ) ?>
            </strong>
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

        <form method="post" action="/profiles/create">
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
                name="project_id"
                value="<?= (int) $project['id'] ?>"
            >

            <p>
                <label for="nickname">Игровой никнейм</label><br>
                <input
                    id="nickname"
                    type="text"
                    name="nickname"
                    value="<?= htmlspecialchars(
                        $nickname,
                        ENT_QUOTES | ENT_SUBSTITUTE,
                        'UTF-8'
                    ) ?>"
                    maxlength="100"
                    required
                >
            </p>

            <p>
                <label for="external_id">Игровой идентификатор</label><br>
                <input
                    id="external_id"
                    type="text"
                    name="external_id"
                    value="<?= htmlspecialchars(
                        $externalId,
                        ENT_QUOTES | ENT_SUBSTITUTE,
                        'UTF-8'
                    ) ?>"
                    maxlength="255"
                >
            </p>

            <p>
                Игровой идентификатор необязателен. Если он указан,
                он должен быть уникальным внутри выбранного проекта.
            </p>

            <button type="submit">Создать профиль</button>
        </form>

        <p>
            <a href="/project?slug=<?= rawurlencode($project['slug']) ?>">
                Вернуться к проекту
            </a>
        </p>
    </main>
    <?php require dirname(__DIR__) . '/partials/footer.php'; ?>
</body>
</html>