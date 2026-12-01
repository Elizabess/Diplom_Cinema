<?php

if (!function_exists('requireAdmin')) {
    http_response_code(403);
    exit('Откройте страницу через приложение.');
}

requireAdmin();

function movieEscape(string $value): string
{
    return htmlspecialchars(
        $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

function movieHasScreenings(PDO $pdo, int $movieId): bool
{
    $statement = $pdo->prepare(
        'SELECT id
         FROM screenings
         WHERE movie_id = :movie_id
         LIMIT 1'
    );

    $statement->execute([
        'movie_id' => $movieId,
    ]);

    return $statement->fetchColumn() !== false;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if (!in_array($method, ['GET', 'POST'], true)) {
    http_response_code(405);
    header('Allow: GET, POST');
    exit('Метод запроса не поддерживается.');
}

$isEdit = ($page === 'admin_movie_edit');
$isDelete = ($page === 'admin_movie_delete');
$movieId = null;

if ($isEdit || $isDelete) {
    $movieId = filter_var(
        $_GET['id'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if ($movieId === false || $movieId === null) {
        http_response_code(400);
        exit('Некорректный номер фильма.');
    }
}

if (
    !isset($_SESSION['movies_csrf_token'])
    || !is_string($_SESSION['movies_csrf_token'])
) {
    $_SESSION['movies_csrf_token'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['movies_csrf_token'];

$errors = [];
$listError = '';
$movies = [];
$durationLocked = false;

$form = [
    'title' => '',
    'description' => '',
    'duration_minutes' => '',
    'poster_url' => '',
    'is_active' => '1',
];

$pdo = null;

try {
    $pdo = \App\Database\Connection::get();

    $pdo->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    if (isDelete) {
        $statement = $pdo->prepare(
            'SELECT id
            FROM screenings
            WHERE movie_id = :movie_id
            LIMIT 1'
        );

        $statement->execute([
            'movie_id' => $movieId,
        ]);

        if ($statement->fetchColumn() != false) {
            $_SESSION['movies_error'] = 
            'Нельзя удалить фильм: у него есть сеансы.' . 'Сначала удалите сеансы';

            header('Location: /?page=admin_movies', true, 303);
            exit;
        }

        $statement = $pdo->prepare(
            'DELETE FROM movies
            WHERE id = :id'
        );

        $statement->execute([
            'id' => $movieId,
        ]);

        $_SESSION['movies_notice'] = 'Фильм удален.';

        header('Location: /?page=admin_movies', true, 303);
        exit;
    }

    if ($isDelete) {
        $statement = $pdo->prepare(
            'SELECT id
            FROM screenings
            WHERE movie_id = :movie_id
            LIMIT 1'
        );

        $statement->execute(['movie_id' => $movieId]);

        if ($statement->fetchColumn() !== false) {
            $_SESSION['movies_error'] =
                'Нельзя удалить фильм: у него есть сеансы. '
                . 'Сначала удалите сеансы.';

            header('Location: /?page=admin_movies', true, 303);
            exit;
        }

        $statement = $pdo->prepare(
            'DELETE FROM movies
            WHERE id = :id'
        );

        $statement->execute(['id' => $movieId]);

        $_SESSION['movies_notice'] = 'Фильм удалён.';

        header('Location: /?page=admin_movies', true, 303);
        exit;
    }

    if ($isEdit) {
        $statement = $pdo->prepare(
            'SELECT
                id,
                title,
                description,
                duration_minutes,
                poster_url,
                is_active
             FROM movies
             WHERE id = :id'
        );

        $statement->execute([
            'id' => $movieId,
        ]);

        $movie = $statement->fetch(PDO::FETCH_ASSOC);

        if ($movie === false) {
            http_response_code(404);
            exit('Фильм не найден.');
        }

        $form = [
            'title' => (string) $movie['title'],
            'description' => (string) ($movie['description'] ?? ''),
            'duration_minutes' => (string) $movie['duration_minutes'],
            'poster_url' => (string) ($movie['poster_url'] ?? ''),
            'is_active' => (string) (int) $movie['is_active'],
        ];

        $durationLocked = movieHasScreenings($pdo, $movieId);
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

        foreach (array_keys($form) as $field) {
            $value = $_POST[$field] ?? '';

            if (!is_string($value)) {
                http_response_code(400);
                exit('Некорректные данные формы.');
            }

            $form[$field] = trim($value);
        }

        if ($form['title'] === '') {
            $errors[] = 'Введите название фильма.';
        } elseif (
            preg_match(
                '/\A.{1,255}\z/us',
                $form['title']
            ) !== 1
        ) {
            $errors[] = 'Название должно содержать не более 255 символов.';
        }

        if (
            preg_match(
                '/\A.{0,10000}\z/us',
                $form['description']
            ) !== 1
        ) {
            $errors[] = 'Описание должно содержать не более 10000 символов.';
        }

        $duration = filter_var(
            $form['duration_minutes'],
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,
                    'max_range' => 600,
                ],
            ]
        );

        if ($duration === false) {
            $errors[] = 'Продолжительность должна быть целым числом от 1 до 600 минут.';
        }

        if (
            !in_array(
                $form['is_active'],
                ['0', '1'],
                true
            )
        ) {
            $errors[] = 'Выберите корректный статус фильма.';
        }

        if ($form['poster_url'] !== '') {
            $posterPattern =
                '~\A/assets/posters/'
                . '[A-Za-z0-9][A-Za-z0-9_-]*'
                . '\.(?:jpg|jpeg|png|webp)\z~i';

            if (
                strlen($form['poster_url']) > 255
                || preg_match(
                    $posterPattern,
                    $form['poster_url']
                ) !== 1
            ) {
                $errors[] =
                    'Постер: укажите путь вида '
                    . '/assets/posters/movie.jpg. '
                    . 'В имени разрешены латинские буквы, '
                    . 'цифры, дефис и подчёркивание.';
            } else {
                $posterFile = dirname(__DIR__, 2)
                    . '/public'
                    . $form['poster_url'];

                if (!is_file($posterFile)) {
                    $errors[] =
                        'Файл постера не найден. '
                        . 'Сначала поместите картинку '
                        . 'в public/assets/posters '
                        . 'или оставьте поле пустым.';
                }
            }
        }

        if (
            $isEdit
            && $durationLocked
            && $duration !== false
            && $duration !== (int) $movie['duration_minutes']
        ) {
            $errors[] =
                'У фильма уже есть сеансы. '
                . 'Продолжительность менять нельзя.';
        }

        if ($errors === []) {
            try {
                if ($isEdit) {
                    $statement = $pdo->prepare(
                        'UPDATE movies
                         SET
                            title = :title,
                            description = :description,
                            duration_minutes = :duration,
                            poster_url = :poster_url,
                            is_active = :is_active,
                            updated_at = CURRENT_TIMESTAMP
                         WHERE id = :id
                           AND (
                               duration_minutes = :checked_duration
                               OR NOT EXISTS (
                                   SELECT 1
                                   FROM screenings
                                   WHERE screenings.movie_id = movies.id
                               )
                           )'
                    );

                    $statement->execute([
                        'title' => $form['title'],
                        'description' => $form['description'] === ''
                            ? null
                            : $form['description'],
                        'duration' => $duration,
                        'poster_url' => $form['poster_url'] === ''
                            ? null
                            : $form['poster_url'],
                        'is_active' => (int) $form['is_active'],
                        'id' => $movieId,
                        'checked_duration' => $duration,
                    ]);

                    $check = $pdo->prepare(
                        'SELECT duration_minutes
                         FROM movies
                         WHERE id = :id'
                    );

                    $check->execute([
                        'id' => $movieId,
                    ]);

                    $savedDuration = $check->fetchColumn();

                    if ($savedDuration === false) {
                        throw new RuntimeException(
                            'Фильм больше не существует.'
                        );
                    }
                    if ((int) $savedDuration !== $duration) {
                        throw new RuntimeException(
                            'Не удалось изменить продолжительность: '
                            . 'у фильма появились сеансы. '
                            . 'Заново откройте редактор.'
                        );
                    }

                    $_SESSION['movies_notice'] =
                        'Изменения фильма сохранены.';
                } else {
                    $statement = $pdo->prepare(
                        'INSERT INTO movies (
                            title,
                            description,
                            duration_minutes,
                            poster_url,
                            is_active
                         )
                         VALUES (
                            :title,
                            :description,
                            :duration,
                            :poster_url,
                            :is_active
                         )'
                    );

                    $statement->execute([
                        'title' => $form['title'],
                        'description' => $form['description'] === ''
                            ? null
                            : $form['description'],
                        'duration' => $duration,
                        'poster_url' => $form['poster_url'] === ''
                            ? null
                            : $form['poster_url'],
                        'is_active' => (int) $form['is_active'],
                    ]);

                    $_SESSION['movies_notice'] =
                        'Фильм добавлен.';
                }

                header(
                    'Location: /?page=admin_movies',
                    true,
                    303
                );

                exit;

            } catch (Throwable $exception) {
                error_log(
                    'Ошибка сохранения фильма: '
                    . $exception->getMessage()
                );

                if (
                    $exception instanceof RuntimeException
                    && !($exception instanceof PDOException)
                ) {
                    $errors[] = $exception->getMessage();
                } else {
                    $errors[] =
                        'Не удалось сохранить фильм. '
                        . 'Подробности — в терминале PHP-сервера.';
                }
            }
        }
    }

    if (!$isEdit) {
        try {
            $statement = $pdo->query(
                'SELECT
                    id,
                    title,
                    duration_minutes,
                    poster_url,
                    is_active
                 FROM movies
                 ORDER BY id DESC'
            );

            $movies = $statement->fetchAll(PDO::FETCH_ASSOC);

        } catch (Throwable $exception) {
            error_log(
                'Ошибка списка фильмов: '
                . $exception->getMessage()
            );

            $listError = 'Не удалось получить список фильмов.';
        }
    }

    $notice = '';
    $errorNotice = '';

    if (!$isEdit && isset($_SESSION['movies_notice'])) {
        $notice = (string) $_SESSION['movies_notice'];
        unset($_SESSION['movies_notice']);
    }

    if (!$isEdit && isset($_SESSION['movies_error'])) {
        $errorNotice = (string) $_SESSION['movies_error'];
        unset($_SESSION['movies_error']);
    }

    $errorNotice = $errorNotice ?? '';
    
    require dirname(__DIR__, 2)
        . '/resources/views/admin/movies.php';

}   catch (Throwable $exception) {
        error_log(
            'Ошибка раздела фильмов: '
            . $exception->getMessage()
        );

        http_response_code(500);

        function deleteMovie(PDO $pdo): void
        {
            $movieId =(int) ($_GET['id'] ?? 0);

            if ($movieId <= 0) {
                redirect('/?page=admin_movies');
            }

            $stmt = $pdo->prepare(
                'SELECT COUNT(*) AS screenings_count
                FROM screenings
                WHERE movie_id = :movie_id'
            );

            $stmt->execute([
                ':movie_id' => $movieId,
            ]);

            $screeningsCount = (int) ($stmt->fetch(PDO::FETCH_ASSOS)['screenings_count'] ?? 0);

            if ($screeningsCount > 0) {
                $_SESSION['admin_error'] = 'Нельзя удалить фильм: у него есть сеансы. Сначала удалите или перенесите сеансы.';
                redirect('/?page=admin_movies');
            }

            $stmt = $pdo->prepare(
                'DELETE FROM movies
                WHERE id = :id'
            );

            $stmt->execute([
                ':id' => $movieId,
            ]);

            $_SESSION['admin_success'] = 'Фильм удален.';
            redirect('/?page=admin_movies');
        }

    echo '<!doctype html><html lang="ru"><head>';
    echo '<meta charset="UTF-8">';
    echo '<title>Ошибка раздела фильмов</title>';
    echo '</head><body>';
    echo '<h1>Не удалось открыть раздел фильмов</h1>';
    echo '<p>Подробности — в терминале PHP-сервера.</p>';
    echo '<p><a href="/?page=admin">Назад в админку</a></p>';
    echo '</body></html>';
}