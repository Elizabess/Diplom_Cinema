<?php

function bookingResultEscape(string $value): string
{
    return htmlspecialchars(
        $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

function bookingResultMoney(string $value): string
{
    return number_format(
        (float) $value,
        2,
        ',',
        ' '
    ) . ' ₽';
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    exit('Метод запроса не поддерживается.');
}

header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');

try {
    $requestId = $_GET['request'] ?? null;

    if (
        !is_string($requestId)
        || preg_match('/\A[a-f0-9]{64}\z/', $requestId) !== 1
    ) {
        throw new RuntimeException(
            'Некорректный идентификатор результата.'
        );
    }

    $draft = $_SESSION['booking_drafts'][$requestId] ?? null;

    if (!is_array($draft)) {
        http_response_code(403);

        throw new RuntimeException(
            'Этот результат недоступен в текущей '
            . 'браузерной сессии.'
        );
    }

    $pdo = \App\Database\Connection::get();

    $pdo->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    $statement = $pdo->prepare(
        'SELECT
            tickets.id,
            tickets.seat_id,
            tickets.booking_code,
            tickets.status,
            tickets.price,
            seats.row_num,
            seats.seat_number,
            seats.type
         FROM tickets
         INNER JOIN seats
            ON seats.id = tickets.seat_id
         WHERE tickets.screening_id = :screening_id
           AND tickets.booking_request = :booking_request
         ORDER BY seats.row_num, seats.seat_number'
    );

    $statement->execute([
        'screening_id' => $draft['screening_id'],
        'booking_request' => $requestId,
    ]);

    $tickets = $statement->fetchAll(PDO::FETCH_ASSOC);

    if ($tickets === []) {
        throw new RuntimeException(
            'Сохранённые билеты для этой операции не найдены.'
        );
    }

    $actualIds = array_map(
        static fn(array $ticket): int => (int) $ticket['seat_id'],
        $tickets
    );

    $expectedIds = array_map(
        static fn(array $seat): int => (int) $seat['id'],
        $draft['seats']
    );

    sort($actualIds, SORT_NUMERIC);
    sort($expectedIds, SORT_NUMERIC);

    if ($actualIds !== $expectedIds) {
        throw new RuntimeException(
            'Результат операции требует проверки администратора.'
        );
    }

    $totalKopecks = 0;

    foreach ($tickets as $ticket) {
        $price = (string) $ticket['price'];

        if (
            preg_match(
                '/\A([0-9]+)\.([0-9]{2})\z/',
                $price,
                $matches
            ) !== 1
        ) {
            throw new RuntimeException(
                'Не найдена сохранённая цена билета.'
            );
        }

        $totalKopecks +=
            (int) $matches[1] * 100
            + (int) $matches[2];
    }

    require dirname(__DIR__, 2)
        . '/resources/views/client/booking_result.php';

} catch (Throwable $exception) {
    error_log(
        'Ошибка результата бронирования: '
        . $exception->getMessage()
    );

    if (
        $exception instanceof RuntimeException
        && !($exception instanceof PDOException)
    ) {
        if (http_response_code() < 400) {
            http_response_code(409);
        }

        $message = $exception->getMessage();
    } else {
        http_response_code(500);
        $message = 'Не удалось загрузить результат бронирования.';
    }

    echo '<!doctype html><html lang="ru"><head>';
    echo '<meta charset="UTF-8"><title>Бронирование</title>';
    echo '</head><body>';
    echo '<h1>Результат недоступен</h1>';
    echo '<p>' . bookingResultEscape($message) . '</p>';
    echo '<p><a href="/index.php?page=schedule">';
    echo 'Открыть расписание';
    echo '</a></p>';
    echo '</body></html>';
}