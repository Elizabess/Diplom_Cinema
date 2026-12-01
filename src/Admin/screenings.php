<?php

if (!function_exists('requireAdmin')) {
    http_response_code(403);
    exit('РћС‚РєСЂРѕР№С‚Рµ СЃС‚СЂР°РЅРёС†Сѓ С‡РµСЂРµР· РїСЂРёР»РѕР¶РµРЅРёРµ.');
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

    exit('РњРµС‚РѕРґ Р·Р°РїСЂРѕСЃР° РЅРµ РїРѕРґРґРµСЂР¶РёРІР°РµС‚СЃСЏ.');
}

$isEdit = (($page ?? '') === 'admin_screening_edit');
$isDelete = (($page ?? '') === 'admin_screening_delete');

$screeningId = null;

if ($isEdit || $isDelete) {
    $screeningId = filter_var(
        $_GET['id'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if ($screeningId === false || $screeningId === null) {
        http_response_code(400);

        exit('РќРµРєРѕСЂСЂРµРєС‚РЅС‹Р№ РЅРѕРјРµСЂ СЃРµР°РЅСЃР°.');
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
$screenings = [];
$movies = [];
$halls = [];
$hasTickets = false;
$notice = '';
$errorNotice = '';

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

    if ($isDelete) {
        $statement = $pdo->prepare(
            'SELECT id
            FROM tickets
            WHERE screening_id = :screening_id
            LIMIT 1'
        );

        $statement->execute([
            'screening_id' => $screeningId,
        ]);

        if ($statement->fetchColumn() !== false) {
            $_SESSION['screenings_error'] =
                'РќРµР»СЊР·СЏ СѓРґР°Р»РёС‚СЊ СЃРµР°РЅСЃ: РЅР° РЅРµРіРѕ СѓР¶Рµ РїСЂРѕРґР°РЅС‹ Р±РёР»РµС‚С‹.';

            header('Location: /?page=admin_screenings', true, 303);
            exit;
        }

        $statement = $pdo->prepare(
            'DELETE FROM screenings
            WHERE id = :id'
        );

        $statement->execute([
            'id' => $screeningId,
        ]);

        $_SESSION['screenings_notice'] = 'РЎРµР°РЅСЃ СѓРґР°Р»С‘РЅ.';

        header('Location: /?page=admin_screenings', true, 303);
        exit;
    }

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

            exit('РЎРµР°РЅСЃ РЅРµ РЅР°Р№РґРµРЅ.');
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
                'РџСЂРѕРІРµСЂРєР° С„РѕСЂРјС‹ РЅРµ РїСЂРѕР№РґРµРЅР°. '
                . 'Р—Р°РЅРѕРІРѕ РѕС‚РєСЂРѕР№С‚Рµ СЃС‚СЂР°РЅРёС†Сѓ.'
            );
        }

        if ($isEdit && $hasTickets) {
            $errors[] =
                'РЈ СЃРµР°РЅСЃР° РµСЃС‚СЊ Р±РёР»РµС‚С‹. '
                . 'Р РµРґР°РєС‚РёСЂРѕРІР°РЅРёРµ Р·Р°Р±Р»РѕРєРёСЂРѕРІР°РЅРѕ.';
        } else {
            foreach (array_keys($form) as $field) {
                $value = $_POST[$field] ?? '';

                if (!is_string($value)) {
                    http_response_code(400);

                    exit('РќРµРєРѕСЂСЂРµРєС‚РЅС‹Рµ РґР°РЅРЅС‹Рµ С„РѕСЂРјС‹.');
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
                $errors[] = 'Р’С‹Р±РµСЂРёС‚Рµ С„РёР»СЊРј.';
            }

            if ($hallId === false) {
                $errors[] = 'Р’С‹Р±РµСЂРёС‚Рµ Р·Р°Р».';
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
                    'РЈРєР°Р¶РёС‚Рµ РєРѕСЂСЂРµРєС‚РЅС‹Рµ РґР°С‚Сѓ Рё РІСЂРµРјСЏ РЅР°С‡Р°Р»Р°.';
            } elseif (
                $startDate <= new DateTimeImmutable(
                    'now',
                    new DateTimeZone('Europe/Moscow')
                )
            ) {
                $errors[] =
                    'Р’СЂРµРјСЏ РЅР°С‡Р°Р»Р° РґРѕР»Р¶РЅРѕ Р±С‹С‚СЊ РІ Р±СѓРґСѓС‰РµРј.';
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
                    'Р¦РµРЅР° РѕР±С‹С‡РЅРѕРіРѕ РјРµСЃС‚Р° РґРѕР»Р¶РЅР° Р±С‹С‚СЊ '
                    . 'С†РµР»С‹Рј С‡РёСЃР»РѕРј РѕС‚ 1 РґРѕ 10000.';
            }

            if ($priceVip === false) {
                $errors[] =
                    'Р¦РµРЅР° VIP-РјРµСЃС‚Р° РґРѕР»Р¶РЅР° Р±С‹С‚СЊ '
                    . 'С†РµР»С‹Рј С‡РёСЃР»РѕРј РѕС‚ 1 РґРѕ 10000.';
            }

            if (
                !in_array(
                    $form['is_active'],
                    ['0', '1'],
                    true
                )
            ) {
                $errors[] =
                    'Р’С‹Р±РµСЂРёС‚Рµ РєРѕСЂСЂРµРєС‚РЅС‹Р№ СЃС‚Р°С‚СѓСЃ СЃРµР°РЅСЃР°.';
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
                                'Р”Р»СЏ Р±РµР·РѕРїР°СЃРЅРѕРіРѕ СЃРѕС…СЂР°РЅРµРЅРёСЏ '
                                . 'С‚Р°Р±Р»РёС†С‹ halls, movies, screenings '
                                . 'Рё tickets РґРѕР»Р¶РЅС‹ РёСЃРїРѕР»СЊР·РѕРІР°С‚СЊ InnoDB.'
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
                            'Р’С‹Р±СЂР°РЅРЅС‹Р№ Р·Р°Р» РЅРµ РЅР°Р№РґРµРЅ.'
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

                    $movie = $movieStatement->fetch(
                        PDO::FETCH_ASSOC
                    );

                    if ($movie === false) {
                        throw new RuntimeException(
                            'Р’С‹Р±СЂР°РЅРЅС‹Р№ С„РёР»СЊРј РЅРµ РЅР°Р№РґРµРЅ.'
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
                                'РЎРµР°РЅСЃ Р±РѕР»СЊС€Рµ РЅРµ СЃСѓС‰РµСЃС‚РІСѓРµС‚.'
                            );
                        }

                        $hasTickets = screeningHasTickets(
                            $pdo,
                            $screeningId,
                            true
                        );

                        if ($hasTickets) {
                            throw new RuntimeException(
                                'РЈ СЃРµР°РЅСЃР° РµСЃС‚СЊ Р±РёР»РµС‚С‹. '
                                . 'Р РµРґР°РєС‚РёСЂРѕРІР°РЅРёРµ Р·Р°Р±Р»РѕРєРёСЂРѕРІР°РЅРѕ.'
                            );
                        }
                    }

                    $duration = (int) $movie['duration_minutes'];

                    if ($duration < 1 || $duration > 600) {
                        throw new RuntimeException(
                            'РЈ С„РёР»СЊРјР° РЅРµРєРѕСЂСЂРµРєС‚РЅР°СЏ РїСЂРѕРґРѕР»Р¶РёС‚РµР»СЊРЅРѕСЃС‚СЊ. '
                            . 'РЎРЅР°С‡Р°Р»Р° РёСЃРїСЂР°РІСЊС‚Рµ РµС‘ РІ СЂР°Р·РґРµР»Рµ С„РёР»СЊРјРѕРІ.'
                        );
                    }

                    $now = new DateTimeImmutable(
                        'now',
                        new DateTimeZone('Europe/Moscow')
                    );

                    if ($startDate <= $now) {
                        throw new RuntimeException(
                            'Р’СЂРµРјСЏ РЅР°С‡Р°Р»Р° РґРѕР»Р¶РЅРѕ Р±С‹С‚СЊ РІ Р±СѓРґСѓС‰РµРј.'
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
                            'Р’ СЌС‚РѕРј Р·Р°Р»Рµ СѓР¶Рµ РµСЃС‚СЊ Р°РєС‚РёРІРЅС‹Р№ СЃРµР°РЅСЃ, '
                            . 'РїРµСЂРµСЃРµРєР°СЋС‰РёР№СЃСЏ РїРѕ РІСЂРµРјРµРЅРё СЃ СѓРєР°Р·Р°РЅРЅС‹Рј.'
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

                        $successMessage =
                            'РР·РјРµРЅРµРЅРёСЏ СЃРµР°РЅСЃР° СЃРѕС…СЂР°РЅРµРЅС‹.';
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

                        $successMessage = 'РЎРµР°РЅСЃ РґРѕР±Р°РІР»РµРЅ.';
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
                    if (
                        $pdo instanceof PDO
                        && $pdo->inTransaction()
                    ) {
                        $pdo->rollBack();
                    }

                    error_log(
                        'РћС€РёР±РєР° СЃРѕС…СЂР°РЅРµРЅРёСЏ СЃРµР°РЅСЃР°: '
                        . $exception->getMessage()
                    );

                    if (
                        $exception instanceof RuntimeException
                        && !($exception instanceof PDOException)
                    ) {
                        $errors[] = $exception->getMessage();
                    } else {
                        $errors[] =
                            'РќРµ СѓРґР°Р»РѕСЃСЊ СЃРѕС…СЂР°РЅРёС‚СЊ СЃРµР°РЅСЃ. '
                            . 'РџРѕРґСЂРѕР±РЅРѕСЃС‚Рё вЂ” РІ С‚РµСЂРјРёРЅР°Р»Рµ PHP-СЃРµСЂРІРµСЂР°.';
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
                'РћС€РёР±РєР° СЃРїРёСЃРєР° СЃРµР°РЅСЃРѕРІ: '
                . $exception->getMessage()
            );

            $listError =
                'РќРµ СѓРґР°Р»РѕСЃСЊ РїРѕР»СѓС‡РёС‚СЊ СЃРїРёСЃРѕРє СЃРµР°РЅСЃРѕРІ.';
        }
    }

    if (!$isEdit && isset($_SESSION['screenings_notice'])) {
        $notice = (string) $_SESSION['screenings_notice'];

        unset($_SESSION['screenings_notice']);
    }

    if (!$isEdit && isset($_SESSION['screenings_error'])) {
        $errorNotice = (string) $_SESSION['screenings_error'];

        unset($_SESSION['screenings_error']);
    }

    $errorNotice = $errorNotice ?? '';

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
        'РћС€РёР±РєР° СЂР°Р·РґРµР»Р° СЃРµР°РЅСЃРѕРІ: '
        . $exception->getMessage()
    );

    http_response_code(500);

    echo '<!doctype html><html lang="ru"><head>';
    echo '<meta charset="UTF-8">';
    echo '<title>РћС€РёР±РєР° СЂР°Р·РґРµР»Р° СЃРµР°РЅСЃРѕРІ</title>';
    echo '</head><body>';
    echo '<h1>РќРµ СѓРґР°Р»РѕСЃСЊ РѕС‚РєСЂС‹С‚СЊ СЂР°Р·РґРµР» СЃРµР°РЅСЃРѕРІ</h1>';
    echo '<p>РџРѕРґСЂРѕР±РЅРѕСЃС‚Рё вЂ” РІ С‚РµСЂРјРёРЅР°Р»Рµ PHP-СЃРµСЂРІРµСЂР°.</p>';
    echo '<p><a href="/index.php?page=admin">';
    echo 'РќР°Р·Р°Рґ РІ Р°РґРјРёРЅРєСѓ';
    echo '</a></p>';
    echo '</body></html>';
}