<!doctype html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Редактирование кинозала</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            color: #222;
            background: #f4f4f4;
        }

        .page-header {
            padding: 24px;
            color: #fff;
            background: #7b5be6;
        }

        .page-header h1 {
            margin: 0;
            font-size: 26px;
        }

        main {
            max-width: 800px;
            margin: 0 auto;
            padding: 24px;
        }

        .card {
            padding: 24px;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
        }

        .field {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }

        input,
        textarea {
            display: block;
            width: 100%;
            padding: 12px;
            border: 1px solid #bbb;
            border-radius: 4px;
            font: inherit;
        }

        textarea {
            min-height: 140px;
            resize: vertical;
        }

        .hint {
            color: #555;
            line-height: 1.5;
        }

        .errors {
            margin-bottom: 20px;
            padding: 16px;
            color: #a32020;
            background: #fff0f0;
            border: 1px solid #efb5b5;
            border-radius: 4px;
        }

        .errors ul {
            margin: 0;
            padding-left: 20px;
        }

        .hall-info {
            margin-bottom: 24px;
            padding: 16px;
            background: #f5f2ff;
            border-radius: 4px;
        }

        .hall-info p {
            margin: 6px 0;
        }

        .actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 16px;
        }

        button {
            padding: 12px 18px;
            color: #fff;
            background: #7b5be6;
            border: 0;
            border-radius: 4px;
            cursor: pointer;
            font: inherit;
        }

        button:hover {
            background: #6546ca;
        }

        a {
            color: #6546ca;
        }
    </style>
</head>

<body>
    <header class="page-header">
        <h1>Редактирование кинозала</h1>
    </header>

    <main>
        <section class="card">
            <h2>Зал № <?= (int) $hall['id'] ?></h2>

            <?php if ($errors !== []): ?>
                <div class="errors" role="alert">
                    <ul>
                        <?php foreach ($errors as $message): ?>
                            <li>
                                <?= htmlspecialchars(
                                    $message,
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div class="hall-info">
                <p>
                    Количество рядов:
                    <?= (int) $hall['rows_count'] ?>
                </p>

                <p>
                    Мест в ряду:
                    <?= (int) $hall['seats_per_row_count'] ?>
                </p>

                <p class="hint">
                    Размеры зала на этом этапе не изменяются.
                    Настройку схемы мест добавим отдельно.
                </p>
            </div>

            <form
                method="post"
                action="/?page=admin_hall_edit&amp;id=<?= (int) $hall['id'] ?>"
            >
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars(
                        $csrfToken,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"
                >

                <div class="field">
                    <label for="hall-name">Название зала</label>

                    <input
                        id="hall-name"
                        type="text"
                        name="name"
                        maxlength="255"
                        required
                        value="<?= htmlspecialchars(
                            $name,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                    >
                </div>

                <div class="field">
                    <label for="hall-description">
                        Описание зала
                    </label>

                    <textarea
                        id="hall-description"
                        name="description"
                        maxlength="5000"
                    ><?= htmlspecialchars(
                        $description,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?></textarea>

                    <p class="hint">
                        Необязательное поле. Максимум 5000 символов.
                    </p>
                </div>

                <div class="actions">
                    <button type="submit">
                        Сохранить изменения
                    </button>

                    <a href="/?page=admin_halls">
                        Отмена
                    </a>
                </div>
            </form>
        </section>
    </main>
</body>
</html>