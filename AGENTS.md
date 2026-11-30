# AGENTS.md — что здесь сделано и как с этим работать

Тестовое задание на позицию PHP-разработчика: страница получения уникального кода
скидки для «1С-Битрикс: Управление сайтом — Бизнес» (решение «Интернет-магазин»).
В репозитории лежит **только написанное нами** (`local/` + обвязка), без файлов CMS,
как и требует задание. Пользовательский ввод в задании — файл `ТЗ_на_программиста_*.docx`.

Пользователю важнее результат, чем объяснения: меньше анонсов, больше сделанного.
Коммиты составляет пользователь — останавливаться на `git add` по явным путям.

## Рабочие команды (проверены)

```bash
docker-compose build                                  # PHP 8.2 + pdo_pgsql + composer
docker-compose run --rm web composer install          # один раз, нужно для тестов
docker-compose run --rm migrate                       # создаёт БД и структуру
docker-compose run --rm seed                          # тестовые пользователи и коды
docker-compose up -d web                              # демо: http://localhost:8010
docker-compose run --rm test                          # PHPUnit
```

PostgreSQL — на хосте (`127.0.0.1:5432`, `postgres`/`postgres`); из контейнера он через
`host.docker.internal`. Каталог репозитория примонтирован в контейнер, пересборка образа
после правок PHP не нужна.

В **не-TTY** окружении (агент, CI) `docker-compose run` «зависает» после завершения
команды: compose ждёт закрытия stdin. Лечится `-T … </dev/null`:

```bash
docker-compose run --rm -T test </dev/null
```

## Прогон на реальном Битриксе

Зелёные тесты на стенде `dev/` не означают, что работает на CMS: все найденные баги
(designer-уровня API ядра) стенд не ловил. Правки, которые трогают ORM/DDL/Engine,
прогонять здесь. Площадка — настоящая Business v25 (encode) в `~/bitrix-test`,
`http://127.0.0.1:8088`; она вне репозитория, как и подробности её сборки
(`test-bitrix-environment.md`, тоже не в гите).

```bash
# деплой local/ — каталог репозитория к площадке НЕ примонтирован, без этого правки не видны
docker run --rm -v ~/bitrix-test/docroot:/mnt -v /home/iazarov/test1/local:/src:ro \
    bitrix-test_app sh -c 'rm -rf /mnt/local && cp -r /src /mnt/local && chown -R 33:33 /mnt/local'

# пересоздать модуль (uninstall+install, пересоздаёт таблицу и печатает SHOW COLUMNS)
docker-compose -f ~/bitrix-test/docker-compose.yml exec -T app php \
    < ~/bitrix-test/tools/reinstall_acme.php

# структура таблицы
docker exec bitrix-test_db_1 mariadb -ubitrix -pbitrix bitrix -e 'SHOW CREATE TABLE acme_discount_code\G'
```

Главный инструмент — CLI-проба к ядру: скрипт с
`$_SERVER["DOCUMENT_ROOT"]="/var/www/html"; define("NOT_CHECK_PERMISSIONS",true);
require ".../prolog_before.php";` на stdin в `exec -T app php`. Он даёт настоящий
exception вместо гадания по тексту UI; тем же способом зондируются поля и API ядра
(так выяснили культурный формат дат и отсутствие `getAttributes()`).

E2E: страница `/discount/`, вход формой (`admin`/`admin123`, `user1..user3`/`123456`),
далее curl с `sessid` со страницы (`data-sessid`) на
`/bitrix/services/acme/discount/discount.php?action=getCode|checkCode` и те же кнопки
без JS. Можно кликом вживую через CDP Chromium (:9222): найти кнопку по тексту,
`.click()`, прочитать `innerText` обёртки `.acme-discount`.

Грабли площадки: вкладка, открытая до деплоя, показывает «Не получилось» из-за
устаревшего `sessid` (перезагрузить страницу); файлы в `docroot` — только `33:33`;
`sessid` нужен и AJAX, и no-JS; временные `tmp_probe*.php` в docroot удалять за собой.

## Карта кода

