<?php

if (!function_exists('requireAdmin')) {
    http_response_code(403);
    exit('Откройте страницу через приложение.');
}

requireAdmin();

function screeningEscape(string $value): string
{
    return htmlspecialchars(
        $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

function screeningFormatDateTime(string $value): string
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

function screeningPriceForForm(string $value): string
{
    $normalized = preg_replace('/\.0+\z/', '', $value);

    return $normalized ?? $value;
}

function screeningLoadMovies(PDO $pdo): array
{
    return $pdo->query(
        'SELECT
            id,
            title,
            duration_minutes
         FROM movies
         ORDER BY title, id'
    )->fetchAll(PDO::FETCH_ASSOC);
}

function screeningLoadHalls(PDO $pdo): array
{
    return $pdo->query(
        'SELECT
            id,
            name,
            rows_count,
            seats_per_row_count
         FROM halls
         ORDER BY name, id'
    )->fetchAll(PDO::FETCH_ASSOC);
}

function screeningLoadScreenings(PDO $pdo): array
{
    return $pdo->query(
        'SELECT
            screenings.id,
            screenings.start_at,
            screenings.end_at,
            screenings.price_standard,
            screenings.price_vip,
            screenings.is_active,
            movies.title AS movie_title,
            movies.duration_minutes,
            halls.name AS hall_name
         FROM screenings
         INNER JOIN movies
            ON movies.id = screenings.movie_id
         INNER JOIN halls
            ON halls.id = screenings.hall_id
         ORDER BY
            screenings.start_at DESC,
            screenings.id DESC'
    )->fetchAll(PDO::FETCH_ASSOC);
}

function screeningHasTickets(
    PDO $pdo,
    int $screeningId,
    bool $lock = false
): bool {
    $sql =
        'SELECT id
         FROM tickets
         WHERE screening_id = :screening_id
         LIMIT 1';

    if ($lock) {
        $sql .= ' FOR UPDATE';
    }

    $statement = $pdo->prepare($sql);

    $statement->execute([
        'screening_id' => $screeningId,
    ]);

    return $statement->fetchColumn() !== false;
}

function screeningHasTimeConflict(
    PDO $pdo,
    int $hallId,
    string $startAt,
    string $endAt,
    ?int $excludeScreeningId = null
): bool {
    $sql =
        'SELECT id
         FROM screenings
         WHERE hall_id = :hall_id
           AND is_active = 1
           AND start_at < :end_at
           AND end_at > :start_at';

    $parameters = [
        'hall_id' => $hallId,
        'start_at' => $startAt,
        'end_at' => $endAt,
    ];

    if ($excludeScreeningId !== null) {
        $sql .= ' AND id <> :exclude_id';

        $parameters['exclude_id'] = $excludeScreeningId;
    }

    $sql .= ' LIMIT 1 FOR UPDATE';

    $statement = $pdo->prepare($sql);

    $statement->execute($parameters);

    return $statement->fetchColumn() !== false;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if (!in_array($method, ['GET', 'POST'], true)) {
    http_response_code(405);
    header('Allow: GET, POST');

    exit('Метод запроса не поддерживается.');
}

$isEdit = (($page ?? '') === 'admin_screening_edit');

$screeningId = null;

if ($isEdit) {
    $screeningId = filter_var(
        $_GET['id'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if ($screeningId === false || $screeningId === null) {
        http_response_code(400);

        exit('Некорректный номер сеанса.');
    }
}

if (
    !isset($_SESSION['screenings_csrf_token'])
    || !is_string($_SESSION['screenings_csrf_token'])
) {
    $_SESSION['screenings_csrf_token'] = bin2hex(
        random_bytes(32)
    );
}

$csrfToken = $_SESSION['screenings_csrf_token'];

$errors = [];
$listError = '';
$screenings
= [];
$movies = [];
$halls = [];
$hasTickets = false;
$notice = '';

$form = [
    'movie_id' => '',
    'hall_id' => '',
    'start_at' => '',
    'price_standard' => '',
    'price_vip' => '',
    'is_active' => '1',
];

$pdo = null;

try {
    $pdo = \App\Database\Connection::get();

    $pdo->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    $movies = screeningLoadMovies($pdo);
    $halls = screeningLoadHalls($pdo);

    if ($isEdit) {
        $statement = $pdo->prepare(
            'SELECT
                id,
                movie_id,
                hall_id,
                start_at,
                end_at,
                price_standard,
                price_vip,
                is_active
             FROM screenings
             WHERE id = :id'
        );

        $statement->execute([
            'id' => $screeningId,
        ]);

        $screening = $statement->fetch(PDO::FETCH_ASSOC);

        if ($screening === false) {
            http_response_code(404);

            exit('Сеанс не найден.');
        }

        $storedStartAt = (string) $screening['start_at'];

        $startDate = DateTimeImmutable::createFromFormat(
            '!Y-m-d H:i:s',
            $storedStartAt,
            new DateTimeZone('Europe/Moscow')
        );

        $validStoredDate =
            $startDate !== false
            && $startDate->format('Y-m-d H:i:s') === $storedStartAt;

        $form = [
            'movie_id' => (string) $screening['movie_id'],
            'hall_id' => (string) $screening['hall_id'],
            'start_at' => $validStoredDate
                ? $startDate->format('Y-m-d\TH:i')
                : '',
            'price_standard' => screeningPriceForForm(
                (string) $screening['price_standard']
            ),
            'price_vip' => screeningPriceForForm(
                (string) $screening['price_vip']
            ),
            'is_active' => (string) (int) $screening['is_active'],
        ];

        $hasTickets = screeningHasTickets(
            $pdo,
            $screeningId
        );
    }

    if ($method === 'POST') {
        $submittedToken = $_POST['csrf_token'] ?? null;

        if (
            !is_string($submittedToken)
            || !hash_equals($csrfToken, $submittedToken)
        ) {
            http_response_code(403);

            exit(
                'Проверка формы не пройдена. '
                . 'Заново откройте страницу.'
            );
        }

        if ($isEdit && $hasTickets) {
            $errors[] =
                'У сеанса есть билеты. '
                . 'Редактирование заблокировано.';
        } else {
            foreach (array_keys($form) as $field) {
                $value = $_POST[$field] ?? '';

                if (!is_string($value)) {
                    http_response_code(400);

                    exit('Некорректные данные формы.');
                }

                $form[$field] = trim($value);
            }

            $movieId = filter_var(
                $form['movie_id'],
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );

            $hallId = filter_var(
                $form['hall_id'],
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );

            if ($movieId === false) {
                $errors[] = 'Выберите фильм.';
            }

            if ($hallId === false) {
                $errors[] = 'Выберите зал.';
            }

            $startDate = null;

            if (
                preg_match(
                    '/\A\d{4}-\d{2}-\d{2}T\d{2}:\d{2}\z/',
                    $form['start_at']
                ) === 1
            ) {
                $parsedDate = DateTimeImmutable::createFromFormat(
                    '!Y-m-d\TH:i',
                    $form['start_at'],
                    new DateTimeZone('Europe/Moscow')
                );

                if (
                    $parsedDate !== false
                    && $parsedDate->format('Y-m-d\TH:i')
                    === $form['start_at']
                ) {
                    $startDate = $parsedDate;
                }
            }

            if ($startDate === null) {
                $errors[] =
                    'Укажите корректные дату и время начала.';
            } elseif (
                $startDate <= new DateTimeImmutable(
                    'now',
                    new DateTimeZone('Europe/Moscow')
                )
            ) {
                $errors[] =
                    'Время начала должно быть в будущем.';
            }

            $priceStandard = filter_var(
                $form['price_standard'],
                FILTER_VALIDATE_INT,
                [
                    'options' => [
                        'min_range' => 1,
                        'max_range' => 10000,
                    ],
                ]
            );

            $priceVip = filter_var(
                $form['price_vip'],
                FILTER_VALIDATE_INT,
                [
                    'options' => [
                        'min_range' => 1,
                        'max_range' => 10000,
                    ],
                ]
            );

            if ($priceStandard === false) {
                $errors[] =
                    'Цена обычного места должна быть '
                    . 'целым числом от 1 до 10000.';
            }

            if ($priceVip === false) {
                $errors[] =
                    'Цена VIP-места должна быть '
                    . 'целым числом от 1 до 10000.';
            }

            if (
                !in_array(
                    $form['is_active'],
                    ['0', '1'],
                    true
                )
            ) {
                $errors[] =
                    'Выберите корректный статус сеанса.';
            }

            if ($errors === []) {
                try {
                    $engines = $pdo->query(
                        "SELECT TABLE_NAME, ENGINE
                         FROM information_schema.TABLES
                         WHERE TABLE_SCHEMA = DATABASE()
                           AND TABLE_NAME IN (
                               'halls',
                               'movies',
                               'screenings',
                               'tickets'
                           )"
                    )->fetchAll(PDO::FETCH_KEY_PAIR);

                    foreach (
                        ['halls', 'movies', 'screenings', 'tickets']
                        as $table
                    ) {
                        if (
                            strtolower(
                                (string) ($engines[$table] ?? '')
                            ) !== 'innodb'
                        ) {
                            throw new RuntimeException(
                                'Для безопасного сохранения '
                                . 'таблицы halls, movies, screenings '
                                . 'и tickets должны использовать InnoDB.'
                            );
                        }
                    }

                    $pdo->beginTransaction();

                    $hallStatement = $pdo->prepare(
                        'SELECT id
                         FROM halls
                         WHERE id = :id
                         FOR UPDATE'
                    );

                    $hallStatement->execute([
                        'id' => $hallId,
                    ]);

                    if ($hallStatement->fetchColumn() === false) {
                        throw new RuntimeException(
                            'Выбранный зал не найден.'
                        );
                    }

                    $movieStatement = $pdo->prepare(
                        'SELECT id, duration_minutes
                         FROM movies
                         WHERE id = :id
                         FOR UPDATE'
                    );

                    $movieStatement->execute([
                        'id' => $movieId,
                    ]);

                    $movie =
                    $movieStatement->fetch(
                        PDO::FETCH_ASSOC
                    );

                    if ($movie === false) {
                        throw new RuntimeException(
                            'Выбранный фильм не найден.'
                        );
                    }

                    if ($isEdit) {
                        $lock = $pdo->prepare(
                            'SELECT id
                             FROM screenings
                             WHERE id = :id
                             FOR UPDATE'
                        );

                        $lock->execute([
                            'id' => $screeningId,
                        ]);

                        if ($lock->fetchColumn() === false) {
                            throw new RuntimeException(
                                'Сеанс больше не существует.'
                            );
                        }

                        $hasTickets = screeningHasTickets(
                            $pdo,
                            $screeningId,
                            true
                        );

                        if ($hasTickets) {
                            throw new RuntimeException(
                                'У сеанса есть билеты. '
                                . 'Редактирование заблокировано.'
                            );
                        }
                    }

                    $duration = (int) $movie['duration_minutes'];

                    if ($duration < 1 || $duration > 600) {
                        throw new RuntimeException(
                            'У фильма некорректная продолжительность. '
                            . 'Сначала исправьте её в разделе фильмов.'
                        );
                    }

                    $now = new DateTimeImmutable(
                        'now',
                        new DateTimeZone('Europe/Moscow')
                    );

                    if ($startDate <= $now) {
                        throw new RuntimeException(
                            'Время начала должно быть в будущем.'
                        );
                    }

                    $endDate = $startDate->modify(
                        '+' . $duration . ' minutes'
                    );

                    $startAt = $startDate->format(
                        'Y-m-d H:i:s'
                    );

                    $endAt = $endDate->format(
                        'Y-m-d H:i:s'
                    );

                    if (
                        $form['is_active'] === '1'
                        && screeningHasTimeConflict(
                            $pdo,
                            $hallId,
                            $startAt,
                            $endAt,
                            $isEdit ? $screeningId : null
                        )
                    ) {
                        throw new RuntimeException(
                            'В этом зале уже есть активный сеанс, '
                            . 'пересекающийся по времени с указанным.'
                        );
                    }

                    $parameters = [
                        'movie_id' => $movieId,
                        'hall_id' => $hallId,
                        'start_at' => $startAt,
                        'end_at' => $endAt,
                        'price_standard' => $priceStandard,
                        'price_vip' => $priceVip,
                        'is_active' => (int) $form['is_active'],
                    ];

                    if ($isEdit) {
                        $pdo->beginTransaction();

                        $lock = $pdo->prepare(
                            'SELECT id
                            FROM screenings
                            WHERE id = :id
                            FOR UPDATE'
                        );

                        $lock->execute([
                            'id' => $screeningId,
                        ]);

                        if ($lock->fetchColumn() === false) {
                            throw new RuntimeException(
                                'Сеанс больше не существует.'
                            );
                        }

                        $ticketCheck = $pdo->prepare(
                            'SELECT id
                            FROM tickets
                            WHERE screening_id = :screening_id
                            LIMIT 1
                            FOR UPDATE'
                        );

                        $ticketCheck->execute([
                            'screening_id' => $screeningId,
                        ]);

                        if ($ticketCheck->fetchColumn() !== false) {
                            throw new RuntimeException(
                                'У сеанса есть билеты. '
                                . 'Редактирование заблокировано.'
                            );
                        }

                        $statement = $pdo->prepare(
                            'UPDATE screenings
                            SET
                                movie_id = :movie_id,
                                hall_id = :hall_id,
                                start_at = :start_at,
                                end_at = :end_at,
                                price_standard = :price_standard,
                                price_vip = :price_vip,
                                is_active = :is_active,
                                updated_at = CURRENT_TIMESTAMP
                            WHERE id = :id'
                        );

                        $statement->execute([
                            'movie_id' => $movieId,
                            'hall_id' => $hallId,
                            'start_at' => $startAt,
                            'end_at' => $endAt,
                            'price_standard' => $priceStandard,
                            'price_vip' => $priceVip,
                            'is_active' => (int) $form['is_active'],
                            'id' => $screeningId,
                        ]);

                        $pdo->commit();

                        $_SESSION['screenings_notice'] =
                            'Изменения сеанса сохранены.';
                    } else {
                        $statement = $pdo->prepare(
                            'INSERT INTO screenings (
                                movie_id,
                                hall_id,
                                start_at,
                                end_at,
                                price_standard,
                                price_vip,
                                is_active
                             )
                             VALUES (
                                :movie_id,
                                :hall_id,
                                :start_at,
                                :end_at,
                                :price_standard,
                                :price_vip,
                                :is_active
                             )'
                        );

                        $statement->execute($parameters);

                        $successMessage = 'Сеанс добавлен.';
                    }

                    $pdo->commit();

                    $_SESSION['screenings_notice'] =
                        $successMessage;

                    header(
                        'Location: /index.php?page=admin_screenings',
                        true,
                        303
                    );

                    exit;

                } catch (Throwable $exception) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }

                    error_log(
                        'Ошибка сохранения сеанса: '
                        . $exception->getMessage()
                    );

                    if (
                        $exception instanceof RuntimeException
                        && !($exception instanceof PDOException)
                    ) {
                        $errors[] = $exception->getMessage();
                    } else {
                        $errors[] =
                            'Не удалось сохранить сеанс. '
                            . 'Подробности — в терминале PHP-сервера.';
                    }
                }
            }
        }
    }

    if (!$isEdit) {
        try {
            $screenings = screeningLoadScreenings($pdo);

        } catch (Throwable $exception) {
            error_log(
                'Ошибка списка сеансов: '
                . $exception->getMessage()
            );

            $listError =
                'Не удалось получить список сеансов.';
        }
    }

    if (
        !$isEdit
        && isset($_SESSION['screenings_notice'])
    ) {
        $notice = (string) $_SESSION['screenings_notice'];

        unset($_SESSION['screenings_notice']);
    }

    require dirname(__DIR__, 2)
        . '/resources/views/admin/screenings.php';

} catch (Throwable $exception) {
    if (
        $pdo instanceof PDO
        && $pdo->inTransaction()
    ) {
        $pdo->rollBack();
    }

    error_log(
        'Ошибка раздела сеансов: '
        . $exception->getMessage()
    );

    http_response_code(500);

    echo '<!doctype html><html lang="ru"><head>';
    echo '<meta charset="UTF-8">';
    echo '<title>Ошибка раздела сеансов</title>';
    echo '</head><body>';
    echo '<h1>Не удалось открыть раздел сеансов</h1>';
    echo '<p>Подробности — в терминале PHP-сервера.</p>';
    echo '<p><a href="/index.php?page=admin">';
    echo 'Назад в админку';
    echo '</a></p>';
    echo '</body></html>';
}