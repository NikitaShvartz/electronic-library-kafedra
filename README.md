# Электронная библиотека кафедры

PHP 8.4, PostgreSQL 17 и Docker Compose.

## Запуск

```sh
docker compose up --build -d
```

- Интерфейс — [каталог](http://localhost:8080/library).
- API — [книги](http://localhost:8080/books), поиск `GET /books?q=Гоголь` и карточка `GET /books/{id}`.
- Проверка базы — [health](http://localhost:8080/health).

## Вход библиотекаря

Получите хеш пароля командой ниже. Введите пароль (до 72 байт) и нажмите Enter.

```sh
docker compose run --rm --no-deps app php -r 'echo password_hash(rtrim(fgets(STDIN), "\r\n"), PASSWORD_DEFAULT), PHP_EOL;'
```

Задайте `LIBRARIAN_USERNAME` и `LIBRARIAN_PASSWORD_HASH` в `.env`. Хеш заключите в одинарные кавычки. Повторите `docker compose up -d`.

После входа в интерфейсе можно добавить книгу. Для работы через API используйте `POST /librarian/login` с полями `username`, `password`. Затем отправляйте cookie с `POST /books` (`title`, `author`, `total_copies`) или `GET /books/{id}/availability`.

## Материалы

- [ЛР1 · Планирование](docs/01-planning/README.md)
- [ЛР2 · Git и CI](docs/02-pipeline/README.md)
- [ЛР3 · Тесты, качество, нагрузка и публикация](docs/03-quality/README.md)
- [ЛР4 · Метрики](docs/04-metrics/README.md)
- [Доска задач](https://github.com/users/NikitaShvartz/projects/1/views/1)