| Где | Что |
|---|---|
| `local/modules/acme.discount/lib/Service/DiscountProvider.php` | **все бизнес-правила**: выдача, окно повторного использования, проверка кода. Менять правила только здесь |
| `lib/Entity/DiscountCodeTable.php` | ORM-таблица + `getIndexes()` — единственное описание структуры |
| `lib/Entity/SchemaGenerator.php` | DDL из `getMap()` для PostgreSQL и MySQL; его же зовут и инсталлятор модуля, и `bin/migrate.php` |
| `lib/Controller/DiscountController.php` | JSON-эндпоинт на D7 Engine (`getCodeAction`, `checkCodeAction`) |
| `local/components/acme/discount.code/` | компонент страницы + шаблон + lang-файл; здесь же no-JS фолбэк тех же кнопок |
| `discount/index.php`, `index.php`, `demo/*` | страница, лендинг и демо-авторизация standalone-режима |
| `bin/migrate.php`, `bin/seed.php`, `db/schema.postgresql.sql` | скрипты структуры и тестовых данных (требование задания) |
| `dev/` | обвязка без CMS: заглушки классов D7, диспетчер `/bitrix/services/`, конфиг БД (`db_init.php`) |
| `tests/` | PHPUnit: правила провайдера, обе диалекты DDL, контроллер |

Бизнес-правила (окна 1 ч и 3 ч, процент 1–50, нормализация кода) не дублируются:
AJAX идёт через контроллер, no-JS — через компонент, оба зовут `DiscountProvider`.

## Стенд `dev/` — что он эмулирует

`local/bootstrap.php` подключает пролог Битрикса, если рядом есть каталог `bitrix/`,
иначе стенд из `dev/`. Эмулируются ровно те классы, которых касается наш код:
`Main\ORM\Data\DataManager` (+`Result`), `Main\ORM\Query\Result`, поля ORM,
`Main\Config\Option`, `Main\Application`, `Main\DB\Connection` (PDO), `Main\Loader`,
`Main\Engine\Controller`, `Main\Type\DateTime`, `Loc`, `CMain`, `CBitrixComponent`,
`CUser`. Стаб DataManager делает то же, что ядро с datetime-колонкой: на записи
превращает объект в текст, на чтении возвращает объект — иначе тесты не видели бы
боевую форму значения.

Не эмулируется (и не должно): кеширование, композит, визuale редактор, права,
полный ORM-синтаксис фильтров. Правило: **модуль и компонент имеют право требовать от
`dev/` не больше, чем даёт ядро** — если в стенд приходится добавлять метод, проверь,
что он есть в реальном `main`.

## Грабли, на которые уже наступили

1. **PostgreSQL сворачивает неквотированные идентификаторы в нижний регистр.** DDL
    создаёт колонки с кавычками (`"USER_ID"`), поэтому и в любом ручном SQL их надо
    кавычить. Иначе — «column ID does not exist» или пустые ключи в выборке.
2. **`pg_get_serial_sequence()` экранирует аргумент сам**: передавать `'ID'`, а не `'"ID"'`.
3. **`default_option.php` без guard `B_PROLOG_INCLUDED`.** С guard CLI-скрипты и PHPUnit
    молча умирали на `die()` с кодом 0 — PHPUnit печатал шапку и всё.
4. **`getMap()` пишется списком, как в ядре** (`new IntegerField('ID', [...]`) — имя колонки
    надо брать из поля, а не из ключа массива, иначе DDL получается `0 bigserial`.
5. **Дату в ORM нельзя отдать строкой.** Ядро кастует значения datetime через
    `Bitrix\Main\Type\DateTime`, а тот парсит по **культурному** формату сайта
    (`d.m.Y H:i:s`): ISO-строка на записи валит валидацию поля, а в фильтре молча
    матчит все строки. Пишем и фильтруем объектом `Bitrix\Main\Type\DateTime`,
    читаем по `getTimestamp()` — окна перестают зависеть и от таймзоны БД, и от
    языка сайта. Стаб `dev/` теперь ведёт себя так же (отдаёт объект, в строку
    превращается культурно).
