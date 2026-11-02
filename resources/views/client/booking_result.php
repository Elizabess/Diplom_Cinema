<!doctype html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Бронирование сохранено</title>

    <link
        rel="stylesheet"
        href="/assets/client-css/hall-booking.css"
    >
</head>

<body>
    <header class="booking-header">
        <h1>Бронирование сохранено</h1>

        <a href="/index.php?page=schedule">
            Расписание
        </a>
    </header>

    <main class="booking-main">
        <section class="booking-card">
            <h2>
                <?= bookingResultEscape(
                    (string) $draft['movie_title']
                ) ?>
            </h2>

            <p>
                Зал:
                <?= bookingResultEscape(
                    (string) $draft['hall_name']
                ) ?>
            </p>

            <p>
                Начало, московское время:
                <?= bookingResultEscape(
                    (string) $draft['start_at']
                ) ?>
            </p>

            <p>
                Создано билетов:
                <?= count($tickets) ?>
            </p>

            <p>
                Общая стоимость:
                <?= bookingResultEscape(
                    bookingResultMoney(
                        number_format(
                            $totalKopecks / 100,
                            2,
                            '.',
                            ''
                        )
                    )
                ) ?>
            </p>

            <p class="booking-note">
                Это подтверждение бронирования.
                Банковская оплата не выполнялась.
                Автоматическое снятие брони пока не реализовано.
            </p>
        </section>

        <?php foreach ($tickets as $ticket): ?>
            <section class="booking-card">
                <h2>
                    Билет № <?= (int) $ticket['id'] ?>
                </h2>

                <p>
                    Ряд <?= (int) $ticket['row_num'] ?>,
                    место <?= (int) $ticket['seat_number'] ?>
                </p>

                <p>
                    Тип:
                    <?= $ticket['type'] === 'vip'
                        ? 'VIP'
                        : 'обычное' ?>
                </p>

                <p>
                    Цена:
                    <?= bookingResultEscape(
                        bookingResultMoney(
                            (string) $ticket['price']
                        )
                    ) ?>
                </p>

                <p>
                    Статус:
                    <?= bookingResultEscape(
                        (string) $ticket['status']
                    ) ?>
                </p>

                <p>Код билета:</p>

                <code class="ticket-code"><?= bookingResultEscape(
                    (string) $ticket['booking_code']
                ) ?></code>

                <p>
                    <a href="/index.php?page=ticket&amp;code=<?= bookingResultEscape(
                        rawurlencode(
                            (string) $ticket['booking_code']
                        )
                    ) ?>">
                        Открыть отдельный билет
                    </a>
                </p>
            </section>
        <?php endforeach; ?>

        <section class="booking-card">
            <p>
                Сохраните коды билетов.
                Страница результата пока доступна
                только в текущей браузерной сессии.
            </p>

            <a href="/index.php?page=schedule">
                Вернуться к расписанию
            </a>
        </section>
    </main>
</body>
</html>