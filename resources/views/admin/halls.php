<!doctype html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Кинозалы</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            background: #f4f4f4;
        }

        header {
            background: #7b5be6;
            color: #fff;
            padding: 20px 32px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        main {
            padding: 32px;
        }

        .card {
            background: #fff;
            padding: 24px;
            border-radius: 8px;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 12px;
            border-bottom: 1px solid #eee;
            text-align: left;
        }

        a {
            color: #7b5be6;
            text-decoration: none;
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

        input {
            padding: 10px;
            margin-bottom: 12px;
            width: 100%;
            box-sizing: border-box;
        }

        button {
            padding: 10px 16px;
            background: #7b5be6;
            color: #fff;
            border: 0;
            border-radius: 4px;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <header>
        <h1>Кинозалы</h1>
        <a class="logout" href="/?page=logout">Выйти</a>
    </header>

    <main>
        <div class="card">
            <h2>Добавить зал</h2>

            <?php if (!empty($error)): ?>
                <p style="color:#c62828;"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <form method="post" action="/?page=admin_halls">
                <label>
                    Название зала

                    <input type="text" name="name" required>
                </label>

                <label>
                    Количество рядов

                    <input type="number" name="rows_count" min="1" max="30" value="10" required>
                </label>

                <label>
                    Мест в ряду

                    <input type="number" name="seats_per_row" min="1" max="30" value="12" required>
                </label>

                <button type="submit">Создать зал</button>
            </form>
        </div>

        <div class="card">
            <h2>Список залов</h2>

            <?php if (empty($halls)): ?>
                <p>Залов пока нет.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Название</th>
                            <th>Ряды</th>
                            <th>Мест в ряду</th>
                            <th>Статус зала</th>
                            <th>Действия</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($halls as $hall): ?>
                            <tr>
                                <td><?= (int) $hall['id'] ?></td>
                                <td><?= htmlspecialchars($hall['name'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= (int) $hall['rows_count'] ?></td>
                                <td><?= (int) $hall['seats_per_row'] ?></td>
                                <td>
                                    <?php if (!empty($hall['is_sales_open'])): ?>
                                        <span class="status-open">Открыта</span>
                                    <?php else: ?>
                                        <span


class="status-closed">Приостановлена</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="/?page=admin_hall_edit&id=<?= (int) $hall['id'] ?>">Редактировать</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <p><a href="/?page=admin">Назад в панель администратора</a></p>
    </main>
</body>
</html>



