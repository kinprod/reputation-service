<!doctype html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Сервис репутации игроков</title>
    <link rel="stylesheet" href="/assets/css/main.css">
</head>
<body>
    <main class="container">
        <h1>Сервис учёта репутации игроков</h1>
        <?php if (($_SESSION['role'] ?? null) === 'ADMIN'): ?>
            <p><a href="/admin/moderation">Модерация</a></p>
        <?php endif; ?>

        <?php if ($username !== null): ?>
            <p>
                Вы вошли как
                <strong>
                    <?= htmlspecialchars($username, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                </strong>
            </p>

            <form method="post" action="/logout">
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                >

                <button type="submit">Выйти</button>
            </form>
        <?php else: ?>
            <p>Войдите в аккаунт или зарегистрируйтесь.</p>

            <p>
                <a href="/login">Войти</a>
                |
                <a href="/register">Зарегистрироваться</a>
            </p>
        <?php endif; ?>

        <p>
            <a href="/projects">Игровые проекты</a>
        </p>
    </main>
</body>
</html>