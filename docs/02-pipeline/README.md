# ЛР2 — Инженерный конвейер

- [Стратегия ветвления и правила ревью](branching.md)
- [Замеры и оптимизация CI](ci-optimization.md)

Конвейер описан в [`.github/workflows/ci.yml`](../../.github/workflows/ci.yml). Он запускается для PR в `main`, при обновлении `main` и вручную. Итоговая проверка называется `Library checks`.
