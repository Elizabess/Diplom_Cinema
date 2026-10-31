<!doctype html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?= $isEdit ? 'Редактирование сеанса' : 'Управление сеансами' ?>
    </title>

    <link
        rel="stylesheet"
        href="/assets/admin-css/screenings.css"
    >
</head>

<body>
    <header class="page-header">
        <h1>
            <?= $isEdit ? 'Редактирование сеанса' : 'Сеансы' ?>
        </h1>

        <a class="header-link" href="/?page=admin">
            Панель администратора
        </a>
    </header>

    <main>
        <?php if ($notice !== ''): ?>
            <p class="notice notice-success" role="status">
                <?= screeningEscape($notice) ?>
            </p>
        <?php endif; ?>

        <section class="card">
            <h2>
                <?= $isEdit ? 'Данные сеанса' : 'Добавить сеанс' ?>
            </h2>

            <?php if ($errors !== []): ?>
                <div class="notice notice-error" role="alert">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li>
                                <?= screeningEscape($error) ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if ($movies === [] || $halls === []): ?>
                <p class="notice notice-error">
                    Сначала добавьте хотя бы один фильм
                    и хотя бы один зал.
                </p>
            <?php else: ?>
                <form
                    method="post"
                    action="<?= $isEdit
                        ? '/?page=admin_screening_edit&amp;id='
                            . (int) $screeningId
                        : '/?page=admin_screenings' ?>"
                >
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= screeningEscape($csrfToken) ?>"
                    >

                    <div class="field">
                        <label for="screening-movie">
                            Фильм
                        </label>

                        <select
                            id="screening-movie"
                            name="movie_id"
                            required
                            <?= $hasTickets ? 'disabled' : '' ?>
                        >
                            <option value="">
                                Выберите фильм
                            </option>

                            <?php foreach ($movies as $movie): ?>
                                <option
                                    value="<?= (int) $movie['id'] ?>"
                                    <?= $form['movie_id'] === (string) $movie['id']
                                        ? 'selected'
                                        : '' ?>
                                >
                                    <?= screeningEscape(
                                        (string) $movie['title']
                                    ) ?>
                                    —
                                    <?= (int) $movie['duration_minutes'] ?> мин
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label for="screening-hall">
                            Зал
                        </label>

                        <select
                            id="screening-hall"
                            name="hall_id"
                            required
                            <?= $hasTickets ? 'disabled' : '' ?>
                        >
                            <option value="">
                                Выберите зал
                            </option>

                            <?php foreach ($halls as $hall): ?>
                                <option
                                    value="<?= (int) $hall['id'] ?>"
                                    <?= $form['hall_id'] === (string) $hall['id']
                                        ? 'selected'
                                        : '' ?>
                                >
                                    <?= screeningEscape(
                                        (string) $hall['name']
                                    ) ?>
                                    —
                                    <?= (int) $hall['rows_count'] ?> рядов,
                                    <?= (int) $hall['seats_per_row_count'] ?>
                                    мест в ряду
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label for="screening-start">
                            Дата и время начала
                        </label>

                        <input
                            id="screening-start"
                            type="datetime-local"
                            name="start_at"
                            required
                            value="<?= screeningEscape($form['start_at']) ?>"
                            <?= $hasTickets ? 'readonly' : '' ?>
                        >

                        <p class="hint">
                            Время окончания рассчитывается автоматически
                            по продолжительности фильма.
                        </p>
                    </div>

                    <div class="field">
                        <label for="screening-price-standard">
                            Цена обычного места, ₽
                        </label>

                        <input
                            id="screening-price-standard"
                            type="number"
                            name="price_standard"
                            min="1"
                            max="10000"
                            step="1"
                            required
                            value="<?= screeningEscape($form['price_standard']) ?>"
                        >
                    </div>

                    <div class="field">
                        <label for="screening-price-vip">
                            Цена VIP-места, ₽
                        </label>

                        <input
                            id="screening-price-vip"
                            type="number"
                            name="price_vip"
                            min="1"
                            max="10000"
                            step="1"
                            required
                            value="<?= screeningEscape($form['price_vip']) ?>"
                        >
                    </div>

                    <div class="field">
                        <label for="screening-active">
                            Статус сеанса
                        </label>

                        <select
                            id="screening-active"
                            name="is_active"
                        >
                            <option
                                value="1"
                                <?= $form['is_active'] === '1' ? 'selected' : '' ?>
                            >
                                Активен
                            </option>

                            <option
                                value="0"
                                <?= $form['is_active'] === '0' ? 'selected' : '' ?>
                            >
                                Неактивен
                            </option>
                        </select>

                        <p class="hint">
                            Изменение статуса не удаляет
                            и не отменяет существующие билеты.
                        </p>
                    </div>

                    <div
                    class="actions">
                        <button type="submit">
                            <?= $isEdit
                                ? 'Сохранить изменения'
                                : 'Добавить сеанс' ?>
                        </button>

                        <?php if ($isEdit): ?>
                            <a href="/?page=admin_screenings">
                                Отмена
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            <?php endif; ?>
        </section>

        <?php if (!$isEdit): ?>
            <section class="card">
                <h2>Список сеансов</h2>

                <?php if ($listError !== ''): ?>
                    <p class="notice notice-error" role="alert">
                        <?= screeningEscape($listError) ?>
                    </p>

                <?php elseif ($screenings === []): ?>
                    <p>Сеансов пока нет.</p>

                <?php else: ?>
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th scope="col">ID</th>
                                    <th scope="col">Фильм</th>
                                    <th scope="col">Зал</th>
                                    <th scope="col">Начало</th>
                                    <th scope="col">Окончание</th>
                                    <th scope="col">Обычный</th>
                                    <th scope="col">VIP</th>
                                    <th scope="col">Статус</th>
                                    <th scope="col">Действия</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php foreach ($screenings as $item): ?>
                                    <tr>
                                        <td>
                                            <?= (int) $item['id'] ?>
                                        </td>

                                        <td>
                                            <?= screeningEscape(
                                                (string) $item['movie_title']
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= screeningEscape(
                                                (string) $item['hall_name']
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= screeningEscape(
                                                screeningFormatDateTime(
                                                    (string) $item['start_at']
                                                )
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= screeningEscape(
                                                screeningFormatDateTime(
                                                    (string) $item['end_at']
                                                )
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= (int) $item['price_standard'] ?> ₽
                                        </td>

                                        <td>
                                            <?= (int) $item['price_vip'] ?> ₽
                                        </td>

                                        <td>
                                            <?php if ((int) $item['is_active'] === 1): ?>
                                                <span class="status-active">
                                                    Активен
                                                </span>
                                            <?php else: ?>
                                                <span class="status-inactive">
                                                    Неактивен
                                                </span>
                                            <?php endif; ?>
                                        </td>

                                        <td>
                                            <a href="/?page=admin_screening_edit&amp;id=<?= (int) $item['id'] ?>">
                                                Редактировать
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <p>
            <a href="/?page=admin">
                Назад в панель администратора
            </a>
        </p>
    </main>
</body>
</html>