<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Проверка доступна только из терминала.');
}

$root = dirname(__DIR__);
$hasErrors = false;

function installationCheck(
    string $label,
    bool $success
): void {
    global $hasErrors;

    echo ($success ? '[OK] ' : '[FAIL] ')
        . $label
        . PHP_EOL;

    if (!$success) {
        $hasErrors = true;
    }
}

echo 'Проверка окружения cinema-booking'
    . PHP_EOL
    . PHP_EOL;

echo 'PHP: ' . PHP_VERSION . PHP_EOL;

installationCheck(
    'PHP 8.1 или новее',
    version_compare(PHP_VERSION, '8.1.0', '>=')
);

installationCheck(
    'Расширение PDO',
    extension_loaded('PDO')
);

installationCheck(
    'Расширение pdo_mysql',
    extension_loaded('pdo_mysql')
);

installationCheck(
    'Расширение iconv',
    extension_loaded('iconv')
);

installationCheck(
    'Расширение XMLWriter',
    class_exists(XMLWriter::class)
);

installationCheck(
    'Поддержка сессий',
    extension_loaded('session')
);

installationCheck(
    'composer.json существует',
    is_file($root . '/composer.json')
);

installationCheck(
    'composer.lock существует',
    is_file($root . '/composer.lock')
);

installationCheck(
    'Схема базы существует и не пуста',
    is_file($root . '/database/schema.sql')
        && filesize($root . '/database/schema.sql') > 0
);

installationCheck(
    'Точка входа public/index.php существует',
    is_file($root . '/public/index.php')
);

$autoloadPath = $root . '/vendor/autoload.php';

installationCheck(
    'Автозагрузчик Composer существует',
    is_file($autoloadPath)
);

if (is_file($autoloadPath)) {
    require_once $autoloadPath;

    installationCheck(
        'Класс подключения приложения доступен',
        class_exists(\App\Database\Connection::class)
    );

    installationCheck(
        'QR-библиотека доступна',
        class_exists(\BaconQrCode\Writer::class)
    );
}

echo PHP_EOL;

if ($hasErrors) {
    echo 'Есть невыполненные требования.'
        . PHP_EOL;

    exit(1);
}

echo 'Проверенные требования выполнены.'
    . PHP_EOL;

echo 'Подключение к MySQL и наличие администратора '
    . 'этот скрипт не проверяет.'
    . PHP_EOL;

exit(0);