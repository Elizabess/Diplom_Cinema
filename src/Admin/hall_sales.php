<?php

declare(strict_types=1);

$hallId = filter_var(
    $_GET['id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if ($hallId === false || $hallId === null) {
    http_response_code(400);
    exit('Некорректный номер зала.');
}

try {
    $pdo = \App\Database\Connection::get();

    if ($page === 'admin_hall_open_sales') {
        $statement = $pdo->prepare(
            'UPDATE halls
             SET is_active = 1
             WHERE id = :id'
        );
    } else {
        $statement = $pdo->prepare(
            'UPDATE halls
             SET is_active = 0
             WHERE id = :id'
        );
    }

    $statement->execute([
        'id' => $hallId,
    ]);
} catch (Throwable $exception) {
    error_log(
        'Ошибка изменения статуса продаж зала: '
        . $exception->getMessage()
    );

    http_response_code(500);
    exit('Не удалось изменить статус продаж зала.');
}

header('Location: /?page=admin_halls', true, 303);
exit;