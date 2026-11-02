<?php

function clientTicketEscape(string $value): string
{
    return htmlspecialchars(
        $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

function clientTicketDate(string $value): string
{
    $date = DateTimeImmutable::createFromFormat(
        '!Y-m-d H:i:s',
        $value,
        new DateTimeZone('Europe/Moscow')
    );

    if (
        $date === false
        || $date->format('Y-m-d H:i:s') !== $value
    ) {
        return $value;
    }

    return $date->format('d.m.Y H:i');
}

function clientTicketMoney(?string $value): string
{
    if ($value === null) {
        return 'Цена не сохранена';
    }

    if (
        preg_match(
            '/\A([0-9]{1,8})\.([0-9]{2})\z/',
            $value,
            $matches
        ) !== 1
    ) {
        throw new RuntimeException(
            'У билета некорректная сохранённая цена.'
        );
    }

    $kopecks =
        (int) $matches[1] * 100
        + (int) $matches[2];

    return number_format(
        $kopecks / 100,
        2,
        ',',
        ' '
    ) . ' ₽';
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method !== 'GET') {
    http_response_code(405);
    header('Allow: GET');

    exit('Метод запроса не поддерживается.');
}

header('Cache-Control: no-store, private');
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex, nofollow, noarchive');
header('X-Content-Type-Options: nosniff');

$ticket = null;
$error = '';
$ticketUrl = '';
$ticketPrice = '';
$ticketStatusText = '';
$ticketSeatType = '';

$code = $_GET['code'] ?? null;

try {
    if ($code !== null) {
        if (
            !is_string($code)
            || preg_match('/\A[a-f0-9]{64}\z/', $code) !== 1
        ) {
            http_response_code(404);
            $error = 'Билет не найден. Проверьте код или ссылку.';
        } else {
            $pdo = \App\Database\Connection::get();

            $pdo->setAttribute(
                PDO::ATTR_ERRMODE,
                PDO::ERRMODE_EXCEPTION
            );

            $statement = $pdo->prepare(
                'SELECT
                    tickets.id,
                    tickets.booking_code,
                    tickets.status,
                    tickets.price,
                    tickets.created_at,
                    screenings.start_at,
                    screenings.end_at,
                    screenings.is_active AS screening_is_active,
                    movies.title AS movie_title,
                    halls.name AS hall_name,
                    seats.row_num,
                    seats.seat_number,
                    seats.type AS seat_type
                 FROM tickets
                 INNER JOIN screenings
                    ON screenings.id = tickets.screening_id
                 INNER JOIN movies
                    ON movies.id = screenings.movie_id
                 INNER JOIN seats
                    ON seats.id = tickets.seat_id
                 INNER JOIN halls
                    ON halls.id = screenings.hall_id
                 WHERE tickets.booking_code = :booking_code
                   AND seats.hall_id = screenings.hall_id
                 LIMIT 1'
            );

            $statement->execute([
                'booking_code' => $code,
            ]);

            $loadedTicket = $statement->fetch(
                PDO::FETCH_ASSOC
            );

            if ($loadedTicket === false) {
                http_response_code(404);

                $error =
                    'Билет не найден. Проверьте код или ссылку.';
            } else {
                $ticketPrice = clientTicketMoney(
                    $loadedTicket['price'] === null
                        ? null
                        : (string) $loadedTicket['price']
                );

                $ticketStatusText =
                    (string) $loadedTicket['status'] === 'reserved'
                        ? 'Забронирован'
                        : (string) $loadedTicket['status'];

                $ticketSeatType = match (
                    (string) $loadedTicket['seat_type']
                )
                {
                    'standard' => 'Обычное',
                    'vip' => 'VIP',
                    default => 'Неизвестный тип',
                };

                $ticketUrl =
                    '/index.php?page=ticket&code='
                    . rawurlencode(
                        (string) $loadedTicket['booking_code']
                    );

                $ticket = $loadedTicket;
            }
        }
    }

} catch (Throwable $exception) {
    error_log(
        'Ошибка страницы билета: '
        . $exception->getMessage()
    );

    http_response_code(500);

    $ticket = null;
    $error =
        'Не удалось загрузить билет. Попробуйте позже.';
}

require dirname(__DIR__, 2)
    . '/resources/views/client/ticket.php';



