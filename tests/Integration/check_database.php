<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Database\PdoFactory;
use App\Infrastructure\Persistence\Database\TransactionManager;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

try {
    $connection = PdoFactory::create();

    $databaseName = $connection
        ->query('SELECT DATABASE()')
        ->fetchColumn();

    $serverVersion = $connection
        ->query('SELECT VERSION()')
        ->fetchColumn();

    $tableCount = $connection
        ->query(
            'SELECT COUNT(*)
             FROM information_schema.tables
             WHERE table_schema = DATABASE()'
        )
        ->fetchColumn();

    $transactionManager = new TransactionManager($connection);

    $transactionResult = $transactionManager->run(
        static function () use ($connection): int {
            return (int) $connection
                ->query('SELECT 1')
                ->fetchColumn();
        }
    );

    echo 'Подключение к базе данных установлено.' . PHP_EOL;
    echo 'База данных: ' . $databaseName . PHP_EOL;
    echo 'Версия MySQL: ' . $serverVersion . PHP_EOL;
    echo 'Количество таблиц: ' . $tableCount . PHP_EOL;
    echo 'Проверка транзакции: ' . $transactionResult . PHP_EOL;
} catch (Throwable $exception) {
    fwrite(
        STDERR,
        'Ошибка проверки базы данных: ' . $exception->getMessage() . PHP_EOL
    );

    exit(1);
}