# Электронная библиотека кафедры

Учебный командный проект по дисциплине «Методы оптимизации в разработке программных решений».

## О продукте
Сервис для просмотра и поиска книг кафедры, базового учёта выдачи и возврата и контроля доступности экземпляров. Приложение использует PHP и PostgreSQL.

## Локальный запуск

```bash
docker compose up --build
```

Откройте `http://localhost:8080/health`. Если прилож![alt text](image.png)ение выполняет запрос к PostgreSQL, маршрут отвечает HTTP 200 и `{"status":"ok"}`. Если подключение недоступно, он отвечает HTTP 503 и `{"status":"unavailable"}`.

Для локального запуска Compose задаёт значения по умолчанию. При необходимости их можно переопределить в `.env` через `APP_PORT`, `DB_NAME`, `DB_USER` и `DB_PASSWORD`. Данные PostgreSQL хранятся в томе `postgres-data`.

Каталог доступен по `GET http://localhost:8080/books`. Он возвращает JSON-массив с полями `id`, `title`, `author` и `available_copies`. В новой базе каталог пуст и отвечает `[]`. При запуске контейнер создаёт таблицу `books`, если её ещё нет.

Для поиска передайте `q`, например `GET /books?q=Гоголь`. Поиск проверяет часть названия или имени автора без учёта регистра. Пустой запрос показывает весь каталог. Если совпадений нет, API возвращает `[]`.

Карточка книги доступна по `GET /books/{id}`. Она содержит название, автора, год издания, категорию, общее количество экземпляров и количество доступных. Для существующих записей без года или категории эти поля возвращаются как `null`. Если книги с таким ID нет, API отвечает HTTP 404 и `{"error":"not_found"}`.

### Вход библиотекаря

Задайте `LIBRARIAN_USERNAME` и `LIBRARIAN_PASSWORD_HASH` в локальном `.env`, затем пересоздайте контейнер приложения. Пароль должен занимать не более 72 байт. Хеш можно получить командой `docker compose run --rm --no-deps app php -r 'echo password_hash(rtrim(fgets(STDIN), "\r\n"), PASSWORD_DEFAULT), PHP_EOL;'`, введя пароль и нажав Enter. В `.env` заключите хеш в одинарные кавычки, чтобы Compose сохранил символы `$`.

Отправьте `POST /librarian/login` с JSON-полями `username` и `password`. При успехе API возвращает роль `librarian` и cookie сессии. Передайте эту cookie в `GET /librarian/session`, чтобы проверить доступ. Сессия действует 30 минут. При неверных данных вход отвечает HTTP 401 без выдачи cookie.

## Документы ЛР1
- [Видение продукта](docs/01-planning/vision.md)
- [Карта историй](docs/01-planning/story-map.md)
- [Бэклог и критерии приёмки](docs/01-planning/backlog.md)
- [Оценки Planning Poker и PERT](docs/01-planning/estimates.md)
- [WSJF и задача о рюкзаке](docs/01-planning/prioritization.md)
- [План релиза, CPM и Монте-Карло](docs/01-planning/release-plan.md)
- [Процесс команды, WIP, DoR/DoD](docs/01-planning/process.md)
- [Рабочее соглашение](docs/01-planning/team-agreement.md)
- [Подготовка к защите: контрольные вопросы](docs/01-planning/defense-notes.md)

## Структура
- `docs/01-planning/` — ЛР1;
- `docs/02-pipeline/` — материалы ЛР2;
- `docs/03-quality/` — материалы ЛР3;
- `docs/04-metrics/` — материалы ЛР4;
- `data/` — исходные CSV и параметры модели;
- `scripts/` — воспроизводимые расчёты и помощник для создания GitHub issues;
- `public/` и `src/` — точка входа HTTP и модули приложения;
- `tests/` и `load/` — тесты и нагрузочные сценарии.

## Повторить расчёты
Требуется Python 3.9+; сторонние библиотеки не нужны.

```bash
python scripts/release_planner.py
python scripts/pert_cpm.py
python scripts/monte_carlo.py
```

Скрипты читают `data/` и записывают воспроизводимые результаты в CSV; `pert_cpm.py` обновляет рисунок `docs/01-planning/network.svg`.

## Трекер задач

Задачи ведутся в GitHub Issues, доска проекта — GitHub Projects.

Статусы доски: `Backlog → Ready → In Progress → Review → Done`.

**Ссылка на доску:** [GitHub Projects](https://github.com/users/NikitaShvartz/projects/1/views/1)

Для настройки меток и создания задач из `data/issues.csv` используются команды:

```bash
bash scripts/setup_github_labels.sh
python scripts/create_github_issues.py
```

Скрипт создания Issues пропускает задачи с уже существующими заголовками. Перед запуском необходимо проверить CSV и согласованные оценки команды.

## Перед сдачей
1. Проверить актуальность имён участников, ссылки на репозиторий и доску.
2. Подтвердить дату защиты ЛР3; в модели временно принято 28.12.2026.
3. Провести реальный Planning Poker и обновить `data/estimation_rounds.csv`, `data/stories.csv` и документы.
4. Проверить наличие всех Issues, настройки доски и соблюдение WIP-лимитов.
5. Повторить скрипты и убедиться, что результаты совпадают с документами.
6. Проверить критерии приёмки и ограничения MVP с напарником.
7. После проверки создать тег `lab1`:

```bash
git add .
git commit -m "docs: complete lab 1 planning"
git tag lab1
git push origin main --tags
```

## Статус
Документы содержат подготовленную учебную модель. Синтетические данные пропускной способности и предложенные оценки должны быть заменены реальными данными команды по мере их появления.
