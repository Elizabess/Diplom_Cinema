<!doctype html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Кинозалы</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            margin: 0;
            color: #222;
            background: #f4f4f4;
        }

        .page-header {
            background: #7b5be6;
            color: #fff;
            padding: 20px 32px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
        }

        .page-header h1 {
            margin: 0;
        }

        main {
            max-width: 1200px;
            margin: 0 auto;
            padding: 32px;
        }

        .card {
            background: #fff;
            padding: 24px;
            border-radius: 8px;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }

        .card h2 {
            margin-top: 0;
        }

        .field {
            margin-bottom: 16px;
        }

        label {
            display: block;
            margin-bottom: 6px;
            font-weight: bold;
        }

        input {
            display: block;
            padding: 10px;
            width: 100%;
            border: 1px solid #bbb;
            border-radius: 4px;
            font: inherit;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 12px;
            border-bottom: 1px solid #eee;
            text-align: left;
            vertical-align: middle;
        }

        th {
            background: #f7f5ff;
        }

        a {
            color: #6546ca;
            text-decoration: none;
        }

        a:hover {
            text-decoration: underline;
        }

        .logout {
            color: #fff;
        }

        .status-open {
            color: #2e7d32;
            font-weight: bold;
        }

        .status-closed {
            color: #c62828;
            font-weight: bold;
        }

        .error {
            color: #a32020;
            padding: 12px 16px;
            margin-bottom: 20px;
            border: 1px solid #efb5b5;
            border-radius: 4px;
            background: #fff0f0;
        }

        button {
            padding: 10px 16px;
            background: #7b5be6;
            color: #fff;
            border: 0;
            border-radius: 4px;
            cursor: pointer;
            font: inherit;
        }

        button:hover {
            background: #6546ca;
        }

        max-width: 600px {
            .page-header {
                padding: 20px;
            }

            main {
                padding: 16px;
            }

            .card {
                padding: 16px;
            }
        }
    </style>
</head>

<body>
    <header class="page-header">
        <h1>Кинозалы</h1>

        <a class="logout" href="/?page=logout">
            Выйти
        </a>
    </header>

    <main>
        <?php if (!empty($error)): ?>
            <div class="error" role="alert">
                <?= htmlspecialchars(
                    $error,
                    ENT_QUOTES | ENT_SUBSTITUTE,
                    'UTF-8'
                ) ?>
            </div>
        <?php endif; ?>

        <section class="card">
            <h2>Добавить зал</h2>

            <form method="post" action="/?page=admin_halls">
                <div class="field">
                    <label for="hall-name">
                        Название зала
                    </label>

                    <input
                        id="hall-name"
                        type="text"
                        name="name"
                        maxlength="255"
                        required
                    >
                </div>

                <div class="field">
                    <label
                    for="hall-rows">
                        Количество рядов
                    </label>

                    <input
                        id="hall-rows"
                        type="number"
                        name="rows_count"
                        min="1"
                        max="30"
                        step="1"
                        value="10"
                        required
                    >
                </div>

                <div class="field">
                    <label for="hall-seats">
                        Мест в ряду
                    </label>

                    <input
                        id="hall-seats"
                        type="number"
                        name="seats_per_row"
                        min="1"
                        max="30"
                        step="1"
                        value="12"
                        required
                    >
                </div>

                <button type="submit">
                    Создать зал
                </button>
            </form>
        </section>

        <section class="card">
            <h2>Список залов</h2>

            <?php if (empty($halls)): ?>
                <?php if (!empty($error)): ?>
                    <p>
                        Список залов сейчас недоступен
                        или не содержит данных.
                        Подробности ошибки указаны выше.
                    </p>
                <?php else: ?>
                    <p>Залов пока нет.</p>
                <?php endif; ?>
            <?php else: ?>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th scope="col">ID</th>
                                <th scope="col">Название</th>
                                <th scope="col">Ряды</th>
                                <th scope="col">Мест в ряду</th>
                                <th scope="col">Статус зала</th>
                                <th scope="col">Действия</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($halls as $hall): ?>
                                <?php if ((int) $hall['is_active'] === 1): ?>
                                    <span>Продажи открыты</span>
                                    <a href="/?page=admin_hall_close_sales&id=<?= (int) $hall['id'] ?>">
                                        Закрыть Продажи
                                    </a>
                                <?php else: ?>
                                    <span>Продажи закрыты</span>
                                    <a href="/?page=admin_hall_open_sales&id=<?= (int) $hall['id'] ?>">
                                        Открыть Продажи
                                    </a>
                                <?php endif; ?>    
                                <tr>
                                    <td>
                                        <?= (int) $hall['id'] ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars(
                                            (string) $hall['name'],
                                            ENT_QUOTES | ENT_SUBSTITUTE,
                                            'UTF-8'
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= (int) $hall['rows_count'] ?>
                                    </td>

                                    <td>
                                        <?= (int) $hall['seats_per_row'] ?>
                                    </td>

                                    <td>
                                        <?php if ((int) $hall['is_active'] === 1): ?>
                                            <span class="status-open">
                                                Продажи открыты
                                            </span>
                                        <?php else: ?>
                                            <span class="status-closed">
                                                Продажи закрыты
                                            </span>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <?php if ((int) $hall['is_active'] === 1) : ?>
                                            <a href="/?page=admin_hall_close_sales&amp;id=<?= (int) $hall['id'] ?>">
                                                Закрыть продажи
                                            </a>
                                        <?php else: ?>
                                            <a href="/?page=admin_hall_open_sales&amp;id=<?= (int) $hall['id'] ?>">
                                                Открыть продажи
                                            </a>
                                        <?php endif; ?>

                                        |
                                        <a href="/?page=admin_hall_edit&amp;id=<?= (int) $hall['id'] ?>">
                                            Редактировать
                                        </a>

                                        |
                                        <a href="/?page=admin_hall_seats&amp;id=<?= (int) $hall['id'] ?>">
                                            Настроить места
                                        </a>
                                        /
                                        <button
                                            type="button"
                                            class="button-danger"
                                            data-popup-open="remove-hall-<?= (int) $hall['id'] ?>"
                                        >
                                        </button>
                                    </td>
                                </tr>
                                <div 
                                    class = "popup"
                                    id="remove-hall-<?= (int) $hall['id'] ?>"
                                >
                                    <div class="popup__content">
                                        <h2>Удалить зал?</h2>
                                        <p>
                                            Зал
                                            "<?= htmlspecialchars(
                                                (string) $hall['name'],
                                                ENT_QUOTES | ENT_SUBSTITUTE, 
                                                'UTF-8'
                                            ) ?>"
                                            будет удалён безвозвратно вместе со схемой мест.
                                        </p>

                                        <div class="popup__actions">
                                            <a 
                                                class="button-danger"
                                                href="/?page=admin_hall_delete&amp;id=<?= (int) $hall['id'] ?>"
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

        <p>
            <a href="/?page=admin">
                Назад в панель администратора
            </a>
        </p>
    </main>
</body>
</html>