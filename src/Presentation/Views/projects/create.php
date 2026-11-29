<!doctype html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Добавить игровой проект</title>
    <link rel="stylesheet" href="/assets/css/main.css">
</head>
<body>
    <?php require dirname(__DIR__) . '/partials/header.php'; ?>
    <main class="container">
        <h1>Добавить игровой проект</h1>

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

        <form method="post" action="/admin/projects/create">
            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars(
                    $csrfToken,
                    ENT_QUOTES | ENT_SUBSTITUTE,
                    'UTF-8'
                ) ?>"
            >

            <p>
                <label for="name">Название</label><br>
                <input
                    id="name"
                    type="text"
                    name="name"
                    value="<?= htmlspecialchars(
                        $name,
                        ENT_QUOTES | ENT_SUBSTITUTE,
                        'UTF-8'
                    ) ?>"
                    maxlength="100"
                    required
                >
            </p>

            <p>
                <label for="slug">Slug</label><br>
                <input
                    id="slug"
                    type="text"
                    name="slug"
                    value="<?= htmlspecialchars(
                        $slug,
                        ENT_QUOTES | ENT_SUBSTITUTE,
                        'UTF-8'
                    ) ?>"
                    maxlength="100"
                    pattern="[a-z0-9]+(-[a-z0-9]+)*"
                    placeholder="counter-strike-2"
                    required
                >
            </p>

            <p>
                <label for="description">Описание</label><br>
                <textarea
                    id="description"
                    name="description"
                    maxlength="5000"
                    rows="6"
                ><?= htmlspecialchars(
                    $description,
                    ENT_QUOTES | ENT_SUBSTITUTE,
                    'UTF-8'
                ) ?></textarea>
            </p>

            <button type="submit">Добавить проект</button>
        </form>

        <p>
            <a href="/projects">К списку проектов</a>
        </p>
    </main>
    <?php require dirname(__DIR__) . '/partials/footer.php'; ?>
</body>
</html>