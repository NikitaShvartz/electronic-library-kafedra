# Нагрузочное тестирование

Сценарий `search.js` посылает 50 запросов в секунду в течение 20 секунд к поиску книг и проверяет ответы. `seed-search.sql` заполняет пустую отдельную базу `library_performance` 100 000 синтетических записей.

## Воспроизведение

Команды для Bash из корня репозитория. Сначала собираем приложение с базового коммита до индексации:

```bash
git worktree add --detach ../library-perf-baseline 87c2a82
export DB_NAME=library_performance APP_PORT=18081
docker compose -p library-perf -f ../library-perf-baseline/docker-compose.yml up --build -d --wait
docker compose -p library-perf exec -T db psql -X -U library -d library_performance < load/seed-search.sql
docker run --rm --network library-perf_default -e BASE_URL=http://app:8080 \
  --mount "type=bind,source=$PWD/load,target=/load,readonly" \
  grafana/k6:0.57.0 run --quiet /load/search.js
```

Затем пересобираем приложение из текущей ветки. Compose использует ту же тестовую базу, а запуск приложения создаёт индексы. Повторяем ту же команду k6.

```bash
docker compose -p library-perf up --build -d --wait
```

Применить `seed-search.sql` нужно один раз на пустой базе. Команды выше используют настройки пользователя PostgreSQL по умолчанию. Если они переопределены локально, передайте соответствующее имя пользователя в `psql`.

План запроса и результаты сравнения приведены в [отчёте по производительности](../docs/03-quality/performance.md).
