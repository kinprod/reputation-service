<!doctype html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Рейтинг игроков</title>
    <link rel="stylesheet" href="/assets/css/main.css">
</head>

<body>
    <?php require dirname(__DIR__) . '/partials/header.php'; ?>
    <main class="container">
        <h1>Рейтинг: <?= htmlspecialchars($project['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h1>
        <p><a href="/project?slug=<?= rawurlencode($project['slug']) ?>">К проекту</a></p>
        <?php if ($profiles === []): ?>
            <p><?= $page === 1 ? 'В этом проекте пока нет игровых профилей.' : 'На этой странице нет игроков.' ?></p>
        <?php else: ?>
            <ol start="<?= $offset + 1 ?>">
                <?php foreach ($profiles as $item): ?>
                    <li><a href="/profile?id=<?= (int) $item['id'] ?>"><?= htmlspecialchars($item['nickname'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></a> — <?= (int) $item['score'] ?> / 100</li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
        <nav aria-label="Страницы рейтинга">
            <?php if ($page > 1): ?><a href="/ranking?slug=<?= rawurlencode($project['slug']) ?>&amp;page=<?= $page - 1 ?>">Предыдущая</a><?php endif; ?>
            <span>Страница <?= $page ?></span>
            <?php if ($hasNext && $page < 10000): ?><a href="/ranking?slug=<?= rawurlencode($project['slug']) ?>&amp;page=<?= $page + 1 ?>">Следующая</a><?php endif; ?>
        </nav>
    </main>
    <?php require dirname(__DIR__) . '/partials/footer.php'; ?>
</body>

</html>