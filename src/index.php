<?php

declare(strict_types=1);

echo '<h1>Тест окружения</h1>';
echo '<p>PHP ' . PHP_VERSION . '</p>';

try {
    $database = new PDO(
        'mysql:host=' . getenv('DB_HOST')
            . ';port=' . getenv('DB_PORT')
            . ';dbname=' . getenv('DB_NAME')
            . ';charset=utf8mb4',
        getenv('DB_USER'),
        getenv('DB_PASSWORD'),
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]
    );

    $version = $database->query('SELECT VERSION()')->fetchColumn();

    echo '<p>БД подключена успешно</p>';
    echo '<p>Версия базы: '
        . htmlspecialchars((string) $version, ENT_QUOTES, 'UTF-8')
        . '</p>';
} catch (PDOException $exception) {
    http_response_code(500);

    echo '<p>Не удалось подключиться к БД.</p>';
    echo '<pre>'
        . htmlspecialchars($exception->getMessage(), ENT_QUOTES, 'UTF-8')
        . '</pre>';
}