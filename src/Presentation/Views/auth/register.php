<!doctype html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Регистрация</title>
    <link rel="stylesheet" href="/assets/css/main.css">
</head>
<body>
    <?php require dirname(__DIR__) . '/partials/header.php'; ?>
    <main class="container">
        <h1>Регистрация</h1>

        <?php if ($errors !== []): ?>
            <div role="alert">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li>
                            <?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="/register">
            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
            >

            <p>
                <label for="username">Имя пользователя</label><br>
                <input
                    id="username"
                    type="text"
                    name="username"
                    value="<?= htmlspecialchars($username, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                    minlength="3"
                    maxlength="50"
                    pattern="[A-Za-z0-9_]+"
                    autocomplete="username"
                    required
                >
            </p>

            <p>
                <label for="email">Email</label><br>
                <input
                    id="email"
                    type="email"
                    name="email"
                    value="<?= htmlspecialchars($email, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                    maxlength="255"
                    autocomplete="email"
                    required
                >
            </p>

            <p>
                <label for="password">Пароль</label><br>
                <input
                    id="password"
                    type="password"
                    name="password"
                    minlength="8"
                    maxlength="72"
                    autocomplete="new-password"
                    required
                >
            </p>

            <p>
                <label for="password_confirmation">Повторите пароль</label><br>
                <input
                    id="password_confirmation"
                    type="password"
                    name="password_confirmation"
                    minlength="8"
                    maxlength="72"
                    autocomplete="new-password"
                    required
                >
            </p>

            <button type="submit">Зарегистрироваться</button>
        </form>

        <p>
            Уже есть аккаунт?
            <a href="/login">Войти</a>
        </p>

        <p>
            <a href="/">На главную</a>
        </p>
    </main>
    <?php require dirname(__DIR__) . '/partials/footer.php'; ?>
</body>
</html>