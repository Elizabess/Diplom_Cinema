# Сайт бронирования билетов в кино

Веб-приложение для просмотра расписания киносеансов, выбора мест в зале, оформления бронирования и получения электронного билета.  
Предусмотрена административная часть для управления кинозалами, фильмами, сеансами и билетами.

## Технологии

- PHP 8.1+
- Composer
- MySQL 8 / MariaDB
- HTML, CSS, JavaScript
- PDO для работы с базой данных

## Структура проекта

```text
cinema-booking/
├── public/                 # Точка входа приложения и статические файлы
│   ├── index.php           # Единая точка входа и маршрутизация
│   └── assets/             # CSS, изображения и другие публичные файлы
├── resources/
│   └── views/
│       ├── layouts/
|       |   ├── client/         # HTML-шаблоны публичной части
│       └── admin/          # Шаблоны административной части
├── src/
│   └── App/
│       └── Database/       # Подключение к базе данных
├── config/
│   ├── database.php        # Настройки подключения к MySQL
│   └── database.example.php
├── vendor/                 # Зависимости Composer
└── README.md
```

## Функциональность

### Публичная часть

- Главная страница с фильмами и сеансами.
- Выбор кинозала и мест.
- Подтверждение бронирования.
- Электронный билет с QR-кодом.

Доступные маршруты:

```text
/                      Главная страница
/?page=hall            Выбор мест
/?page=payment         Подтверждение бронирования
/?page=ticket          Электронный билет
```

### Административная часть

- Вход администратора по email и паролю.
- Защищённая панель администратора.
- Выход из системы.
- В дальнейшем: управление залами, фильмами, сеансами, ценами и билетами.

Доступные маршруты:

```text
/?page=login           Вход администратора
/?page=admin           Панель администратора
/?page=logout          Выход из сис
AI Tools Directory - dealsbe.com

## Локальная установка и запуск

### Требования

- PHP 8.x с расширениями PDO и pdo_mysql
- MySQL 8.0
- Composer

### Установка зависимостей

```bash
composer install
```

### Настройка базы данных

Скопируйте пример конфигурации:

```bash
cp config/database.example.php config/database.local.php
```

Укажите в `config/database.local.php` параметры подключения: хост, порт, имя базы, пользователя и пароль.

### Создание базы и пользователя

```bash
sudo mysql
```

```sql
CREATE DATABASE cinema_booking
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

CREATE USER 'cinema_user'@'localhost' IDENTIFIED BY 'надёжный_пароль';

GRANT ALL PRIVILEGES ON cinema_booking.*
TO 'cinema_user'@'localhost';

FLUSH PRIVILEGES;
```

### Установка схемы

```bash
mysql -u cinema_user -p cinema_booking < database/schema.sql
```

При необходимости примените миграцию полей билетов:

```bash
mysql -u cinema_user -p cinema_booking < database/migrations/booking_ticket_fields.sql
```

### Создание администратора

Сгенерируйте хеш пароля:

```bash
php -r 'echo password_hash("ваш_пароль", PASSWORD_DEFAULT), PHP_EOL;'
```

Затем вставьте администратора в таблицу `users`, используя полученный хеш.

### Запуск

```bash
php -S 127.0.0.1:8080 -t public
```

Откройте <http://127.0.0.1:8080>.

Административная панель:

<http://127.0.0.1:8080/?page=admin_login>
