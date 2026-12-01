<?php

function clientHomeEscape(string $value): string
{
    return htmlspecialchars(
        $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

function clientHomeTime(string $value): string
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

    return $date->format('H:i');
}

function clientHomeMoney(string $value): string
{
    return number_format(
        (float) $value,
        2,
        ',',
        ' '
    ) . ' ₽';
}

function clientHomePoster(?string $value): ?string
{
    if ($value === null || $value === '') {
        return null;
    }

    if (
        preg_match(
            '~\A/assets/(?:posters|client-img)/'
            . '[A-Za-z0-9][A-Za-z0-9_-]*'
            . '\.(?:jpg|jpeg|png|webp)\z~i',
            $value
        ) !== 1
    ) {
        return null;
    }

    $publicDirectory = dirname(__DIR__, 2)
        . '/public';

    if (!is_file($publicDirectory . $value)) {
        return null;
    }

    return $value;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method !== 'GET') {
    http_response_code(405);
    header('Allow: GET');

    exit('Метод запроса не поддерживается.');
}

header('Cache-Control: no-store');

$timezone = new DateTimeZone('Europe/Moscow');

$now = new DateTimeImmutable('now', $timezone);
$today = $now->setTime(0, 0, 0);
$lastDay = $today->modify('+6 days');

$selectedDate = $today;

$error = '';
$moviesForDay = [];

$requestedDate = $_GET['date'] ?? null;

if ($requestedDate !== null) {
    if (
        !is_string($requestedDate)
        || preg_match(
            '/\A\d{4}-\d{2}-\d{2}\z/',
            $requestedDate
        ) !== 1
    ) {
        http_response_code(400);

        $error = 'Некорректная дата. Выберите день в календаре.';
    } else {
        $parsedDate = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $requestedDate,
            $timezone
        );

        if (
            $parsedDate === false
            || $parsedDate->format('Y-m-d') !== $requestedDate
            || $parsedDate < $today
            || $parsedDate > $lastDay
        ) {
            http_response_code(400);

            $error =
                'В этой версии доступна афиша '
                . 'на сегодня и следующие шесть дней.';
        } else {
            $selectedDate = $parsedDate;
        }
    }
}

$weekdays = [
    1 => 'Пн',
    2 => 'Вт',
    3 => 'Ср',
    4 => 'Чт',
    5 => 'Пт',
    6 => 'Сб',
    7 => 'Вс',
];

$calendarDays = [];

for ($offset = 0; $offset < 7; $offset++) {
    $day = $today->modify('+' . $offset . ' days');

    $calendarDays[] = [
        'date' => $day->format('Y-m-d'),
        'number' => $day->format('d.m'),
        'weekday' => $weekdays[(int) $day->format('N')],
        'is_today' => $offset === 0,
        'is_weekend' => (int) $day->format('N') >= 6,
        'is_selected' =>
            $day->format('Y-m-d')
            === $selectedDate->format('Y-m-d'),
    ];
}

if ($error === '') {
    try {
        $pdo = \App\Database\Connection::get();

        $pdo->setAttribute(
            PDO::ATTR_ERRMODE,
            PDO::ERRMODE_EXCEPTION
        );

        $dayStart = $selectedDate->format(
            'Y-m-d H:i:s'
        );

        $dayEnd = $selectedDate
            ->modify('+1 day')
            ->format('Y-m-d H:i:s');

        $statement = $pdo->prepare(
            'SELECT
                screenings.id AS screening_id,
                screenings.start_at,
                screenings.end_at,
                screenings.price_standard,
                screenings.price_vip,
                movies.id AS movie_id,
                movies.title,
                movies.description,
                movies.duration_minutes,
                movies.poster_url,
                halls.id AS hall_id,
                halls.name AS hall_name,
                halls.is_active AS hall_is_active
            FROM screenings
            INNER JOIN movies
                ON movies.id = screenings.movie_id
            INNER JOIN halls
                ON halls.id = screenings.hall_id
            WHERE screenings.is_active = 1
                AND halls.is_active = 1
                AND screenings.start_at >= :day_start
                AND screenings.start_at < :day_end
                AND screenings.start_at > :current_time
            ORDER BY
                movies.title,
                movies.id,
                halls.name,
                halls.id,
                screenings.start_at,
                screenings.id'
        );

        $statement->execute([
            'day_start' => $dayStart,
            'day_end' => $dayEnd,
            'current_time' => $now->format('Y-m-d H:i:s'),
        ]);

        $rows = $statement->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as $row) {
            $movieId = (int) $row['movie_id'];
            $hallId = (int) $row['hall_id'];

            if (!isset($moviesForDay[$movieId])) {
                $moviesForDay[$movieId] = [
                    'id' => $movieId,
                    'title' => (string) $row['title'],
                    'description' => (string) (
                        $row['description'] ?? ''
                    ),
                    'duration_minutes' => (int) (
                        $row['duration_minutes']
                    ),
                    'poster' => clientHomePoster(
                        $row['poster_url'] === null
                            ? null
                            : (string) $row['poster_url']
                    ),
                    'halls' => [],
                ];
            }

            if (
                !isset(
                    $moviesForDay[$movieId]['halls'][$hallId]
                )
            ) {
                $moviesForDay[$movieId]['halls'][$hallId] = [
                    'name' => (string) $row['hall_name'],
                    'screenings' => [],
                ];
            }

            $moviesForDay[$movieId]['halls'][$hallId]['screenings'][] = [
                'id' => (int) $row['screening_id'],
                'start_at' => (string) $row['start_at'],
                'end_at' => (string) $row['end_at'],
                'price_standard' => (string) (
                    $row['price_standard']
                ),
                'price_vip' => (string) (
                    $row['price_vip']
                ),
            ];
        }

    } catch (Throwable $exception) {
        error_log(
            'Ошибка главной афиши: '
            . $exception->getMessage()
        );

        http_response_code(500);

        $moviesForDay = [];

        $error =
            'Не удалось загрузить афишу. Попробуйте позже.';
    }
}

require dirname(__DIR__, 2)
    . '/resources/views/client/home.php';





