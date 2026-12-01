<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';
session_start();

header('Content-Type: text/html; charset=utf-8');

$page = $_GET['page'] ?? 'home';

if (
    !is_string($page)
    || preg_match('/\A[a-z][a-z0-9_]{0,63}\z/', $page) !== 1
) {
    http_response_code(400);

    echo '<!doctype html>';
    echo '<html lang="ru">';
    echo '<head>';
    echo '<meta charset="UTF-8">';
    echo '<title>Некорректный адрес</title>';
    echo '</head>';
    echo '<body>';
    echo '<h1>Некорректный адрес страницы</h1>';
    echo '<p><a href="/index.php?page=home">';
    echo 'Открыть афишу';
    echo '</a></p>';
    echo '</body>';
    echo '</html>';

    exit;
}

function renderLayoutStart(string $title): void
{
    echo '<!doctype html>';
    echo '<html lang="ru">';
    echo '<head>';
    echo '<meta charset="UTF-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1.0">';
    echo '<link rel="stylesheet" href="/assets/client-css/normalize.css">';
    echo '<link rel="stylesheet" href="/assets/client-css/styles.css">';
    echo '<title>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</title>';
    echo '</head>';
    echo '<body>';
}

function renderLayoutEnd(): void
{
    echo '<hr>';
    echo '<nav>';
    echo '<a href="/">Главная</a> | ';
    echo '<a href="/?page=hall">Выбор мест</a> | ';
    echo '<a href="/?page=payment">Подтверждение бронирования</a> | ';
    echo '<a href="/?page=ticket">Билет</a> | ';
    echo '<a href="/?page=health">Проверка приложения</a> | ';
    echo '<a href="/?page=tables">Таблицы</a>';
    echo '</nav>';
    echo '</body>';
    echo '</html>';
}

function renderClientView(string $filename): void
{
    $allowedViews = [
        'index.html',
        'hall.html',
        'payment.html',
        'ticket.html',
    ];

    if (!in_array($filename, $allowedViews, true)) {
        http_response_code(404);

        echo '<h1>Страница не найдена</h1>';
        return;
    }

    $path = __DIR__ . '/../resources/views/client/' . $filename;

    if (!is_file($path)) {
        http_response_code(500);

        echo '<h1>Файл шаблона не найден</h1>';
        echo '<p>Не найден файл: ' . htmlspecialchars(
            $filename,
            ENT_QUOTES,
            'UTF-8'
        ) . '</p>';
        return;
    }

    require $path;
}

function requireAdmin(): array
{
    if (empty($_SESSION['admin_user_id'])) {
	header('Location: /?page=login');
	exit;
    }

    return [
	'id' => (int) $_SESSION['admin_user_id'],
	'name' => (string) ($_SESSION['admin_user_name'] ?? ''),
    ];
}

