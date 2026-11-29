<!doctype html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Репутация игроков</title>
    <link rel="stylesheet" href="/assets/css/main.css?v=3">
</head>
<body>
    <?php require __DIR__ . '/partials/header.php'; ?>

    <main class="container">
        <h1>Сервис репутации игроков</h1>

        <p>
            Здесь можно создать игровой профиль, просмотреть репутацию
            игроков и оставить отзыв.
        </p>

        <?php if (isset($_SESSION['user_id'])): ?>
            <p>
                Вы вошли как
                <strong>
                    <?= htmlspecialchars(
                        (string) ($_SESSION['username'] ?? ''),
                        ENT_QUOTES | ENT_SUBSTITUTE,
                        'UTF-8'
                    ) ?>
                </strong>.
            </p>
        <?php else: ?>
            <p>
                Для создания игрового профиля и отправки отзывов
                необходимо войти в аккаунт.
            </p>
        <?php endif; ?>

        <p>
            <a href="/projects">Перейти к игровым проектам</a>
        </p>

        <?php if (!isset($_SESSION['user_id'])): ?>
            <p>
                <a href="/login">Войти</a>
                или
                <a href="/register">зарегистрироваться</a>.
            </p>
        <?php endif; ?>
    </main>

    <?php require __DIR__ . '/partials/footer.php'; ?>
</body>
</html>