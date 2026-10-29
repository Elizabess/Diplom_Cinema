<!doctype html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Настройка мест</title>

    <link
        rel="stylesheet"
        href="/assets/admin-css/hall-seats.css"
    >

    <script
        src="/assets/admin-js/hall-seats.js"
        defer
    ></script>
</head>

<body>
    <header class="page-header">
        <h1>Настройка мест</h1>
    </header>

    <main class="card">
        <h2>
            <?= schemeEscape((string) $hall['name']) ?>
        </h2>

        <p>
            Рядов: <?= $rowsCount ?>.
            Позиций в ряду: <?= $seatsPerRow ?>.
        </p>

        <p>
            Размеры зала на этой странице не изменяются.
            Проход сохраняет номер своей позиции.
        </p>

        <?php if ($saved): ?>
            <p class="notice notice-success" role="status">
                Схема сохранена.
            </p>
        <?php endif; ?>

        <?php if ($locked): ?>
            <p class="notice notice-error">
                У зала есть сеансы или билеты.
                Доступен только просмотр.
                Не удаляйте данные ради разблокировки.
            </p>
        <?php endif; ?>

        <p>
            Нажимайте на позицию:
            обычное → VIP → проход → обычное.
        </p>

        <div class="legend">
            <span>О — обычное кресло</span>
            <span>V — VIP-кресло</span>
            <span>· — проход</span>
        </div>

        <form
            id="scheme-form"
            method="post"
            action="/?page=admin_hall_seats&amp;id=<?= (int) $hallId ?>"
        >
            <input
                type="hidden"
                name="csrf_token"
                value="<?= schemeEscape($csrfToken) ?>"
            >

            <input
                type="hidden"
                name="version"
                value="<?= schemeEscape($version) ?>"
            >

            <input
                type="hidden"
                name="layout"
                id="scheme-layout"
                value=""
            >

            <div class="scheme-scroll">
                <div class="scheme">
                    <div class="screen">ЭКРАН</div>

                    <div id="scheme-grid"></div>
                </div>
            </div>

            <p id="scheme-summary" aria-live="polite"></p>

            <noscript>
                <p class="notice notice-error">
                    Для редактора необходимо включить JavaScript.
                </p>
            </noscript>

            <div class="actions">
                <button
                    id="scheme-save"
                    type="submit"
                    disabled
                >
                    Сохранить схему
                </button>

                <a href="/?page=admin_halls">
                    Отмена / к списку залов
                </a>
            </div>
        </form>
    </main>

    <script type="application/json" id="scheme-data">
        <?= $schemeJson ?>
    </script>
</body>
</html>