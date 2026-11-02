<?php

declare(strict_types=1);

$localConfigPath = __DIR__ . '/database.local.php';

if (!is_file($localConfigPath)) {
    throw new RuntimeException(
        'Не найден config/database.local.php. '
        . 'Создайте его по образцу config/database.example.php.'
    );
}

$config = require $localConfigPath;

if (!is_array($config)) {
    throw new RuntimeException(
        'config/database.local.php должен возвращать массив настроек.'
    );
}

$requiredKeys = [
    'host',
    'port',
    'dbname',
    'username',
    'password',
];

foreach ($requiredKeys as $key) {
    if (
        !array_key_exists($key, $config)
        || !is_string($config[$key])
    ) {
        throw new RuntimeException(
            'В локальной конфигурации отсутствует '
            . 'или некорректно задан параметр: '
            . $key
        );
    }
}

if (
    $config['host'] === ''
    || $config['dbname'] === ''
    || $config['username'] === ''
) {
    throw new RuntimeException(
        'Адрес сервера, имя базы и пользователь '
        . 'не должны быть пустыми.'
    );
}

$port = filter_var(
    $config['port'],
    FILTER_VALIDATE_INT,
    [
        'options' => [
            'min_range' => 1,
            'max_range' => 65535,
        ],
    ]
);

if ($port === false) {
    throw new RuntimeException(
        'Некорректный порт MySQL.'
    );
}

$dsn = sprintf(
    'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
    $config['host'],
    $port,
    $config['dbname']
);

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

return new PDO(
    $dsn,
    $config['username'],
    $config['password'],
    $options
);