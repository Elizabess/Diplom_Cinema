<!doctype html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Расписание сеансов</title>

    <link
        rel="stylesheet"
        href="/assets/client-css/normalize.css"
    >

    <link
        rel="stylesheet"
        href="/assets/client-css/schedule.css"
    >
</head>

<body>
    <header class="page-header">
        <h1>Расписание сеансов</h1>

        <a class="header-link" href="/?page=home">
            На главную
        </a>
    </header>

    <main>
        <?php if ($error !== ''): ?>
            <p class="notice notice-error" role="alert">
                <?= scheduleEscape($error) ?>
            </p>
        <?php endif; ?>

        <?php if ($error === '' && $screenings === []): ?>
            <p class="empty">
                Ближайших сеансов пока нет.
            </p>
        <?php endif; ?>

        <div class="screenings">
            <?php foreach ($screenings as $screening): ?>
                <article class="screening-card">
                    <div class="poster-box">
                        <?php
                        $poster = (string) (
                            $screening['poster_url'] ?? ''
                        );

                        $posterIsValid = preg_match(
                            '~\A/assets/posters/'
                            . '[A-Za-z0-9][A-Za-z0-9_-]*'
                            . '\.(?:jpg|jpeg|png|webp)\z~i',
                            $poster
                        ) === 1;
                        ?>

                        <?php if ($posterIsValid): ?>
                            <img
                                class="poster"
                                src="<?= scheduleEscape($poster) ?>"
                                alt="<?= scheduleEscape(
                                    'Постер фильма '
                                    . (string) $screening['title']
                                ) ?>"
                                loading="lazy"
                            >
                        <?php else: ?>
                            <div class="poster-placeholder">
                                Нет постера
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="screening-info">
                        <h2>
                            <?= scheduleEscape(
                                (string) $screening['title']
                            ) ?>
                        </h2>

                        <p class="meta">
                            <?= scheduleEscape(
                                scheduleFormatDuration(
                                    (int) $screening['duration_minutes']
                                )
                            ) ?>
                            |
                            Зал:
                            <?= scheduleEscape(
                                (string) $screening['hall_name']
                            ) ?>
                        </p>

                        <?php if ((string) ($screening['description'] ?? '') !== ''): ?>
                            <p class="description">
                                <?= scheduleEscape(
                                    (string) $screening['description']
                                ) ?>
                            </p>
                        <?php endif; ?>

                        <dl class="details">
                            <div>
                                <dt>Начало</dt>
                                <dd>
                                    <?= scheduleEscape(
                                        scheduleFormatDateTime(
                                            (string) $screening['start_at']
                                        )
                                    ) ?>
                                </dd>
                            </div>

                            <div>
                                <dt>Окончание</dt>
                                <dd>
                                    <?= scheduleEscape(
                                        scheduleFormatDateTime(
                                            (string) $screening['end_at']
                                        )
                                    ) ?>
                                </dd>
                            </div>

                            <div>
                                <dt>Обычное место</dt>
                                <dd>
                                    <?= (int) $screening['price_standard'] ?> ₽
                                </dd>
                            </div>

                            <div>
                                <dt>VIP-место</dt>
                                <dd>
                                    <?= (int) $screening['price_vip'] ?> ₽
                                </dd>
                            </div>
                        </dl>

                        <a
                            class="select-button"
                            href="/index.php?page=hall&amp;screening_id=<?= (int) $screening['id'] ?>"
                        >
                            Выбрать места
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <nav class="client-nav">
            <a href="/?page=home">Главная</a>
            <a href="/?page=health">Проверка приложения</a>
            <a href="/?page=tables">Таблицы</a>
        </nav>
    </main>
</body>
</html>