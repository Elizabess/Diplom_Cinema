<?php

function scheduleEscape(string $value): string
{
    return htmlspecialchars(
        $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

function scheduleFormatDateTime(string $value): string
{
    $date = DateTimeImmutable::createFromFormat(
        'Y-m-d H:i:s',
        $value,
        new DateTimeZone('Europe/Moscow')
    );

    if ($date === false) {
        return $value;
    }

    return $date->format('d.m.Y H:i');
}

function scheduleFormatDuration(int $minutes): string
{
    $hours = intdiv($minutes, 60);
    $remainingMinutes = $minutes % 60;

    if ($hours === 0) {
        return $remainingMinutes . ' мин';
    }

    if ($remainingMinutes === 0) {
        return $hours . ' ч';
    }

    return $hours . ' ч ' . $remainingMinutes . ' мин';
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    exit('Метод запроса не поддерживается.');
}

$screenings = [];
$error = '';

try {
    $pdo = \App\Database\Connection::get();

    $pdo->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    $statement = $pdo->prepare(
        'SELECT
            screenings.id,
            screenings.start_at,
            screenings.end_at,
            screenings.price_standard,
            screenings.price_vip,
            movies.title,
            movies.description,
            movies.duration_minutes,
            movies.poster_url,
            halls.name AS hall_name
        FROM screenings
        INNER JOIN movies
            ON movies.id = screenings.movie_id
        INNER JOIN halls
            ON halls.id = screenings.hall_id
        WHERE screenings.is_active = 1
            AND halls.is_active = 1
            AND screenings.start_at > NOW()
        ORDER BY screenings.start_at, screenings.id'
    );

    $statement->execute();

    $screenings = $statement->fetchAll(PDO::FETCH_ASSOC);

} catch (Throwable $exception) {
    error_log(
        'Ошибка загрузки расписания: '
        . $exception->getMessage()
    );

    $error = 'Не удалось загрузить расписание. Попробуйте позже.';
}

require dirname(__DIR__, 2)
    . '/resources/views/client/schedule.php';