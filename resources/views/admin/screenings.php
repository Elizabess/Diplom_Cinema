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

        <a
            class="header-link"
            href="/index.php?page=admin"
        >
            Панель администратора
        </a>
    </header>

    <main>
        <?php if ($notice !== ''): ?>
            <p
                class="notice notice-success"
                role="status"
            >
                <?= screeningEscape($notice) ?>
            </p>
        <?php endif; ?>

        <?php if (!empty($errorNotice)): ?>
            <p
                class="notice notice-error"
                role="alert"
            >

                <?= screeningEscape($errorNotice) ?>
            </p>
        <?php endif; ?>

        <section class="card">
            <h2>
                <?= $isEdit ? 'Данные сеанса' : 'Добавить сеанс' ?>
            </h2>

            <?php if ($errors !== []): ?>
                <div
                    class="notice notice-error"
                    role="alert"
                >
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li>
                                <?= screeningEscape($error) ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if ($isEdit && $hasTickets): ?>
                <p class="notice notice-error">
                    У сеанса есть билеты.
                    Редактирование заблокировано.
                </p>

                <p>
                    Нельзя изменять фильм, зал, время,
                    цены и активность сеанса с билетами.
                </p>

                <p>
                    <a href="/index.php?page=admin_screenings">
                        Вернуться к списку сеансов
                    </a>
                </p>

            <?php elseif ($movies === [] || $halls === []): ?>
                <p class="notice notice-error">
                    Для создания или редактирования сеанса
                    необходимы хотя бы один фильм
                    и хотя бы один зал.
                </p>

                <div class="actions">
                    <a href="/index.php?page=admin_movies">
                        Управление фильмами
                    </a>

                    <a href="/index.php?page=admin_halls">
                        Управление залами
                    </a>
                </div>

            <?php else: ?>
                <form
                    method="post"
                    action="<?= $isEdit
                        ? '/index.php?page=admin_screening_edit&amp;id='
                            . (int) $screeningId
                        : '/index.php?page=admin_screenings' ?>"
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
                        >
                            <option value="">
                                Выберите фильм
                            </option>

                            <?php foreach ($movies as $movie): ?>
                                <option
                                    value="<?= (int) $movie['id'] ?>"
                                    <?= (string) $form['movie_id']
                                        === (string) $movie['id']
                                        ? 'selected'
                                        : '' ?>
                                        >
                                    <?= screeningEscape(
                                        (string) $movie['title']
                                    ) ?>
                                    —
                                    <?= (int) $movie['duration_minutes'] ?>
                                    мин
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
                        >
                            <option value="">
                                Выберите зал
                            </option>

                            <?php foreach ($halls as $hall): ?>
                                <option
                                    value="<?= (int) $hall['id'] ?>"
                                    <?= (string) $form['hall_id']
                                        === (string) $hall['id']
                                        ? 'selected'
                                        : '' ?>
                                >
                                    <?= screeningEscape(
                                        (string) $hall['name']
                                    ) ?>
                                    —
                                    рядов:
                                    <?= (int) $hall['rows_count'] ?>,
                                    позиций в ряду:
                                    <?= (int) $hall['seats_per_row_count'] ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label for="screening-start">
                            Дата и время начала, Москва
                        </label>

                        <input
                            id="screening-start"
                            type="datetime-local"
                            name="start_at"
                            step="60"
                            required
                            aria-describedby="screening-start-hint"
                            value="<?= screeningEscape(
                                (string) $form['start_at']
                            ) ?>"
                        >

                        <p
                            id="screening-start-hint"
                            class="hint"
                        >
                            Укажите будущее время по Москве.
                            Время окончания рассчитывается
                            автоматически по продолжительности фильма.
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
                            aria-describedby="screening-standard-hint"
                            value="<?= screeningEscape(
                                (string) $form['price_standard']
                            ) ?>"
                        >

                        <p
                            id="screening-standard-hint"
                            class="hint"
                        >
                            Целое число от 1 до 10000 рублей.
                        </p>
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
                            aria-describedby="screening-vip-hint"
                            value="<?= screeningEscape(
                                (string) $form['price_vip']
                            ) ?>"
                        >

                        <p
                            id="screening-vip-hint"
                            class="hint"
                        >
                            Целое число от 1 до 10000 рублей.
                        </p>
                    </div>

                    <div class="field">
                        <label for="screening-active">
                            Статус сеанса
                        </label>

                        <select
                            id="screening-active"
                            name="is_active"
                            required
                            aria-describedby="screening-active-hint"
                        >
                            <option
                                value="1"
                                <?= (string) $form['is_active'] === '1'
                                    ? 'selected'
                                    : '' ?>
                            >
                                Активен
                            </option>

                            <option
                                value="0"
                                <?= (string) $form['is_active'] === '0'
                                    ? 'selected'
                                    : '' ?>
                            >
                                Неактивен
                            </option>
                        </select>

                        <p
                            id="screening-active-hint"
                            class="hint"
                        >
                            Активный будущий сеанс отображается
                            в клиентском расписании.
                            Неактивный сеанс скрыт,
                            но остаётся в базе данных.
                            После появления билетов
                            редактирование сеанса блокируется.
                        </p>
                    </div>

                    <div class="actions">
                        <button type="submit">
                            <?= $isEdit
                                ? 'Сохранить изменения'
                                : 'Добавить сеанс' ?>
                        </button>

                        <?php if ($isEdit): ?>
                            <a href="/index.php?page=admin_screenings">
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

                <p class="hint">
                    Даты и время указаны по Москве.
                    Статус «Активен» сам по себе не означает,
                    что сеанс ещё не начался.
                </p>

                <?php if ($listError !== ''): ?>
                    <p
                        class="notice notice-error"
                        role="alert"
                    >
                        <?= screeningEscape($listError) ?>
                    </p>

                <?php elseif ($screenings === []): ?>
                    <p>Сеансов пока нет.</p>

                <?php else: ?>
                    <div
                    class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th scope="col">ID</th>
                                    <th scope="col">Фильм</th>
                                    <th scope="col">Зал</th>
                                    <th scope="col">Начало</th>
                                    <th scope="col">Окончание</th>
                                    <th scope="col">Обычное место</th>
                                    <th scope="col">VIP-место</th>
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
                                            <?= screeningEscape(
                                                number_format(
                                                    (float) $item['price_standard'],
                                                    2,
                                                    ',',
                                                    ' '
                                                )
                                            ) ?>
                                            ₽
                                        </td>

                                        <td>
                                            <?= screeningEscape(
                                                number_format(
                                                    (float) $item['price_vip'],
                                                    2,
                                                    ',',
                                                    ' '
                                                )
                                            ) ?>
                                            ₽
                                        </td>

                                        <td>
                                            <?php if ((int) $item['is_active'] === 1): ?>
                                                <span class="status-active">
                                                    Активен
                                                </span>
                                            <?php else:
                                            ?>
                                                <span class="status-inactive">
                                                    Неактивен
                                                </span>
                                            <?php endif; ?>
                                        </td>

                                        <td>
                                            <a href="/index.php?page=admin_screening_edit&amp;id=<?= (int) $item['id'] ?>">
                                                Открыть
                                            </a>

                                            |
                                            <button
                                                type="button"
                                                class="button-danger"
                                                data-popup-open="remove-screening-<?= (int) $item['id'] ?>"
                                            >
                                                Удалить
                                            </button>
                                        </td>
                                    </tr>
                                    <div
                                        class="popup"
                                        id="remove-screening-<?= (int) $item['id'] ?>"
                                    >
                                        <div class="popup__content">
                                            <h2>Удалить сеанс?</h2>

                                            <p>
                                                Сеанс фильма
                                                «<?= screeningEscape(
                                                    (string) $item['movie_title']
                                                ) ?>»
                                                будет удалён безвозвратно.
                                            </p>

                                            <div class="popup__actions">
                                                <a
                                                    class="button-danger"
                                                    href="/?page=admin_screening_delete&amp;id=<?= (int) $item['id'] ?>"
                                                >
                                                    Удалить
                                                </a>

                                                <button
                                                    type="button"
                                                    data-popup-close
                                                >
                                                    Отмена
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <p>
            <a href="/index.php?page=admin">
                Назад в панель администратора
            </a>
        </p>
    </main>

    <script>
        document.addEventListener('click', function (event) {
            const trigger = event.target.closest('[data-popup-open]');

            if (!trigger) {
                return;
            }

            const popupId = trigger.getAttribute('data-popup-open');
            const popup = document.getElementById(popupId);

            if (popup) {
                popup.classList.add('is-open');
            }
        });

        document.addEventListener('click', function (event) {
            const closer = event.target.closest('[data-popup-close]');

            if (!closer) {
                return;
            }

            const popup = closer.closest('.popup');

            if (popup) {
                popup.classList.remove('is-open');
            }
        });
    </script>
</body>
</html>