6. `docker-compose` здесь версии 1.29 (`docker-compose`, не `docker compose v2`).

## Найденo прогонкой на реальном Битрикс (v25, Бизнес, encode-сборка)

* **`Bitrix\Main\ORM\Data\DataTable` в этой сборке отсутствует** — ядро унаследовало
  таблицы от `DataManager` (проверено: `class_parents(Sale\OrderTable)`). Поэтому
  `DiscountCodeTable` наследует `DataManager`: на старых ядрах DataTable тоже был его
  потомком, совместимо в обе стороны.
* **Пространство имён полей — `ORM\Fields` (множественное число)**. Стаб стенда
  повторял наше предположение `Field`, и тесты сверялись со стабом, а не с ядром.
* **`nullable` в настоящем ORM не лежит в `getAttributes()`** — только через
  `isNullable()`. SchemaGenerator читает сначала метод, атрибут оставил fallback;
  регресс закреплён тестом `testNullableComesFromIsNullableWhenAttributesAreSilent`.
* **У полей ядра нет `getAttributes()` вообще** — есть `getSize()`, `isNullable()`,
  `getParameter()/hasParameter()`. Из-за этого `CODE` в реальной БД родился
  `varchar(255)`: генератор брал размер из атрибутов. Теперь приоритет у `getSize()`.
* **`'default_value' => 'CURRENT_TIMESTAMP'` в мапе убивает выдачу.** ORM применяет
  дефолты полей в `Entity::createObject(true)` ДО подстановки значений `add()`, и
  `DatetimeField->cast()` падает на этой строке (`Incorrect date/time`) — таблица
  остаётся пустой, а наружу идёт «Unable to generate a unique discount code».
  Дефолт колонки теперь генерируется соглашением в `SchemaGenerator` (обе диалекты).
* **`Bitrix\Main\Type\DateTime` не является `\DateTimeInterface`** (наследник
  `Main\Type\Date`, из интерфейсов только `Stringable`), а `(string)` от него —
  культурный формат. Поэтому чтение нормализуется по `getTimestamp()`.
* Инсталлятор трогает наши классы до `RegisterModule` (автозагрузка lib/ в этом же
  запросе ещё не работает) — отсюда явные `require_once` в install/uninstall.
* Мораль: имена и API стаба обязаны соответствовать ядру, а не представлениям о нём.

## Проверено (не на слово)

* `vendor/bin/phpunit` — 23 теста, 172 проверки; тестовая БД создаётся автоматически.
* HTTP-сценарии через curl: повтор в пределах часа → тот же код; код возрастом 2 ч →
  новая выдача, но на проверку ещё принимается; свой код старше 3 ч → «Скидка недоступна»;
  чужой код → «Скидка недоступна»; неавторизованный → редирект на логин с возвратом;
  `sessid` проверяется и в AJAX, и в no-JS-ветке.
* После починки datetime-границы прогон повторён на реальном Битрикс: curl (выдача,
  повтор → тот же код, свой/чужой/просроченный код, no-JS POST) и кликами в браузере
  через CDP («Ваша скидка — 47 %», «Скидка недоступна» для чужого кода).
* Линт всех PHP-файлов (`php -l`) чистый; `db/schema.postgresql.sql` — вывод
  `bin/migrate.php --print`, то есть сгенерирован из ORM-мапа.

## Статус по пунктам задания

Функционал, скрипты структуры/данных и `README.md` — готовы. Пункт «поставить решение
из дистрибутива» отработан на настоящей CMS: решение «Интернет-магазин» установлено
мастером, модуль `acme.discount` поставлен нашим инсталлятором (площадка — см.
«Прогон на реальном Битриксе»). URL сервиса в реальной установке настраивается параметром
компонента `ENDPOINT`, код при этом не меняется.

## Соглашения

Комментарии в новом коде и имена тестов — на английском, существующие русские не трогаем.
Тексты для пользователя — в lang-файлах компонента (`lang/ru/templates/.default/template.php`),
реплика «Скидка недоступна» обязательна по заданию дословно.
