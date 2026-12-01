<!doctype html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?= $isEdit ? 'Редактирование фильма' : 'Управление фильмами' ?>
    </title>

    <link
        rel="stylesheet"
        href="/assets/admin-css/movies.css"
    >
</head>

<body>
    <header class="page-header">
        <h1>
            <?= $isEdit ? 'Редактирование фильма' : 'Фильмы' ?>
        </h1>

        <a class="header-link" href="/?page=admin">
            Панель администратора
        </a>
    </header>

    <main>
        <?php if ($notice !== ''): ?>
            <p class="notice notice-success" role="status">
                <?= movieEscape($notice) ?>
            </p>
        <?php endif; ?>

        <?php if (!empty($errorNotice)): ?>
            <p class="notice notice-error" role="alert">
                <?= movieEscape($errorNotice) ?>
            </p>
        <?php endif; ?>

        <section class="card">
            <h2>
                <?= $isEdit ? 'Данные фильма' : 'Добавить фильм' ?>
            </h2>

            <?php if ($errors !== []): ?>
                <div class="notice notice-error" role="alert">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li>
                                <?= movieEscape($error) ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form
                method="post"
                action="<?= $isEdit
                    ? '/?page=admin_movie_edit&amp;id=' . (int) $movieId
                    : '/?page=admin_movies' ?>"
            >
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= movieEscape($csrfToken) ?>"
                >

                <div class="field">
                    <label for="movie-title">
                        Название фильма
                    </label>

                    <input
                        id="movie-title"
                        type="text"
                        name="title"
                        maxlength="255"
                        required
                        value="<?= movieEscape($form['title']) ?>"
                    >
                </div>

                <div class="field">
                    <label for="movie-description">
                        Описание
                    </label>

                    <textarea
                        id="movie-description"
                        name="description"
                        maxlength="10000"
                    ><?= movieEscape($form['description']) ?></textarea>
                </div>

                <div class="field">
                    <label for="movie-duration">
                        Продолжительность, минут
                    </label>

                    <input
                        id="movie-duration"
                        type="number"
                        name="duration_minutes"
                        min="1"
                        max="600"
                        step="1"
                        required
                        value="<?= movieEscape($form['duration_minutes']) ?>"
                        <?= $durationLocked ? 'readonly' : '' ?>
                    >

                    <?php if ($durationLocked): ?>
                        <p class="hint">
                            У фильма есть сеансы.
                            Продолжительность менять нельзя,
                            чтобы не нарушить время их окончания.
                        </p>
                    <?php endif; ?>
                </div>

                <div class="field">
                    <label for="movie-poster">
                        Путь к постеру
                    </label>

                    <input
                        id="movie-poster"
                        type="text"
                        name="poster_url"
                        maxlength="255"
                        placeholder="/assets/posters/movie.jpg"
                        value="<?= movieEscape($form['poster_url']) ?>"
                        >

                    <p class="hint">
                        Поле необязательное.
                        Сначала поместите картинку в
                        public/assets/posters.
                        Здесь укажите путь без public.
                    </p>
                </div>

                <div class="field">
                    <label for="movie-active">
                        Статус в каталоге
                    </label>

                    <select
                        id="movie-active"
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
                        Изменение этого статуса не отменяет
                        существующие сеансы.
                    </p>
                </div>

                <div class="actions">
                    <button type="submit">
                        <?= $isEdit
                            ? 'Сохранить изменения'
                            : 'Добавить фильм' ?>
                    </button>

                    <?php if ($isEdit): ?>
                        <a href="/?page=admin_movies">
                            Отмена
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </section>

        <?php if (!$isEdit): ?>
            <section class="card">
                <h2>Список фильмов</h2>

                <?php if ($listError !== ''): ?>
                    <p class="notice notice-error" role="alert">
                        <?= movieEscape($listError) ?>
                    </p>

                <?php elseif ($movies === []): ?>
                    <p>Фильмов пока нет.</p>

                <?php else: ?>
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th scope="col">ID</th>
                                    <th scope="col">Постер</th>
                                    <th scope="col">Название</th>
                                    <th scope="col">Минут</th>
                                    <th scope="col">Статус</th>
                                    <th scope="col">Действия</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php foreach ($movies as $item): ?>
                                    <tr>
                                        <td>
                                            <?= (int) $item['id'] ?>
                                        </td>

                                        <td>
                                            <?php
                                            $poster = (string) (
                                                $item['poster_url'] ?? ''
                                            );

                                            $allowedPoster = preg_match(
                                                '~\A/assets/posters/'
                                                . '[A-Za-z0-9][A-Za-z0-9_-]*'
                                                . '\.(?:jpg|jpeg|png|webp)\z~i',
                                                $poster
                                            ) === 1;
                                            ?>

                                            <?php if ($allowedPoster): ?>
                                                <img
                                                class="poster"
                                                    src="<?= movieEscape($poster) ?>"
                                                    alt="<?= movieEscape(
                                                        'Постер: '
                                                        . (string) $item['title']
                                                    ) ?>"
                                                    loading="lazy"
                                                >
                                            <?php else: ?>
                                                <span class="hint">
                                                    Не задан
                                                </span>
                                            <?php endif; ?>
                                        </td>

                                        <td>
                                            <?= movieEscape(
                                                (string) $item['title']
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= (int) $item['duration_minutes'] ?>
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
                                            <a href="/?page=admin_movie_edit&amp;id=<?= (int) $item['id'] ?>">
                                                Редактировать
                                            </a>

                                            |

                                            <button
                                                type="button"
                                                class="button-danger"
                                                data-popup-open="remove-movie-<?= (int) $item['id'] ?>"
                                            >
                                                Удалить
                                            </button>
                                        </td>
                                    </tr>
                                    <div
                                        class="popup"
                                        id="remove-movie-<?= (int) $item['id'] ?>"
                                    >
                                        <div class="popup__content">
                                            <h2>Удалить фильм?</h2>

                                            <p>
                                                Фильм
                                                «<?= movieEscape((string) $item['title']) ?>»
                                                будет удалён безвозвратно.
                                            </p>

                                            <div class="popup__actions">
                                                <a
                                                    class="button-danger"
                                                    href="/?page=admin_movie_delete&amp;id=<?= (int) $item['id'] ?>"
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
            <a href="/?page=admin">
                Назад в панель администратора
            </a>
        </p>
    </main>
</body>
</html>