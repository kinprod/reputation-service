<!doctype html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Модерация</title>
    <link rel="stylesheet" href="/assets/css/main.css">
</head>

<body>
    <main class="container">
        <h1>Модерация</h1>
        <p><a href="/">На главную</a></p>
        <h2>Жалобы на рассмотрении</h2>
        <?php if ($reports === []): ?>
            <p>Новых жалоб нет.</p>
        <?php endif; ?>
        <?php foreach ($reports as $report): ?>
            <article>
                <h3>Жалоба № <?= (int) $report['id'] ?> на отзыв № <?= (int) $report['review_id'] ?></h3>
                <p>Заявитель: <?= htmlspecialchars($report['reporter'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                <p>Причина: <?= htmlspecialchars($report['reason'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                <p>Описание: <?= nl2br(htmlspecialchars($report['description'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) ?></p>
                <p>Профиль: <?= htmlspecialchars($report['nickname'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                <p>Отзыв: <?= nl2br(htmlspecialchars($report['comment'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) ?></p>
                <form method="post" action="/admin/reports/handle">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                    <input type="hidden" name="report_id" value="<?= (int) $report['id'] ?>">
                    <button type="submit" name="action" value="RESOLVE">Удовлетворить</button>
                    <button type="submit" name="action" value="REJECT">Отклонить</button>
                </form>
            </article>
        <?php endforeach; ?>
        <h2>Последние 200 отзывов</h2>
        <?php foreach ($reviews as $review): ?>
            <article>
                <h3>Отзыв № <?= (int) $review['id'] ?>: <?= htmlspecialchars($review['nickname'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h3>
                <p>Автор: <?= htmlspecialchars($review['username'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                <p>Оценка: <?= htmlspecialchars($review['rating'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                <p><?= nl2br(htmlspecialchars($review['comment'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) ?></p>
                <p>Состояние: <?= $review['deleted_at'] !== null ? 'удалён' : ((int) $review['is_hidden'] === 1 ? 'скрыт' : 'опубликован') ?></p>
                <form method="post" action="/admin/reviews/moderate">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                    <input type="hidden" name="review_id" value="<?= (int) $review['id'] ?>">
                    <label>Причина <input type="text" name="reason" maxlength="2000"></label>
                    <?php if ($review['deleted_at'] === null && (int) $review['is_hidden'] === 0): ?>
                        <button type="submit" name="action" value="HIDE">Скрыть</button>
                    <?php endif; ?>
                    <?php if ($review['deleted_at'] === null): ?>
                        <button type="submit" name="action" value="DELETE">Удалить</button>
                    <?php endif; ?>
                    <?php if ($review['deleted_at'] !== null || (int) $review['is_hidden'] === 1): ?>
                        <button type="submit" name="action" value="RESTORE">Восстановить</button>
                    <?php endif; ?>
                </form>
            </article>
        <?php endforeach; ?>
        <h2>Последние действия модераторов</h2>
        <?php if ($actions === []): ?><p>Действий пока нет.</p><?php endif; ?>
        <?php foreach ($actions as $item): ?>
            <p><?= htmlspecialchars($item['created_at'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> — <?= htmlspecialchars($item['username'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> — <?= htmlspecialchars($item['action'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> — отзыв № <?= (int) $item['review_id'] ?><?= $item['report_id'] !== null ? ', жалоба № ' . (int) $item['report_id'] : '' ?> — <?= htmlspecialchars($item['reason'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
        <?php endforeach; ?>
    </main>
    <?php require dirname(__DIR__) . '/partials/footer.php'; ?>
</body>

</html>