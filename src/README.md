# Исходный код

- `Database.php` открывает соединение с PostgreSQL по настройкам окружения.
- `HealthCheck.php` проверяет, что PostgreSQL отвечает на запрос.
- `BookRoutes.php` обрабатывает запросы каталога, карточки и доступности. `BookCatalog.php` выполняет запросы к PostgreSQL.
- `create-book.php` обрабатывает добавление книги, а `NewBook.php` проверяет обязательные поля.
- `LibrarianAuth.php` обрабатывает вход и сессию. `LibrarianCredentials.php` проверяет учётные данные.
- `migrate.php` создаёт и обновляет схему PostgreSQL при запуске контейнера.
- `../public/index.php` принимает HTTP-запросы и формирует ответы.
