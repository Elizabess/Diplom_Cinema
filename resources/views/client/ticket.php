<!doctype html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="robots" content="noindex, nofollow, noarchive">
    <meta name="referrer" content="no-referrer">

    <title>
        <?= $ticket !== null
            ? 'Билет № ' . (int) $ticket['id']
            : 'Открыть билет' ?>
    </title>

    <link
        rel="stylesheet"
        href="/assets/client-css/ticket.css"
    >

    <script
        src="/assets/client-js/ticket.js"
        defer
    ></script>
</head>

<body>
    <header class="ticket-header no-print">
        <h1>Идём в кино</h1>

        <a href="/index.php?page=schedule">
            Расписание
        </a>
    </header>

    <main class="ticket-main">
        <?php if ($error !== ''): ?>
            <div
                class="ticket-notice ticket-notice-error no-print"
                role="alert"
            >
                <?= clientTicketEscape($error) ?>
            </div>
        <?php endif; ?>

        <?php if ($ticket === null): ?>
            <section class="ticket-card no-print">
                <h2>Открыть билет</h2>

                <p>
                    Введите код отдельного билета,
                    полученный после бронирования.
                </p>

                <form
                    method="get"
                    action="/index.php"
                    class="ticket-search"
                >
                    <input
                        type="hidden"
                        name="page"
                        value="ticket"
                    >

                    <label for="ticket-code-input">
                        Код билета
                    </label>

                    <input
                        id="ticket-code-input"
                        type="text"
                        name="code"
                        minlength="64"
                        maxlength="64"
                        pattern="[a-f0-9]{64}"
                        required
                        autocomplete="off"
                        autocapitalize="none"
                        spellcheck="false"
                        aria-describedby="ticket-code-hint"
                    >

                    <p
                        id="ticket-code-hint"
                        class="ticket-hint"
                    >
                        Код состоит из 64 символов:
                        цифр и букв a–f.
                        Это не номер билета
                        и не идентификатор всей операции.
                    </p>

                    <button type="submit">
                        Открыть билет
                    </button>
                </form>

                <p class="ticket-hint">
                    Не публикуйте код:
                    он предоставляет доступ к билету.
                </p>

                <p>
                    <a href="/index.php?page=schedule">
                        Вернуться к расписанию
                    </a>
                </p>
            </section>

        <?php else: ?>
            <article class="ticket-card ticket-document">
                <div class="ticket-document-header">
                    <p class="ticket-brand">ИДЁМ В КИНО</p>

                    <h2>
                        Билет № <?= (int) $ticket['id'] ?>
                    </h2>

                    <p class="ticket-status">
                        Статус:
                        <?= clientTicketEscape($ticketStatusText) ?>
                    </p>
                </div>

                <h3 class="ticket-movie">
                    <?= clientTicketEscape(
                        (string) $ticket['movie_title']
                    ) ?>
                </h3>

                <dl class="ticket-details">
                    <div>
                        <dt>Зал</dt>
                        <dd>
                            <?= clientTicketEscape(
                                (string) $ticket['hall_name']
                            ) ?>
                            </dd>
                    </div>

                    <div>
                        <dt>Начало, Москва</dt>
                        <dd>
                            <?= clientTicketEscape(
                                clientTicketDate(
                                    (string) $ticket['start_at']
                                )
                            ) ?>
                        </dd>
                    </div>

                    <div>
                        <dt>Окончание, Москва</dt>
                        <dd>
                            <?= clientTicketEscape(
                                clientTicketDate(
                                    (string) $ticket['end_at']
                                )
                            ) ?>
                        </dd>
                    </div>

                    <div>
                        <dt>Ряд</dt>
                        <dd>
                            <?= (int) $ticket['row_num'] ?>
                        </dd>
                    </div>

                    <div>
                        <dt>Место</dt>
                        <dd>
                            <?= (int) $ticket['seat_number'] ?>
                        </dd>
                    </div>

                    <div>
                        <dt>Тип кресла</dt>
                        <dd>
                            <?= clientTicketEscape($ticketSeatType) ?>
                        </dd>
                    </div>

                    <div>
                        <dt>Сохранённая стоимость</dt>
                        <dd>
                            <?= clientTicketEscape($ticketPrice) ?>
                        </dd>
                    </div>

                    <div>
                        <dt>Создан</dt>
                        <dd>
                            <?= clientTicketEscape(
                                clientTicketDate(
                                    (string) $ticket['created_at']
                                )
                            ) ?>
                        </dd>
                    </div>
                </dl>

                <?php if ((string) $ticket['status'] === 'reserved'): ?>
                    <p class="ticket-notice">
                        Место забронировано.
                        Этот документ не подтверждает
                        банковскую оплату.
                    </p>
                <?php else: ?>
                    <p class="ticket-notice">
                        Отображён текущий статус из базы.
                        Правила допуска по этому статусу
                        необходимо уточнять отдельно.
                    </p>
                <?php endif; ?>

                <?php if ((int) $ticket['screening_is_active'] !== 1): ?>
                    <p class="ticket-notice ticket-notice-error">
                        Сеанс сейчас неактивен.
                        Уточните его проведение у администратора.
                    </p>
                <?php endif; ?>

                <section class="ticket-qr-section">
                    <h3>QR-код билета</h3>

                    <?php if ($ticketQrDataUri !== ''): ?>
                        <img
                            class="ticket-qr-image"
                            src="<?= clientTicketEscape($ticketQrDataUri) ?>"
                            alt="QR-код со ссылкой на этот билет"
                            width="240"
                            height="240"
                        >

                        <p class="ticket-hint">
                            QR-код содержит ссылку
                            на страницу этого билета.
                        </p>

                    <?php else: ?>
                        <p
                            class="ticket-notice ticket-notice-error"
                            role="status"
                        >
                            <?= clientTicketEscape($ticketQrError) ?>
                        </p>
                    <?php endif; ?>
                </section>

                <section
                class="ticket-code-section">
                    <h3>Код билета</h3>

                    <code class="ticket-code"><?= clientTicketEscape(
                        (string) $ticket['booking_code']
                    ) ?></code>

                    <p class="ticket-hint">
                        Не передавайте посторонним
                        код, QR-код и секретную ссылку.
                    </p>
                </section>
            </article>

            <section class="ticket-card no-print">
                <h2>Сохранить билет</h2>

                <p>
                    Сохраните ссылку на эту страницу
                    или распечатайте билет вместе с QR-кодом.
                </p>

                <div class="ticket-actions">
                    <button
                        id="ticket-print"
                        type="button"
                    >
                        Распечатать / сохранить PDF
                    </button>

                    <a href="/index.php?page=schedule">
                        К расписанию
                    </a>
                </div>

                <noscript>
                    <p class="ticket-hint">
                        JavaScript отключён.
                        Для печати используйте Ctrl + P
                        или меню браузера.
                    </p>
                </noscript>

                <p>
                    <a href="<?= clientTicketEscape($ticketUrl) ?>">
                        Постоянная ссылка на этот билет
                    </a>
                </p>

                <p class="ticket-hint">
                    QR-код открывает билет.
                    Он не подтверждает оплату
                    и не отмечает посещение.
                </p>

                <p class="ticket-hint">
                    Для сохранения в PDF выберите
                    соответствующий вариант
                    в окне печати браузера.
                </p>
            </section>
        <?php endif; ?>
    </main>
</body>
</html>