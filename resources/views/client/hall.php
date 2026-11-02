<!doctype html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Выбор мест</title>

    <link
        rel="stylesheet"
        href="/assets/client-css/hall-booking.css"
    >

    <script
        src="/assets/client-js/hall-booking.js"
        defer
    ></script>
</head>

<body>
    <header class="booking-header">
        <h1>Идём в кино</h1>

        <a href="/index.php?page=schedule">
            Расписание
        </a>
    </header>

    <main class="booking-main">
        <section class="booking-card">
            <h2>
                <?= clientHallEscape(
                    (string) $screening['movie_title']
                ) ?>
            </h2>

            <p>
                Зал:
                <?= clientHallEscape(
                    (string) $screening['hall_name']
                ) ?>
            </p>

            <p>
                Начало:
                <?= clientHallEscape(
                    clientHallDate(
                        (string) $screening['start_at']
                    )
                ) ?>
            </p>

            <p>
                Окончание:
                <?= clientHallEscape(
                    clientHallDate(
                        (string) $screening['end_at']
                    )
                ) ?>
            </p>

            <p>
                Обычное:
                <?= clientHallEscape(
                    clientHallMoney($prices['standard'])
                ) ?>.
                VIP:
                <?= clientHallEscape(
                    clientHallMoney($prices['vip'])
                ) ?>.
            </p>
        </section>

        <?php if ($errors !== []): ?>
            <div class="notice notice-error" role="alert">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li>
                            <?= clientHallEscape($error) ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if ($previewReady): ?>
            <section class="booking-card preview">
                <h2>Выбор проверен сервером</h2>

                <ul>
                    <?php foreach ($selectionSummary as $seat): ?>
                        <li>
                            Ряд <?= (int) $seat['row'] ?>,
                            место <?= (int) $seat['number'] ?>,
                            <?= $seat['type'] === 'vip'
                                ? 'VIP'
                                : 'обычное' ?> —
                            <?= clientHallEscape(
                                clientHallMoney(
                                    (int) $seat['price']
                                )
                            ) ?>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <p>
                    Итого:
                    <?= clientHallEscape(
                        clientHallMoney($totalKopecks)
                    ) ?>
                </p>

                <p>
                    Это проверка выбора, а не бронирование.
                    До подтверждения места не удерживаются.
                </p>

                <?php
                $bookingRequestIsValid =
                    isset($bookingRequest)
                    && is_string($bookingRequest)
                    && preg_match(
                        '/\A[a-f0-9]{64}\z/',
                        $bookingRequest
                    ) === 1;
                ?>

                <?php if ($bookingRequestIsValid): ?>
                    <form
                        id="booking-confirm-form"
                        method="post"
                        action="/index.php?page=booking_create"
                    >
                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= clientHallEscape($csrfToken) ?>"
                        >

                        <input
                            type="hidden"
                            name="booking_request"
                            value="<?= clientHallEscape($bookingRequest) ?>"
                        >

                        <div class="booking-actions">
                            <button type="submit">
                                Забронировать выбранные места
                            </button>
                        </div>
                    </form>

                    <p class="booking-note">
                        Будет забронирован список,
                        показанный выше.
                        Если изменили кресла на схеме,
                        сначала снова нажмите «Проверить выбор».
                    </p>

                <?php else: ?>
                    <p class="notice notice-error">
                        Черновик бронирования не создан.
                        Проверьте обработчик src/Client/hall.php:
                        после успешной проверки выбора он должен
                        сформировать переменную $bookingRequest
                        и сохранить черновик в сессии.
                    </p>
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <section class="booking-card">
            <h2>Выберите места</h2>

            <div class="legend">
                <span><i class="sample sample-standard"></i> Обычное</span>
                <span><i class="sample sample-vip"></i> VIP</span>
                <span><i class="sample sample-occupied"></i> Занято</span>
                <span><i class="sample sample-selected"></i> Выбрано</span>
            </div>

            <form
                id="booking-form"
                method="post"
                action="/index.php?page=hall&amp;screening_id=<?= (int) $screeningId ?>"
            >
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= clientHallEscape($csrfToken) ?>"
                >

                <div
                class="hall-scroll">
                    <div class="hall-scheme">
                        <div class="hall-screen">ЭКРАН</div>

                        <?php for ($row = 1; $row <= $rowsCount; $row++): ?>
                            <div class="hall-row">
                                <span class="row-name">
                                    Ряд <?= $row ?>
                                </span>

                                <?php for ($number = 1; $number <= $seatsPerRow; $number++): ?>
                                    <?php
                                    $position = $row . ':' . $number;
                                    $seat = $seatsByPosition[$position] ?? null;
                                    ?>

                                    <?php if ($seat === null): ?>
                                        <span
                                            class="hall-gap"
                                            aria-hidden="true"
                                        ></span>

                                    <?php else: ?>
                                        <?php
                                        $description =
                                            'Ряд ' . $row
                                            . ', место ' . $number
                                            . ', '
                                            . (
                                                $seat['type'] === 'vip'
                                                    ? 'VIP'
                                                    : 'обычное'
                                            )
                                            . ', '
                                            . clientHallMoney($seat['price'])
                                            . (
                                                $seat['occupied']
                                                    ? ', занято'
                                                    : ', свободно'
                                            );
                                        ?>

                                        <label
                                            class="seat-cell"
                                            title="<?= clientHallEscape($description) ?>"
                                        >
                                            <input
                                                class="seat-input"
                                                type="checkbox"
                                                name="seat_ids[]"
                                                value="<?= $seat['id'] ?>"
                                                data-row="<?= $row ?>"
                                                data-number="<?= $number ?>"
                                                data-price="<?= $seat['price'] ?>"
                                                aria-label="<?= clientHallEscape($description) ?>"
                                                <?= $seat['occupied'] ? 'disabled' : '' ?>
                                                <?= isset($selectedLookup[$seat['id']])
                                                    ? 'checked'
                                                    : '' ?>
                                            >

                                            <span class="seat-face seat-<?= clientHallEscape($seat['type']) ?>">
                                                <?= $number ?>
                                            </span>
                                        </label>
                                    <?php endif; ?>
                                <?php endfor; ?>
                            </div>
                        <?php endfor; ?>
                    </div>
                </div>

                <div class="selection-box">
                    <h3>Ваш выбор</h3>

                    <ul id="selected-list">
                        <li>
                            Выберите кресла на схеме.
                            </li>
                    </ul>

                    <p id="selection-total" aria-live="polite"></p>

                    <noscript>
                        <p>
                            JavaScript отключён.
                            Вы можете отметить кресла и нажать
                            «Проверить выбор».
                            Сумму рассчитает сервер.
                        </p>
                    </noscript>
                </div>

                <p class="booking-note">
                    Выбор кресла не резервирует его.
                    Доступность повторно проверяется после отправки формы.
                </p>

                <div class="booking-actions">
                    <button type="submit">
                        Проверить выбор
                    </button>

                    <a href="/index.php?page=schedule">
                        Вернуться к расписанию
                    </a>
                </div>
            </form>
        </section>
    </main>
</body>
</html>