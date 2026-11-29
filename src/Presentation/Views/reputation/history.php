<!doctype html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>История репутации</title>
    <link rel="stylesheet" href="/assets/css/main.css">
</head>

<body>
    <?php require dirname(__DIR__) . '/partials/header.php'; ?>
    <main class="container">
        <h1>История репутации: <?= htmlspecialchars($profile['nickname'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h1>
        <p>Проект: <?= htmlspecialchars($profile['project_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
        <p>Текущая репутация: <?= (int) $profile['score'] ?> / 100</p>
        <p><a href="/profile?id=<?= (int) $profile['id'] ?>">К профилю</a></p>
        <?php if ($history === []): ?>
            <p><?= $page === 1 ? 'Изменений репутации пока нет.' : 'На этой странице нет записей.' ?></p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Дата и время</th>
                        <th>Причина</th>
                        <th>Было</th>
                        <th>Стало</th>
                        <th>Изменение</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($history as $item): ?>
                        <tr>
                            <td><?= htmlspecialchars($item['created_at'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($reasons[$item['reason']] ?? 'Изменение репутации', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                            <td><?= (int) $item['previous_score'] ?></td>
                            <td><?= (int) $item['new_score'] ?></td>
                            <td><?= (int) $item['delta'] > 0 ? '+' : '' ?><?= (int) $item['delta'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
        <nav aria-label="Страницы истории">
            <?php if ($page > 1): ?><a href="/reputation/history?id=<?= (int) $profile['id'] ?>&amp;page=<?= $page - 1 ?>">Предыдущая</a><?php endif; ?>
            <span>Страница <?= $page ?></span>
            <?php if ($hasNext && $page < 10000): ?><a href="/reputation/history?id=<?= (int) $profile['id'] ?>&amp;page=<?= $page + 1 ?>">Следующая</a><?php endif; ?>
        </nav>
    </main>
    <?php require dirname(__DIR__) . '/partials/footer.php'; ?>
</body>

</html>