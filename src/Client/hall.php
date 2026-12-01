<?php

function clientHallEscape(string $value): string
{
    return htmlspecialchars(
        $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

function clientHallDate(string $value): string
{
    $date = DateTimeImmutable::createFromFormat(
        '!Y-m-d H:i:s',
        $value,
        new DateTimeZone('Europe/Moscow')
    );

    return $date === false
        ? $value
        : $date->format('d.m.Y H:i');
}

function clientHallPriceToKopecks(string $value): int
{
    if (
        preg_match(
            '/\A([0-9]{1,7})(?:\.([0-9]{1,2}))?\z/',
            $value,
            $matches
        ) !== 1
    ) {
        throw new RuntimeException(
            'У сеанса некорректная цена.'
        );
    }

    $rubles = (int) $matches[1];

    $kopecks = (int) str_pad(
        $matches[2] ?? '',
        2,
        '0'
    );

    $result = $rubles * 100 + $kopecks;

    if ($result < 1 || $result > 1000000) {
        throw new RuntimeException(
            'Цена места должна быть больше нуля '
            . 'и не превышать 10000 рублей.'
        );
    }

    return $result;
}

function clientHallMoney(int $kopecks): string
{
    return number_format(
        $kopecks / 100,
        2,
        ',',
        ' '
    ) . ' ₽';
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if (!in_array($method, ['GET', 'POST'], true)) {
    http_response_code(405);
    header('Allow: GET, POST');

    exit('Метод запроса не поддерживается.');
}

header('Cache-Control: no-store');

$screeningId = filter_var(
    $_GET['screening_id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if ($screeningId === false || $screeningId === null) {
    http_response_code(400);

    echo '<!doctype html><html lang="ru"><head>';
    echo '<meta charset="UTF-8">';
    echo '<title>Выберите сеанс</title>';
    echo '</head><body>';
    echo '<h1>Сначала выберите сеанс</h1>';
    echo '<p><a href="/index.php?page=schedule">';
    echo 'Открыть расписание';
    echo '</a></p>';
    echo '</body></html>';

    return;
}

if (
    !isset($_SESSION['client_hall_csrf'])
    || !is_string($_SESSION['client_hall_csrf'])
) {
    $_SESSION['client_hall_csrf'] = bin2hex(
        random_bytes(32)
    );
}

$csrfToken = $_SESSION['client_hall_csrf'];

$errors = [];
$selectedIds = [];
$selectionSummary = [];
$totalKopecks = 0;
$previewReady = false;

try {
    $pdo = \App\Database\Connection::get();

    $pdo->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    $statement = $pdo->prepare(
        'SELECT
            screenings.id,
            screenings.hall_id,
            screenings.start_at,
            screenings.end_at,
            screenings.price_standard,
            screenings.price_vip,
            screenings.is_active,
            movies.title AS movie_title,
            halls.is_active AS hall_is_active,
            halls.name AS hall_name,
            halls.rows_count,
            halls.seats_per_row_count
         FROM screenings
         INNER JOIN movies
            ON movies.id = screenings.movie_id
         INNER JOIN halls
            ON halls.id = screenings.hall_id
         WHERE screenings.id = :id'
    );

    $statement->execute([
        'id' => $screeningId,
    ]);

    $screening = $statement->fetch(PDO::FETCH_ASSOC);

    if ($screening === false) {
        http_response_code(404);

        throw new RuntimeException(
            'Сеанс не найден.'
        );
    }

    if (
        (int) $screening['is_active'] !== 1
        || (int) ($screening['hall_is_active'] ?? 0) !== 1
        ) {
            http_response_code(409);

            throw new RuntimeException(
                'Сеанс сейчас недоступен.'
            );
    }

    $startDate = DateTimeImmutable::createFromFormat(
        '!Y-m-d H:i:s',
        (string) $screening['start_at'],
        new DateTimeZone('Europe/Moscow')
    );

    if (
        $startDate === false
        || $startDate->format('Y-m-d H:i:s')
            !== (string) $screening['start_at']
    ) {
        throw new RuntimeException(
            'У сеанса некорректное время начала.'
        );
    }

    $now = new DateTimeImmutable(
        'now',
        new
        DateTimeZone('Europe/Moscow')
    );

    if ($startDate <= $now) {
        http_response_code(409);

        throw new RuntimeException(
            'Сеанс уже начался. Выберите другой сеанс.'
        );
    }

    $rowsCount = (int) $screening['rows_count'];

    $seatsPerRow = (int) $screening['seats_per_row_count'];

    if (
        $rowsCount < 1
        || $rowsCount > 30
        || $seatsPerRow < 1
        || $seatsPerRow > 30
    ) {
        throw new RuntimeException(
            'Размеры зала не поддерживаются редактором.'
        );
    }

    $prices = [
        'standard' => clientHallPriceToKopecks(
            (string) $screening['price_standard']
        ),
        'vip' => clientHallPriceToKopecks(
            (string) $screening['price_vip']
        ),
    ];

    $statement = $pdo->prepare(
        'SELECT
            id,
            row_num,
            seat_number,
            type
         FROM seats
         WHERE hall_id = :hall_id
         ORDER BY row_num, seat_number'
    );

    $statement->execute([
        'hall_id' => $screening['hall_id'],
    ]);

    $seats = $statement->fetchAll(PDO::FETCH_ASSOC);

    if ($seats === []) {
        throw new RuntimeException(
            'Для этого зала пока не сохранена схема мест.'
        );
    }

    $statement = $pdo->prepare(
        'SELECT seat_id
         FROM tickets
         WHERE screening_id = :screening_id'
    );

    $statement->execute([
        'screening_id' => $screeningId,
    ]);

    $occupiedIds = [];

    foreach (
        $statement->fetchAll(PDO::FETCH_COLUMN) as $seatId
    ) {
        $occupiedIds[(int) $seatId] = true;
    }

    $seatsById = [];
    $seatsByPosition = [];

    foreach ($seats as $seat) {
        $id = (int) $seat['id'];
        $row = (int) $seat['row_num'];
        $number = (int) $seat['seat_number'];
        $type = (string) $seat['type'];

        $position = $row . ':' . $number;

        if (
            $row < 1
            || $row > $rowsCount
            || $number < 1
            || $number > $seatsPerRow
            || !isset($prices[$type])
            || isset($seatsByPosition[$position])
        ) {
            throw new RuntimeException(
                'В схеме зала есть некорректные позиции '
                . 'или неизвестные типы кресел.'
            );
        }

        $normalizedSeat = [
            'id' => $id,
            'row' => $row,
            'number' => $number,
            'type' => $type,
            'price' => $prices[$type],
            'occupied' => isset($occupiedIds[$id]),
        ];

        $seatsById[$id] = $normalizedSeat;

        $seatsByPosition[$position] = $normalizedSeat;
    }

    if ($method === 'POST') {
        $token = $_POST['csrf_token'] ?? null;

        if (
            !is_string($token)
            || !hash_equals($csrfToken, $token)
        ) {
            http_response_code(403);

            throw new RuntimeException(
                'Проверка формы не пройдена. '
                . 'Откройте страницу заново.'
            );
        }

        $submittedSeats = $_POST['seat_ids'] ?? [];

        if (
            !is_array($submittedSeats)
            || count($submittedSeats) < 1
            || count($submittedSeats) > count($seats)
        ) {
            $errors[] =
                'Выберите хотя бы одно свободное кресло.';
        } else {
            $seen = [];

            foreach ($submittedSeats as $value) {
                if (!is_string($value)) {
                    $errors[] =
                        'Получен некорректный список мест.';

                    break;
                }

                $seatId = filter_var(
                    $value,
                    FILTER_VALIDATE_INT,
                    ['options' => ['min_range' => 1]]
                );

                if (
                    $seatId === false
                    || isset($seen[$seatId])
                    || !isset($seatsById[$seatId])
                ) {
                    $errors[] =
                        'Одно из мест не принадлежит этому залу '
                        . 'или указано повторно.';

                    break;
                }

                $seen[$seatId] = true;

                $seat = $seatsById[$seatId];

                if ($seat['occupied']) {
                    $errors[] =
                        'Ряд ' . $seat['row']
                        . ', место ' . $seat['number']
                        . ' уже занято. Выберите другое.';

                    continue;
                }

                $selectedIds[] = $seatId;
            }

            if ($errors === []) {
                foreach ($selectedIds as $seatId) {
                    $seat = $seatsById[$seatId];

                    $selectionSummary[] = $seat;

                    $totalKopecks += $seat['price'];
                }

                $previewReady = true;

                $bookingRequest = bin2hex(
                    random_bytes(32)
                );

                $draftSeats = [];

                foreach ($selectionSummary as $seat) {
                    $draftSeats[] = [
                        'id' => $seat['id'],
                        'row' => $seat['row'],
                        'number' => $seat['number'],
                        'type' => $seat['type'],
                        'price' => $seat['price'],
                    ];
                }

                usort(
                    $draftSeats,
                    static fn(array $a, array $b): int =>
                        $a['id'] <=> $b['id']
                );

                $_SESSION['booking_drafts'][$bookingRequest] = [
                    'screening_id' => (int) $screeningId,
                    'hall_id' => (int) $screening['hall_id'],
                    'movie_title' => (string) $screening['movie_title'],
                    'hall_name' => (string) $screening['hall_name'],
                    'start_at' => (string) $screening['start_at'],
                    'end_at' => (string) $screening['end_at'],
                    'seats' => $draftSeats,
                    'created_at' => time(),
                ];
            }
        }
    }

    $selectedLookup = array_fill_keys(
        $selectedIds,
        true
    );

    require dirname(__DIR__, 2)
        . '/resources/views/client/hall.php';

} catch (Throwable $exception) {
    error_log(
        'Ошибка клиентской схемы зала: '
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

        $message =
            'Не удалось загрузить схему зала. '
            . 'Попробуйте позже.';
    }

    echo '<!doctype html><html lang="ru"><head>';
    echo '<meta charset="UTF-8">';
    echo '<title>Выбор мест</title>';
    echo '</head><body>';
    echo '<h1>Схема недоступна</h1>';
    echo '<p>' . clientHallEscape($message) . '</p>';
    echo '<p><a href="/index.php?page=schedule">';
    echo 'Вернуться к расписанию';
    echo '</a></p>';
    echo '</body></html>';
}