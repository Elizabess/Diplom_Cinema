<?php

function bookingCreateEscape(string $value): string
{
    return htmlspecialchars(
        $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

function bookingCreatePrice(string $value): int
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
            'Цена места выходит за допустимый диапазон.'
        );
    }

    return $result;
}

function bookingCreateDecimal(int $kopecks): string
{
    return intdiv($kopecks, 100)
        . '.'
        . str_pad(
            (string) ($kopecks % 100),
            2,
            '0',
            STR_PAD_LEFT
        );
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Бронирование выполняется только отправкой формы.');
}

header('Cache-Control: no-store');

$pdo = null;
$draft = null;

try {
    $submittedToken = $_POST['csrf_token'] ?? null;
    $expectedToken = $_SESSION['client_hall_csrf'] ?? null;

    if (
        !is_string($submittedToken)
        || !is_string($expectedToken)
        || !hash_equals($expectedToken, $submittedToken)
    ) {
        throw new RuntimeException(
            'Проверка формы не пройдена. '
            . 'Вернитесь к выбору мест.'
        );
    }

    $requestId = $_POST['booking_request'] ?? null;

    if (
        !is_string($requestId)
        || preg_match('/\A[a-f0-9]{64}\z/', $requestId) !== 1
    ) {
        throw new RuntimeException(
            'Некорректный идентификатор бронирования.'
        );
    }

    $draft = $_SESSION['booking_drafts'][$requestId] ?? null;

    if (
        !is_array($draft)
        || empty($draft['seats'])
        || !is_array($draft['seats'])
    ) {
        throw new RuntimeException(
            'Черновик не найден в этой браузерной сессии. '
            . 'Выберите места заново.'
        );
    }

    $pdo = \App\Database\Connection::get();

    $pdo->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    $engines = $pdo->query(
        "SELECT TABLE_NAME, ENGINE
         FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME IN ('screenings', 'seats', 'tickets')"
    )->fetchAll(PDO::FETCH_KEY_PAIR);

    foreach (['screenings', 'seats', 'tickets'] as $table) {
        if (
            strtolower((string) ($engines[$table] ?? ''))
            !== 'innodb'
        ) {
            throw new RuntimeException(
                'Для бронирования таблицы screenings, '
                . 'seats и tickets должны использовать InnoDB.'
            );
        }
    }

    $pdo->beginTransaction();

    $statement = $pdo->prepare(
        'SELECT
            id,
            hall_id,
            start_at,
            end_at,
            price_standard,
            price_vip,
            is_active,
            halls.is_active AS hall_is_active
        FROM screenings
        WHERE id = :id
        FOR UPDATE'
    );

    $statement->execute([
        'id' => $draft['screening_id'],
    ]);

    $screening = $statement->fetch(PDO::FETCH_ASSOC);

    if ($screening === false) {
        throw new RuntimeException('Сеанс больше не существует.');
    }

    $statement = $pdo->prepare(
        'SELECT seat_id
         FROM tickets
         WHERE screening_id = :screening_id
           AND booking_request = :booking_request
         ORDER BY seat_id
         FOR UPDATE'
    );

    $statement->execute([
        'screening_id' => $draft['screening_id'],
        'booking_request' => $requestId,
    ]);

    $existingSeatIds = array_map(
        'intval',
        $statement->fetchAll(PDO::FETCH_COLUMN)
    );

    $expectedSeatIds = array_map(
        static fn(array
        $seat): int => (int) $seat['id'],
        $draft['seats']
    );

    sort($expectedSeatIds, SORT_NUMERIC);

    if ($existingSeatIds !== []) {
        if ($existingSeatIds !== $expectedSeatIds) {
            throw new RuntimeException(
                'Обнаружен неполный или изменённый результат '
                . 'этой операции. Требуется проверка администратора.'
            );
        }

        $pdo->commit();

        header(
            'Location: /index.php?page=booking_result&request='
            . $requestId,
            true,
            303
        );

        exit;
    }

    if (time() - (int) $draft['created_at'] > 1800) {
        throw new RuntimeException(
            'Прошло больше 30 минут после проверки выбора. '
            . 'Выберите и проверьте места заново.'
        );
    }

    if ((int) $screening['is_active'] !== 1
        || (int) ($screenings['hall_is_active'] ?? 0) !== 1) {
        throw new RuntimeException(
            'Сеанс сейчас недоступен для бронирования.'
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
        || $startDate <= new DateTimeImmutable(
            'now',
            new DateTimeZone('Europe/Moscow')
        )
    ) {
        throw new RuntimeException(
            'Сеанс уже начался или время начала некорректно.'
        );
    }

    if (
        (int) $screening['hall_id'] !== (int) $draft['hall_id']
        || (string) $screening['start_at'] !== $draft['start_at']
        || (string) $screening['end_at'] !== $draft['end_at']
    ) {
        throw new RuntimeException(
            'Данные сеанса изменились. '
            . 'Вернитесь к расписанию и выберите места заново.'
        );
    }

    $prices = [
        'standard' => bookingCreatePrice(
            (string) $screening['price_standard']
        ),
        'vip' => bookingCreatePrice(
            (string) $screening['price_vip']
        ),
    ];

    $loadSeat = $pdo->prepare(
        'SELECT id, hall_id, row_num, seat_number, type
         FROM seats
         WHERE id = :id
         FOR UPDATE'
    );

    $checkTicket = $pdo->prepare(
        'SELECT id
         FROM tickets
         WHERE screening_id = :screening_id
           AND seat_id = :seat_id
         LIMIT 1
         FOR UPDATE'
    );

    foreach ($draft['seats'] as $quotedSeat) {
        $loadSeat->execute([
            'id' => $quotedSeat['id'],
        ]);

        $seat = $loadSeat->fetch(PDO::FETCH_ASSOC);

        if (
            $seat === false
            || (int) $seat['hall_id'] !== (int) $draft['hall_id']
            || (int) $seat['row_num'] !== (int) $quotedSeat['row']
            || (int) $seat['seat_number'] !== (int) $quotedSeat['number']
            || (string) $seat['type'] !== $quotedSeat['type']
        ) {
            throw new RuntimeException(
                'Схема зала изменилась. '
                . 'Выберите места заново.'
            );
        }

        $type = (string) $seat['type'];

        if (
            !isset($prices[$type])
            || $prices[$type] !== (int) $quotedSeat['price']
        ) {
            throw new RuntimeException(
                'Цена выбранных мест изменилась. '
                . 'Нужно заново проверить выбор и сумму.'
            );
        }

        $checkTicket->execute([
            'screening_id' => $draft['screening_id'],
            'seat_id' => $quotedSeat['id'],
        ]);

        if ($checkTicket->fetchColumn() !== false) {
            throw new RuntimeException(
                'Ряд ' . $quotedSeat['row']
                . ', место ' . $quotedSeat['number']
                . ' уже занято. '
                . 'Бронирование не выполнено.'
            );
        }
    }

    $insertTicket = $pdo->prepare(
        'INSERT INTO tickets (
            screening_id,
            seat_id,
            user_id,
            booking_code,
            status,
            price,
            booking_request
         )
         VALUES (
            :screening_id,
            :seat_id,
            NULL,
            :booking_code,
            :status,
            :price,
            :booking_request
         )'
    );

    foreach ($draft['seats'] as $quotedSeat) {
        $insertTicket->execute([
            'screening_id' => $draft['screening_id'],
            'seat_id' => $quotedSeat['id'],
            'booking_code' => bin2hex(random_bytes(32)),
            'status' => 'reserved',
            'price' => bookingCreateDecimal(
                (int) $quotedSeat['price']
            ),
            'booking_request' => $requestId,
        ]);
    }

    $pdo->commit();

    header(
        'Location: /index.php?page=booking_result&request='
        . $requestId,
        true,
        303
    );

    exit;

} catch (Throwable $exception) {
    if ($pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log(
        'Ошибка бронирования: '
        . $exception->getMessage()
    );

    if (
        $exception instanceof RuntimeException
        && !($exception instanceof PDOException)
    ) {
        http_response_code(409);
        $message = $exception->getMessage();
    } else {
        http_response_code(500);

        $message =
            'Не удалось завершить запрос. '
            . 'Можно безопасно повторно отправить '
            . 'то же подтверждение: обработчик проверит '
            . 'существующий результат.';
    }

    echo '<!doctype html><html lang="ru"><head>';
    echo '<meta charset="UTF-8">';
    echo '<title>Результат бронирования</title>';
    echo '</head><body>';
    echo '<h1>Бронирование не подтверждено на этой странице</h1>';
    echo '<p>' . bookingCreateEscape($message) . '</p>';

    if (is_array($draft)) {
        echo '<p><a href="/index.php?page=hall&screening_id='
            . (int) $draft['screening_id']
            . '">Заново открыть схему</a></p>';
    }

    echo '<p><a href="/index.php?page=schedule">';
    echo 'Вернуться к расписанию';
    echo '</a></p>';
    echo '</body></html>';
}