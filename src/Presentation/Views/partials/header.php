<?php

if (
    !isset($_SESSION['csrf_token'])
    || !is_string($_SESSION['csrf_token'])
    || $_SESSION['csrf_token'] === ''
) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$navUser = $_SESSION['username'] ?? null;
$navRole = $_SESSION['role'] ?? null;
?>

<header class="site-header">
    <div class="site-header__inner">
        <a class="site-title" href="/">
            Репутация игроков
        </a>

        <nav class="site-nav" aria-label="Основная навигация">
            <a href="/">Главная</a>
            <a href="/projects">Игровые проекты</a>

            <?php if ($navRole === 'ADMIN'): ?>
                <a href="/admin/moderation">Модерация</a>
            <?php endif; ?>
        </nav>

        <div class="site-account">
            <?php if (is_string($navUser) && $navUser !== ''): ?>
                <span>
                    <?= htmlspecialchars(
                        $navUser,
                        ENT_QUOTES | ENT_SUBSTITUTE,
                        'UTF-8'
                    ) ?>
                </span>

                <form method="post" action="/logout">
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars(
                            $_SESSION['csrf_token'],
                            ENT_QUOTES | ENT_SUBSTITUTE,
                            'UTF-8'
                        ) ?>"
                    >

                    <button type="submit">Выйти</button>
                </form>
            <?php else: ?>
                <a href="/login">Войти</a>
                <a href="/register">Регистрация</a>
            <?php endif; ?>
        </div>
    </div>
</header>