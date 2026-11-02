<!doctype html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Идём в кино — афиша</title>

    <link
        rel="stylesheet"
        href="/assets/client-css/normalize.css"
    >

    <link
        rel="stylesheet"
        href="/assets/client-css/styles.css"
    >

    <link
        rel="stylesheet"
        href="/assets/client-css/home.css"
    >
</head>

<body class="home-page">
    <header class="home-header">
        <a
            class="home-logo"
            href="/index.php?page=home"
        >
            ИДЁМ<span>В</span>КИНО
        </a>

        <nav
            class="home-navigation"
            aria-label="Основная навигация"
        >
            <a
                href="/index.php?page=home"
                aria-current="page"
            >
                Афиша
            </a>

            <a href="/index.php?page=ticket">
                Открыть билет
            </a>
        </nav>
    </header>

    <main class="home-main">
        <h1 class="home-title">Афиша сеансов</h1>

        <p class="home-timezone">
            Дата и время указаны по Москве.
        </p>

        <nav
            class="home-calendar"
            aria-label="Выбор даты сеанса"
        >
            <?php foreach ($calendarDays as $day): ?>
                <a
                    class="home-day<?= $day['is_selected']
                        ? ' home-day-selected'
                        : '' ?><?= $day['is_weekend']
                        ? ' home-day-weekend'
                        : '' ?>"
                    href="/index.php?page=home&amp;date=<?= clientHomeEscape(
                        $day['date']
                    ) ?>"
                    <?= $day['is_selected']
                        ? 'aria-current="date"'
                        : '' ?>
                >
                    <span class="home-day-label">
                        <?= $day['is_today']
                            ? 'Сегодня'
                            : clientHomeEscape($day['weekday']) ?>
                    </span>

                    <time datetime="<?= clientHomeEscape(
                        $day['date']
                    ) ?>">
                        <?= clientHomeEscape(
                            $day['number']
                        ) ?>
                    </time>
                </a>
            <?php endforeach; ?>
        </nav>

        <h2 class="home-date-title">
            Сеансы на
            <?= clientHomeEscape(
                $selectedDate->format('d.m.Y')
            ) ?>
        </h2>

        <?php if ($error !== ''): ?>
            <div
                class="home-message home-message-error"
                role="alert"
            >
                <p><?= clientHomeEscape($error) ?></p>

                <a href="/index.php?page=home">
                    Открыть афишу на сегодня
                </a>
            </div>

        <?php elseif ($moviesForDay === []): ?>
            <div class="home-message">
                <p>
                    На выбранную дату нет доступных
                    будущих сеансов.
                </p>

                <p>
                    Выберите другой день в календаре.
                </p>
            </div>

        <?php else: ?>
            <div class="home-movies">
                <?php foreach ($moviesForDay as $movie): ?>
                    <article class="home-movie">
                        <div class="home-movie-info">
                            <div class="home-poster-box">
                                <?php if ($movie['poster'] !== null): ?>
                                    <img
                                        class="home-poster"
                                        src="<?= clientHomeEscape(
                                            $movie['poster']
                                        ) ?>"
                                        alt="<?= clientHomeEscape(
                                            'Постер фильма '
                                            . $movie['title']
                                        ) ?>"
                                        width="150"
                                        height="220"
                                        loading="lazy"
                                    >
                                <?php else: ?>
                                    <div class="home-poster-placeholder">
                                        Постер не задан
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="home-description">
                                <h3 class="home-movie-title">
                                    <?= clientHomeEscape(
                                        $movie['title']
                                    ) ?>
                                </h3>

                                <?php if ($movie['description'] !== ''): ?>
                                    <p class="home-synopsis">
                                        <?= clientHomeEscape(
                                            $movie['description']
                                        ) ?>
                                    </p>
                                <?php endif; ?>

                                <p class="home-duration">
                                    Продолжительность:
                                    <?= $movie['duration_minutes'] ?>
                                    мин.
                                </p>
                            </div>
                        </div>

                        <?php foreach ($movie['halls'] as $hall): ?>
                            <section class="home-hall">
                                <h4 class="home-hall-title">
                                    Зал:
                                    <?= clientHomeEscape(
                                        $hall['name']
                                    ) ?>
                                </h4>

                                <ul class="home-screenings">
                                    <?php foreach ($hall['screenings'] as $screening): ?>
                                        <li class="home-screening">
                                            <a
                                                class="home-time-link"
                                                href="/index.php?page=hall&amp;screening_id=<?= $screening['id'] ?>"
                                                aria-label="<?= clientHomeEscape(
                                                    'Выбрать места на '
                                                    . clientHomeTime(
                                                        $screening['start_at']
                                                    )
                                                    . ', фильм '
                                                    . $movie['title']
                                                    . ', зал '
                                                    . $hall['name']
                                                ) ?>"
                                            >
                                                <time datetime="<?= clientHomeEscape(
                                                    str_replace(
                                                        ' ',
                                                        'T',
                                                        $screening['start_at']
                                                    ) . '+03:00'
                                                ) ?>">
                                                    <?= clientHomeEscape(
                                                        clientHomeTime(
                                                            $screening['start_at']
                                                        )
                                                    ) ?>
                                                </time>
                                                </a>

                                            <p class="home-screening-prices">
                                                Обычное:
                                                <?= clientHomeEscape(
                                                    clientHomeMoney(
                                                        $screening['price_standard']
                                                    )
                                                ) ?>

                                                

                                                VIP:
                                                <?= clientHomeEscape(
                                                    clientHomeMoney(
                                                        $screening['price_vip']
                                                    )
                                                ) ?>
                                            </p>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </section>
                        <?php endforeach; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <footer class="home-footer">
        <p>
            Выберите время сеанса,
            затем свободные места в зале.
        </p>

        <a href="/index.php?page=ticket">
            Уже есть бронирование? Открыть билет
        </a>
    </footer>
</body>
</html>