# ewma-process-dispatcher — просмотр процессов

- **Namespace:** `ewma\processDispatcher`
- **Путь:** `modules/ewma-process-dispatcher`
- **Тип:** master
- **Зависимости:** ядро `ewma\Process\*` (процессы), `proc/pids`.

## Назначение

UI для просмотра запущенных фоновых процессов приложения (тех, что стартуют через `./cli -j`, `ProcessDispatcher`, `async`). Читает файлы из `proc/pids/<pid>/`.

## Что показывает

`-/controllers/main.php`:

- `getProcessesData()` — обход `proc/pids/*`, для каждого pid читает:
  - `call.json` — вызов,
  - `config.json`, `input.json`, `output.json`,
  - `signal`, `xpid`,
  - `mtime/call`, `mtime/output`.
- `getSyspidsByPids()` — сопоставление внутреннего pid приложения с системным pid через `exec('ps -x | grep php ./cli -j')` и разбор строк.
- `sortProcesses()` — сортировка по выбранному полю (по умолчанию `pid desc`), хранится в session узла.
- `view()` — таблица процессов (PID, SYSPID, CALL_MTIME, PATH).

`main/xhr.php` — пустой контроллер XHR (задел).

## Взаимодействие с ядром

Связано с ядровым `ewma\Process\ProcessDispatcher`/`AppProcess` (запуск процессов), которые создают каталоги `proc/pids/<pid>/` с `call/config/input/output/signal`. Этот модуль — только **читалка** этих данных.

## Ограничения / замечания

- Парсинг `ps` — хрупкий (завязан на формат вывода и на строку `php ./cli -j`).
- Нет управляющих действий (пауза/стоп) в этом модуле — только просмотр (управление — на уровне ядра процессов/очереди).
- `main/xhr.php` пустой.
