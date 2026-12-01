<?php

declare(strict_types=1);

if (!function_exists('requireAdmin')) {
    http_response_code(403);
    exit('Откройте страницу через приложение.');
}

requireAdmin();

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

    $pdo->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    $statement = $pdo->prepare(
        'SELECT id
         FROM halls
         WHERE id = :id
         LIMIT 1'
    );

    $statement->execute(['id' => $hallId]);

    if ($statement->fetchColumn() === false) {
        $_SESSION['halls_error'] = 'Зал не найден.';

        header('Location: /?page=admin_halls', true, 303);
        exit;
    }

    $statement = $pdo->prepare(
        'SELECT id
         FROM screenings
         WHERE hall_id = :hall_id
         LIMIT 1'
    );

    $statement->execute(['hall_id' => $hallId]);

    if ($statement->fetchColumn() !== false) {
        $_SESSION['halls_error'] =
            'Нельзя удалить зал: в нём есть сеансы. '
            . 'Сначала удалите сеансы.';

        header('Location: /?page=admin_halls', true, 303);
        exit;
    }

    $statement = $pdo->prepare(
        'SELECT tickets.id
         FROM tickets
         INNER JOIN seats
             ON seats.id = tickets.seat_id
         WHERE seats.hall_id = :hall_id
         LIMIT 1'
    );

    $statement->execute(['hall_id' => $hallId]);

    if ($statement->fetchColumn() !== false) {
        $_SESSION['halls_error'] =
            'Нельзя удалить зал: по нему есть проданные билеты.';

        header('Location: /?page=admin_halls', true, 303);
        exit;
    }

    $pdo->beginTransaction();

    $statement = $pdo->prepare(
        'DELETE FROM seats
         WHERE hall_id = :hall_id'
    );

    $statement->execute(['hall_id' => $hallId]);

    $statement = $pdo->prepare(
        'DELETE FROM halls
         WHERE id = :id'
    );

    $statement->execute(['id' => $hallId]);

    $pdo->commit();

    $_SESSION['halls_notice'] = 'Зал удалён.';
} catch (Throwable $exception) {
    if (
        isset($pdo)
        && $pdo instanceof PDO
        && $pdo->inTransaction()
    ) {
        $pdo->rollBack();
    }

    error_log(
        'Ошибка удаления зала: '
        . $exception->getMessage()
    );

    $_SESSION['halls_error'] =
        'Не удалось удалить зал. '
        . 'Подробности — в терминале PHP-сервера.';
}

header('Location: /?page=admin_halls', true, 303);
exit;