function hallEditCsrfToken(): string
{
    if (
        !isset($_SESSION['hall_edit_csrf_token'])
        || !is_string($_SESSION['hall_edit_csrf_token'])
    ) {
        $_SESSION['hall_edit_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['hall_edit_csrf_token'];
}

function hallEditCsrfIsValid(mixed $submittedToken): bool
{
    $expectedToken = $_SESSION['hall_edit_csrf_token'] ?? null;

    return is_string($expectedToken)
        && is_string($submittedToken)
        && hash_equals($expectedToken, $submittedToken);
}

switch ($page) {
    case 'health':
        requireAdmin();

        renderLayoutStart('Проверка приложения');

        echo '<h1>Приложение работает</h1>';
        echo '<p>PHP успешно выполняет код.</p>';

        renderLayoutEnd();
        break;

    case 'tables':
        requireAdmin();

        renderLayoutStart('Таблицы базы данных');

        try {
            $pdo = \App\Database\Connection::get();

            $statement = $pdo->query('SHOW TABLES');
            $tables = $statement->fetchAll(PDO::FETCH_COLUMN);

            echo '<h1>Таблицы базы данных</h1>';
            echo '<p>Найдено таблиц: ' . count($tables) . '</p>';
            echo '<ul>';

            foreach ($tables as $table) {
                echo '<li>' . htmlspecialchars(
                    (string) $table,
                    ENT_QUOTES,
                    'UTF-8'
                ) . '</li>';
            }

            echo '</ul>';
        } catch (Throwable $exception) {
            error_log(
                'Ошибка технической проверки базы: '
                . $exception->getMessage()
            );

            http_response_code(500);

            echo '<h1>Ошибка подключения к базе данных</h1>';
            echo '<p>Подробности записаны в журнале сервера.</p>';
        }

        renderLayoutEnd();
        break;

    case 'hall':
        require __DIR__ . '/../src/Client/hall.php';
        break;

    case 'payment':
        renderClientView('payment.html');
        break;

    case 'ticket':
        require __DIR__ . '/../src/Client/ticket.php';
        break;

    case 'login':
        $error = '';
        $email = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = trim((string) ($_POST['email'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');

            if ($email === '' || $password === '') {
                $error = 'Введите email и пароль.';
            } else {
                try {
                    $pdo = \App\Database\Connection::get();

                    $statement = $pdo->prepare(
                        'SELECT id, email, password_hash, role, name
                         FROM users
                         WHERE email = :email
                         LIMIT 1'
                    );

                    $statement->execute(['email' => $email]);
                    $user = $statement->fetch();

                    if (
                        $user === false
                        || $user['role'] !== 'admin'
                        || !password_verify($password, $user['password_hash'])
                    ) {
                        $error = 'Неверный email или пароль.';
                    } else {
                        session_regenerate_id(true);

                        $_SESSION['admin_user_id'] = (int) $user['id'];
                        $_SESSION['admin_user_name'] = (string) $user['name'];

                        header('Location: /?page=admin');
                        exit;
                    }
                } catch (Throwable $exception) {
                    $error = 'Ошибка сервера. Попробуйте позже.';
                }
            }
        }

        require __DIR__ . '/../resources/views/admin/login.php';
        break;

    case 'admin':
        $admin = requireAdmin();

        $adminName = $admin['name'];

        require __DIR__ . '/../resources/views/admin/dashboard.php';
        break;

    case 'logout':
        session_destroy();

        header('Location: /?page=login');
        exit;
    
    case 'admin_hall_open_sales':
        requireAdmin();
        require __DIR__ . '/../src/Admin/hall_sales.php';
        break;

    case 'admin_hall_close_sales':
        requireAdmin();
        require __DIR__ . '/../src/Admin/hall_delete.php';
        break;
        
    case 'admin_halls':
        $admin = requireAdmin();

        $error = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name = trim((string) ($_POST['name'] ?? ''));
            $rowsCount = (int) ($_POST['rows_count'] ?? 0);
            $seatsPerRow = (int) ($_POST['seats_per_row'] ?? 0);

            if ($name === '') {
                $error = 'Введите название зала.';
            } elseif ($rowsCount < 1 || $rowsCount > 30) {
                $error = 'Количество рядов должно быть от 1 до 30.';
            } elseif ($seatsPerRow < 1 || $seatsPerRow > 30) {
                $error = 'Количество мест в ряду должно быть от 1 до 30.';
            } else {
                try {
                    $pdo = \App\Database\Connection::get();

                    $statement = $pdo->prepare(
                        'INSERT INTO halls (
                            name,
                            rows_count,
                            seats_per_row_count,
                            is_active
                            )
                         VALUES (
                            :name,
                            :rows_count,
                            :seats_per_row, 0)'
                    );

                    $statement->execute([
                        'name' => $name,
                        'rows_count' => $rowsCount,
                        'seats_per_row' => $seatsPerRow,
                    ]);

                    header('Location: /?page=admin_halls');
                    exit;
                } catch (Throwable $exception) {
                    $error = 'Не удалось создать зал.';
                }
            }
        }

        try {
            $pdo = \App\Database\Connection::get();

            $statement = $pdo->query(
                'SELECT 
                    id,
                    name,
                    rows_count,
                    seats_per_row_count AS seats_per_row,
                    is_active
                 FROM halls
                 ORDER BY id'
            );

            $halls = $statement->fetchAll();
        } catch (Throwable $exception) {
            $halls = [];
            $error = 'Не удалось получить список залов.';
        }

        require __DIR__ . '/../resources/views/admin/halls.php';
        break;

    case 'admin_hall_edit':
        requireAdmin();

        if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'], true)) {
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

        try {
            $pdo = \App\Database\Connection::get();

            $statement = $pdo->prepare(
                'SELECT
                    id,
                    name,
                    description,
                    rows_count,
                    seats_per_row_count,
                    is_active
                 FROM halls
                 WHERE id = :id
                 LIMIT 1'
            );

            $statement->execute(['id' => $hallId]);

            $hall = $statement->fetch(\PDO::FETCH_ASSOC);
        } catch (Throwable $exception) {
            error_log(
                'Ошибка загрузки зала: '
                . $exception->getMessage()
            );

            http_response_code(500);
            exit('Не удалось загрузить зал. Попробуйте позже.');
        }

        if ($hall === false) {
            http_response_code(404);
            exit('Зал не найден.');
        }

        $errors = [];

        $name = (string) $hall['name'];
        $description = (string) ($hall['description'] ?? '');

        $csrfToken = hallEditCsrfToken();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!hallEditCsrfIsValid($_POST['csrf_token'] ?? null)) {
                http_response_code(403);
                exit(
                    'Не удалось проверить форму. '
                    . 'Обновите страницу и повторите отправку.'
                );
            }

            $submittedName = $_POST['name'] ?? '';
            $submittedDescription = $_POST['description'] ?? '';

            if (
                !is_string($submittedName)
                || !is_string($submittedDescription)
            ) {
                http_response_code(400);
                exit('Некорректные данные формы.');
            }

            $name = trim($submittedName);
            $description = trim($submittedDescription);

            if ($name === '') {
                $errors[] = 'Введите название зала.';
            } elseif (
                preg_match('/\A.{1,255}\z/us', $name) !== 1
            ) {
                $errors[] = 'Название должно содержать не более 255 символов.';
            }

            if (
                preg_match('/\A.{0,5000}\z/us', $description) !== 1
            ) {
                $errors[] = 'Описание должно содержать не более 5000 символов.';
            }

            if ($errors === []) {
                try {
                    $statement = $pdo->prepare(
                        'UPDATE halls
                         SET
                            name = :name,
                            description = :description,
                            updated_at = CURRENT_TIMESTAMP
                         WHERE id = :id'
                    );

                    $statement->execute([
                        'name' => $name,
                        'description' => $description === ''
                            ? null
                            : $description,
                        'id' => $hallId,
                    ]);

                    header('Location: /?page=admin_halls', true, 303);
                    exit;
                } catch (Throwable $exception) {
                    error_log(
                        'Ошибка сохранения зала: '
                        . $exception->getMessage()
                    );

                    $errors[] = 'Не удалось сохранить изменения. Попробуйте позже.';
                }
            }
        }

        require __DIR__ .
        '/../resources/views/admin/hall_edit.php';
        break;
        
    case 'admin_hall_seats':
        require __DIR__ . '/../src/Admin/hall_seats.php';
        break;
    
    case 'admin_movies':
    case 'admin_movie_edit':
    case 'admin_movie_delete':
        require __DIR__ . '/../src/Admin/movies.php';
        break;
     
    case 'admin_screenings':
    case 'admin_screening_edit':
    case 'admin_screenings_delete':
        require __DIR__ . '/../src/Admin/screenings.php';
        break;

    case 'booking_create':
        require __DIR__ . '/../src/Client/booking_create.php';
        break;

    case 'booking_result':
        require __DIR__ . '/../src/Client/booking_result.php';
        break;
    
    case 'admin_hall_delete':
        requireAdmin();
        require __DIR__ . '/../src/Admin/hall_delete.php';
        break;

    case 'admin_movie_delete':
        requireAdmin();
        require __DIR__ .'/../src/Admin/Movies.php';
        deleteMovie($pdo);
        break;

    case 'schedule':
    case 'home':
        require __DIR__ . '/../src/Client/home.php';
        break;

    default:
        http_response_code(404);

        echo '<!doctype html>';
        echo '<html lang="ru">';
        echo '<head>';
        echo '<meta charset="UTF-8">';
        echo '<meta name="viewport" '
            . 'content="width=device-width, initial-scale=1.0">';
        echo '<title>Страница не найдена</title>';
        echo '</head>';
        echo '<body>';
        echo '<h1>Страница не найдена</h1>';
        echo '<p>Проверьте адрес или вернитесь на афишу.</p>';
        echo '<p><a href="/index.php?page=home">';
        echo 'Открыть афишу';
        echo '</a></p>';
        echo '</body>';
        echo '</html>';
        break;
}
