# Электронная библиотека кафедры

PHP 8.4, PostgreSQL 17 и Docker Compose.

## Запуск

```sh
docker compose up --build -d
```

## Ссылки

- [Сайт библиотеки](http://localhost:18080/library).
- [Каталог в JSON](http://localhost:18080/books). Поиск — `GET /books?q=Гоголь`, карточка — `GET /books/{id}`.
- [Проверка подключения к базе](http://localhost:18080/health).

## Тестовый вход библиотекаря

- Логин — `test-librarian`
- Пароль — `LibraryDemo2026!`

## Материалы

- [ЛР1 · Планирование](docs/01-planning/README.md)
- [ЛР2 · Git и CI](docs/02-pipeline/README.md)
- [ЛР3 · Тесты, качество, нагрузка и публикация](docs/03-quality/README.md)
- [ЛР4 · Метрики](docs/04-metrics/README.md)
- [Доска задач](https://github.com/users/NikitaShvartz/projects/1/views/1)
