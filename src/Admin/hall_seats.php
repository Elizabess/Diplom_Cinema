<?php

if (!function_exists('requireAdmin')) {
    http_response_code(403);
    exit('Откройте редактор через приложение.');
}

requireAdmin();

function schemeEscape(string $value): string
{
    return htmlspecialchars(
        $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

function schemeLoadSeats(PDO $pdo, int $hallId): array
{
    $statement = $pdo->prepare(
        'SELECT id, row_num, seat_number, type
         FROM seats
         WHERE hall_id = :hall_id
         ORDER BY row_num, seat_number, id'
    );

    $statement->execute(['hall_id' => $hallId]);

    return $statement->fetchAll(PDO::FETCH_ASSOC);
}

function schemeVersion(array $hall, array $seats): string
{
    return hash(
        'sha256',
        json_encode(
            [
                (int) $hall['rows_count'],
                (int) $hall['seats_per_row_count'],
                $seats,
            ],
            JSON_THROW_ON_ERROR
        )
    );
}

function schemeHasRelatedData(PDO $pdo, int $hallId): bool
{
    $statement = $pdo->prepare(
        'SELECT id
         FROM screenings
         WHERE hall_id = :hall_id
         LIMIT 1'
    );

    $statement->execute(['hall_id' => $hallId]);

    if ($statement->fetchColumn() !== false) {
        return true;
    }

    $statement = $pdo->prepare(
        'SELECT tickets.id
         FROM tickets
         INNER JOIN seats ON seats.id = tickets.seat_id
         WHERE seats.hall_id = :hall_id
         LIMIT 1'
    );

    $statement->execute(['hall_id' => $hallId]);

    return $statement->fetchColumn() !== false;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if (!in_array($method, ['GET', 'POST'], true)) {
    http_response_code(405);
    header('Allow: GET, POST');
    exit('Метод запроса не поддерживается.');
}

$hallId = filter_var(
    $_GET['id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if ($hallId === false || $hallId === null) {
    http_response_code(400);
    exit('Некорректный номер зала.');
}

if (
    !isset($_SESSION['scheme_csrf_token'])
    || !is_string($_SESSION['scheme_csrf_token'])
) {
    $_SESSION['scheme_csrf_token'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['scheme_csrf_token'];
$pdo = null;

try {
    $pdo = \App\Database\Connection::get();

    $pdo->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    $statement = $pdo->prepare(
        'SELECT id, name, rows_count, seats_per_row_count
         FROM halls
         WHERE id = :id'
    );

    $statement->execute(['id' => $hallId]);

    $hall = $statement->fetch(PDO::FETCH_ASSOC);

    if ($hall === false) {
        http_response_code(404);
        exit('Зал не найден.');
    }

    $rowsCount = (int) $hall['rows_count'];
    $seatsPerRow = (int) $hall['seats_per_row_count'];

    if (
        $rowsCount < 1
        || $rowsCount > 30
        || $seatsPerRow < 1
        || $seatsPerRow > 30
    ) {
        throw new RuntimeException(
            'Редактор поддерживает от 1 до 30 рядов '
            . 'и от 1 до 30 позиций в ряду.'
        );
    }

    $seats = schemeLoadSeats($pdo, $hallId);
    $version = schemeVersion($hall, $seats);

    $existingSeats = [];

    foreach ($seats as $seat) {
        $row = (int) $seat['row_num'];
        $number = (int) $seat['seat_number'];
        $key = $row . ':' . $number;

        if (
            $row < 1
            || $row > $rowsCount
            || $number < 1
            || $number > $seatsPerRow
            || isset($existingSeats[$key])
            || !in_array($seat['type'], ['standard', 'vip'], true)
        ) {
            throw new RuntimeException(
                'В существующих местах есть неизвестный тип, '
                . 'повтор позиции или координаты вне размеров зала. '
                . 'Данные автоматически не исправляются.'
            );
        }

        $existingSeats[$key] = $seat;
    }

    $locked = schemeHasRelatedData($pdo, $hallId);

    if ($method === 'POST') {
        $submittedToken = $_POST['csrf_token'] ?? null;

        if (
            !is_string($submittedToken)
            || !hash_equals($csrfToken, $submittedToken)
        ) {
            throw new RuntimeException(
                'Проверка формы не пройдена. '
                . 'Заново откройте редактор.'
            );
        }

        $rawLayout = $_POST['layout'] ?? null;
        $submittedVersion = $_POST['version'] ?? null;

        if (
            !is_string($rawLayout)
            || strlen($rawLayout) > 150000
            || !is_string($submittedVersion)
        ) {
            throw new RuntimeException(
                'Получены некорректные данные формы.'
            );
        }

        try {
            $layout = json_decode(
                $rawLayout,
                true,
                32,
                JSON_THROW_ON_ERROR
            );
        } catch (JsonException $exception) {
            throw new RuntimeException(
                'Не удалось прочитать схему. '
                . 'Заново откройте редактор.'
            );
        }

        if (
            !is_array($layout)
            || !array_is_list($layout)
            || count($layout) !== $rowsCount * $seatsPerRow
        ) {
            throw new RuntimeException(
                'Размер отправленной схемы не совпадает с залом.'
            );
        }

        $desiredSeats = [];
        $chairsCount = 0;

        foreach ($layout as $cell) {
            if (
                !is_array($cell)
                || !isset($cell['row'], $cell['number'], $cell['type'])
                || !is_int($cell['row'])
                || !is_int($cell['number'])
                || $cell['row'] < 1
                || $cell['row'] > $rowsCount
                || $cell['number'] < 1
                || $cell['number'] > $seatsPerRow
                || !in_array(
                    $cell['type'],
                    ['standard', 'vip', 'gap'],
                    true
                )
            ) {
                throw new RuntimeException(
                    'В схеме есть недопустимая позиция.'
                );
            }

            $key = $cell['row'] . ':' . $cell['number'];

            if (isset($desiredSeats[$key])) {
                throw new RuntimeException(
                    'В схеме повторяется одна из позиций.'
                );
            }

            $desiredSeats[$key] = $cell;

            if ($cell['type'] !== 'gap') {
                $chairsCount++;
            }
        }

        if ($chairsCount === 0) {
            throw new RuntimeException(
                'Оставьте хотя бы одно кресло.'
            );
        }

        $engines = $pdo->query(
            "SELECT TABLE_NAME, ENGINE
             FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME IN (
                   'halls', 'seats', 'screenings', 'tickets'
               )"
        )->fetchAll(PDO::FETCH_KEY_PAIR);

        foreach (
            ['halls', 'seats', 'screenings', 'tickets'] as $table
        ) {
            if (
                strtolower((string) ($engines[$table] ?? ''))
                !== 'innodb'
            ) {
                throw new RuntimeException(
                    'Для безопасного сохранения таблицы halls, '
                    . 'seats, screenings и tickets должны '
                    . 'использовать InnoDB.'
                );
            }
        }

        $pdo->beginTransaction();

        $statement = $pdo->prepare(
            'SELECT id, rows_count, seats_per_row_count
             FROM halls
             WHERE id = :id
             FOR UPDATE'
        );

        $statement->execute(['id' => $hallId]);

        $currentHall = $statement->fetch(PDO::FETCH_ASSOC);

        if ($currentHall === false) {
            throw new RuntimeException('Зал больше не существует.');
        }

        $currentSeats = schemeLoadSeats($pdo, $hallId);

        if (
            !hash_equals(
                schemeVersion($currentHall, $currentSeats),
                $submittedVersion
            )
        ) {
            throw new RuntimeException(
                'Схема или размеры изменились после открытия формы. '
                . 'Заново откройте редактор. '
                . 'Ваши изменения не сохранены.'
            );
        }

        if (schemeHasRelatedData($pdo, $hallId)) {
            throw new RuntimeException(
                'У зала уже есть сеансы или билеты. '
                . 'Изменение схемы заблокировано.'
            );
        }

        $insert = $pdo->prepare(
            'INSERT INTO seats (
                hall_id,
                row_num,
                seat_number,
                type
             )
             VALUES (
                :hall_id,
                :row_num,
                :seat_number,
                :type
             )'
        );

        $update = $pdo->prepare(
            'UPDATE seats
             SET type = :type
             WHERE id = :id AND hall_id = :hall_id'
        );

        $delete = $pdo->prepare(
            'DELETE FROM seats
             WHERE id = :id AND hall_id = :hall_id'
        );

        foreach ($desiredSeats as $key => $cell) {
            $oldSeat = $existingSeats[$key] ?? null;

            if ($cell['type'] === 'gap') {
                if ($oldSeat !== null) {
                    $delete->execute([
                        'id' => $oldSeat['id'],
                        'hall_id' => $hallId,
                    ]);
                }

                continue;
            }

            if ($oldSeat !== null) {
                if ($oldSeat['type'] !== $cell['type']) {
                    $update->execute([
                        'type' => $cell['type'],
                        'id' => $oldSeat['id'],
                        'hall_id' => $hallId,
                    ]);
                }
            } else {
                $insert->execute([
                    'hall_id' => $hallId,
                    'row_num' => $cell['row'],
                    'seat_number' => $cell['number'],
                    'type' => $cell['type'],
                ]);
            }
        }

        $statement = $pdo->prepare(
            'UPDATE halls
             SET updated_at = CURRENT_TIMESTAMP
             WHERE id = :id'
        );

        $statement->execute(['id' => $hallId]);

        $pdo->commit();

        $_SESSION['scheme_saved_hall'] = $hallId;

        header(
            'Location: /?page=admin_hall_seats&id=' . $hallId,
            true,
            303
        );

        exit;
    }

    $cells = [];

    for ($row = 1; $row <= $rowsCount; $row++) {
        for ($number = 1; $number <= $seatsPerRow; $number++) {
            $key = $row . ':' . $number;

            if (isset($existingSeats[$key])) {
                $type = $existingSeats[$key]['type'];
            } else {
                $type = $seats === [] ? 'standard' : 'gap';
            }

            $cells[] = [
                'row' => $row,
                'number' => $number,
                'type' => $type,
            ];
        }
    }

    $saved = (int) (
        $_SESSION['scheme_saved_hall'] ?? 0
    ) === $hallId;

    if ($saved) {
        unset($_SESSION['scheme_saved_hall']);
    }

    $schemeJson = json_encode(
        [
            'cells' => $cells,
            'locked' => $locked,
        ],
        JSON_THROW_ON_ERROR
        | JSON_HEX_TAG
        | JSON_HEX_AMP
        | JSON_HEX_APOS
        | JSON_HEX_QUOT
    );

    require dirname(__DIR__, 2)
        . '/resources/views/admin/hall_seats.php';

} catch (Throwable $exception) {
    if ($pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log(
        'Ошибка редактора мест: '
        . $exception->getMessage()
    );

    http_response_code(
        $exception instanceof RuntimeException
        && !($exception instanceof PDOException)
            ? 409
            : 500
    );

    $message = $exception instanceof PDOException
        ? 'Ошибка базы данных. Подробности записаны '
            . 'в терминале PHP-сервера. Структура таблиц не изменялась.'
        : (
            $exception instanceof
            RuntimeException
                ? $exception->getMessage()
                : 'Не удалось обработать схему. '
                    . 'Подробности записаны в терминале PHP-сервера.'
        );

    echo '<!doctype html><html lang="ru"><head>';
    echo '<meta charset="UTF-8">';
    echo '<title>Ошибка настройки мест</title>';
    echo '</head><body>';
    echo '<h1>Схема не сохранена или не загружена</h1>';
    echo '<p>' . schemeEscape($message) . '</p>';
    echo '<p><a href="/?page=admin_halls">';
    echo 'Вернуться к списку залов';
    echo '</a></p>';
    echo '</body></html>';
}