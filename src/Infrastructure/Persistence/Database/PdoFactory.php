<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Database;

use PDO;
use RuntimeException;

final class PdoFactory
{
    public static function create(): PDO
    {
        $host = self::getRequiredEnv('DB_HOST');
        $port = self::getRequiredEnv('DB_PORT');
        $database = self::getRequiredEnv('DB_DATABASE');
        $username = self::getRequiredEnv('DB_USERNAME');
        $password = self::getRequiredEnv('DB_PASSWORD');

        if (
            !ctype_digit($port)
            || (int) $port < 1
            || (int) $port > 65535
        ) {
            throw new RuntimeException('Некорректное значение DB_PORT.');
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $host,
            $port,
            $database
        );

        return new PDO(
            $dsn,
            $username,
            $password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
    }

    private static function getRequiredEnv(string $name): string
    {
        $value = getenv($name);

        if ($value === false || $value === '') {
            throw new RuntimeException(
                sprintf('Не задана переменная окружения %s.', $name)
            );
        }

        return $value;
    }
}