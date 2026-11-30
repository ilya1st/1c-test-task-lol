# Тестовое задание ОФИСМАГ для программиста и старшего програмиста(как демка возможностей агента)

# Скидка по уникальному коду (1С-Битрикс, D7)

Страница получения уникального кода скидки для авторизованного пользователя.
Модуль и компонент написаны на D7 и рассчитаны на установку в «1С-Битрикс:
Управление сайтом — Бизнес» (решение «Интернет-магазин»). В репозитории есть
также standalone-обвязка, которая позволяет запустить и протестировать всё через
Docker + PostgreSQL без самой CMS.

## Содержание ТЗ и где оно реализовано

| Требование | Реализация |
|---|---|
| Кнопка «Получить скидку» для авторизованного | `local/components/acme/discount.code/` (неавторизованный уходит на форму авторизации и возвращается обратно) |
| Случайная скидка 1–50 % + уникальный код | `DiscountProvider::issueForUser()`, `lib/Service/DiscountProvider.php` |
| Повторный клик в течение часа → та же скидка | окно `reuse_ttl` (3600 с), поиск активной записи в `findRecentByUser()` |
| Поле ввода и кнопка «Проверить скидку» | вторая форма компонента, `DiscountProvider::check()` |
| Скидке > 3 часов или код чужому → «Скидка недоступна» | окно `validity_ttl` (10800 с) + сверка владельца кода |
| Хранение кода и скидки для каждого пользователя | таблица `acme_discount_code`, по одной строке на выданный код |
| Скрипты структуры и тестовых данных | `bin/migrate.php`, `bin/seed.php`, `db/schema.postgresql.sql`, а также инсталлятор модуля |

## Быстрый старт

Нужны Docker (с `docker-compose`) и PostgreSQL на хосте (`127.0.0.1:5432`,
пользователь `postgres`/`postgres`). Содержимое репозитория монтируется в контейнер,
поэтому после правок кода пересобирать образ не нужно.

```bash
docker-compose build                                  # PHP 8.2 + pdo_pgsql + composer
docker-compose run --rm web composer install          # один раз, нужен для тестов
docker-compose run --rm migrate                       # создаёт БД и структуру
docker-compose run --rm seed                          # тестовые пользователи и коды
docker-compose up -d web                              # http://localhost:8010
```

Подключение к PostgreSQL берётся из переменных окружения (`DB_HOST`, `DB_PORT`,
`DB_NAME`, `DB_USER`, `DB_PASSWORD`) с значениями по умолчанию в
`docker-compose.yml`. Из контейнера хостовый сервер доступен через
`host.docker.internal`; если он не резолвится, укажите адрес явно:

```bash
DB_HOST=192.168.1.10 docker-compose run --rm migrate
```

Страница — `http://localhost:8010/discount/`. Так как CMS рядом нет, роль
авторизации играет `/demo/`: оттуда можно войти под alice, bob или carol и вернуться
на страницу. В реальной установке это обычный `$USER` из сессии Битрикса.

## Структура

```
local/modules/acme.discount/        модуль — его можно целиком положить в local/modules
    lib/Entity/DiscountCodeTable.php    ORM-таблица (единственное описание структуры)
    lib/Entity/SchemaGenerator.php      DDL из getMap() для PostgreSQL и MySQL
    lib/Service/DiscountProvider.php    бизнес-правила выдачи и проверки
    lib/Model/DiscountCode.php          иммутабельная запись о выданной скидке
    lib/Controller/DiscountController.php  JSON-эндпоинт (D7 Engine)
    lib/CurrentUser.php                 текущий пользователь (обёртка над $USER)
    install/index.php                   установка модуля: создание таблицы
    install/uninstall.php               удаление таблицы и опций
    default_option.php                  значения окон по умолчанию
local/components/acme/discount.code/   компонент страницы + шаблон + lang-файл
discount/index.php                     страница, вызывает компонент
bin/migrate.php  bin/seed.php          скрипты структуры и тестовых данных (standalone)
dev/db_init.php                      чтение конфигурации БД из окружения + создание базы
db/schema.postgresql.sql               сгенерированный DDL для PostgreSQL
dev/                                   обвязка без CMS: автозагрузка + заглушки классов D7
docker/  docker-compose.yml            PHP 8.2, pdo_pgsql, монтирование текущей папки
tests/                                 PHPUnit (23 теста)
```

`local/bootstrap.php` — точка входа страницы: если рядом есть каталог `bitrix/`,
подключается стандартный пролог (`prolog_before.php`), иначе — обвязка из `dev/`.
Никакого кода «для демо» в модуле и компоненте поэтому нет.

## Как это работает

1. Страница `discount/index.php` вызывает компонент `acme:discount.code`.
2. Компонент проверяет авторизацию, отдаёт шаблон и (если пришла POST-форма) сам
   обрабатывает кнопку — так страница работает и без JavaScript.
3. С JavaScript формы уходят на JSON-эндпоинт `DiscountController`
   (`/bitrix/services/acme/discount/discount.php`) — стандартный D7 Engine,
   CSRF проверяется по `sessid`.
4. Обе дорожки зовут один и тот же `DiscountProvider`, поэтому правила выдачи и
   проверки невозможно разойтись между AJAX и no-JS путём.

### Правила

* **Выдача.** `issueForUser($userId)` сначала ищет запись этого пользователя
  моложе `reuse_ttl` (по умолчанию 1 час) и находит — возвращает её же. Иначе
  создаёт новую: процент `random_int(1, 50)`, код из 8 символов алфавита
  `ABCDEFGHJKLMNPQRSTUVWXYZ23456789` (без I, O, 0, 1 — код диктуют и вводят с рук).
* **Уникальность.** по коду висит уникальный индекс; при коллизии вставка
  повторяется (до 10 попыток) — `DataTable::add()` на PostgreSQL возвращает
  error-результат вместо исключения.
* **Проверка.** код нормализуется (`aa11-bb22`, `AA11 BB22`, `aA11Bb22` — один и тот
  же код), затем сравнивается владелец и возраст: чужой код или старше
  `validity_ttl` (по умолчанию 3 часа) → «Скидка недоступна».
* **Окна настраиваются без выкладки** через опции модуля `reuse_ttl` и
  `validity_ttl` (`local/modules/acme.discount/default_option.php` — значения по
  умолчанию, переопределение через `/admin` или `Option::set()`).
* **Время — инстант, а не wall clock.** В ORM дата пишется и фильтруется объектом
  `Bitrix\Main\Type\DateTime`, а читается по `getTimestamp()`: строку ядро парсит
  культурным форматом сайта (`d.m.Y H:i:s`), поэтому ISO-строка на записи валит
  валидацию поля, а в фильтре матчит всё подряд. Так окна не зависят ни от
  часовой зоны сервера БД, ни от языка установки.

## Хранение данных

```sql
CREATE TABLE acme_discount_code (
    "ID" bigserial PRIMARY KEY,
    "USER_ID" integer NOT NULL,              -- b_user.ID в Битрикс-установке
    "CODE" varchar(32) NOT NULL,             -- нормализованный код, уникальный
    "DISCOUNT_PERCENT" integer NOT NULL,     -- 1..50
    "CREATED_AT" timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE UNIQUE INDEX ux_acme_discount_code ON acme_discount_code ("CODE");
CREATE INDEX ix_acme_discount_user_created ON acme_discount_code ("USER_ID", "CREATED_AT");
```

Описание таблицы живёт только в `DiscountCodeTable::getMap()` и
`getIndexes()`; `SchemaGenerator` строит из него DDL для PostgreSQL (с кавычками,
иначе имена свернутся в нижний регистр) и MySQL. Тот же генератор используют
`bin/migrate.php` и инсталлятор модуля, так что структура не может разойтись.

Скрипты: `php bin/migrate.php [--print]` (создаёт БД, если её нет, и таблицу),
`php bin/seed.php` (пользователи alice/bob/carol и три кода с разным возрастом —
см. «Что можно проверить»). `db/schema.postgresql.sql` — вывод `migrate --print`,
если удобнее прогнать SQL руками.

## Тесты

```bash
docker-compose run --rm test        # сам создаёт БД acme_discount_test и структуру
```

23 теста, 172 проверки: границы процента, формат и уникальность кодов, повторная
выдача внутри часа и новая после часа, принятие своего свежего кода (включая
грязный ввод), отказ чужому, просроченному и неизвестному коду, сохранение момента
выдачи при round-trip через ORM, настраиваемость окон через опции, обе диалекты DDL
(в том числе размер строки и DEFAULT у datetime — из методов поля, а не из
атрибутов), работа контроллера и требование авторизации.

## Установка в реальную инсталляцию Битрикса

1. Скопировать каталог `local/` (модуль + компонент) в корень сайта; `dev/`,
   `bin/`, `tests/`, `docker/` на сервер не нужны.
2. Установить модуль «Скидки по уникальному коду» (`acme.discount`) через
   Marketplace → Установка модулей либо как обычное расширение — инсталлятор создаст
   таблицу из ORM-описания (PostgreSQL и MySQL поддерживаются).
3. Создать страницу (например `/discount/index.php`) с вызовом компонента:

   ```php
   $APPLICATION->IncludeComponent('acme:discount.code', '.default', [
       'ENDPOINT' => '/bitrix/services/acme/discount/discount.php',
       'CODE_FIELD_NAME' => 'acme_discount_code',
   ]);
   ```

4. Проверить, что в проекте работает авторизация (`/auth/?BACK_URL=…`): компонент
   отправляет на неё неавторизованного и возвращает обратно.

URL сервиса задаётся параметром `ENDPOINT`: в D7 путь контроллера зависит от версии
ядра, а здесь он вынесен в конфигурацию. Если запрос уходит с 404 — достаточно
поправить параметр, код компонента не меняется.

## Прогон на настоящем Битриксе (локальная площадка)

Задание требует поставить решение из дистрибутива, поэтому рядом с демо-стендом
поднята настоящая CMS: «Управление сайтом — Бизнес» (encode-сборка v25) на MariaDB,
php 8.2-apache + ionCube, порт **8088**. Она живёт в `~/bitrix-test` — вне этого
репозитория, чтобы дистрибутив (~400 МБ) не попадал в git.

```bash
docker-compose -f ~/bitrix-test/docker-compose.yml up -d --build   # площадка целиком
docker-compose -f ~/bitrix-test/docker-compose.yml ps              # app + db (healthy)
```

Дальше — деплой нашего кода и пересоздание модуля:

```bash
# local/ (модуль + компонент): каталог репозитория к площадке не примонтирован
docker run --rm -v ~/bitrix-test/docroot:/mnt -v /home/iazarov/test1/local:/src:ro \
    bitrix-test_app sh -c 'rm -rf /mnt/local && cp -r /src /mnt/local && chown -R 33:33 /mnt/local'

# uninstall + install модуля: пересоздаёт таблицу и печатает SHOW COLUMNS
docker-compose -f ~/bitrix-test/docker-compose.yml exec -T app php \
    < ~/bitrix-test/tools/reinstall_acme.php
```

Страница — `http://127.0.0.1:8088/discount/`, вход штатной формой Битрикса:
`admin` / `admin123`, демо-покупатели `user1..user3` / `123456` (пересоздание —
`~/bitrix-test/tools/create_users.php`). В `.settings.php` включён `'debug' => true`,
поэтому страница с ошибкой печатает настоящий exception. Проверка структуры:

```bash
docker exec bitrix-test_db_1 mariadb -ubitrix -pbitrix bitrix \
    -e 'SHOW CREATE TABLE acme_discount_code\G'   # varchar(32), DEFAULT current_timestamp()
```

Сценарий проверки: выдача → повтор в тот же час даёт тот же код → свой код принимается
(и в грязном вводе) → чужой или старше 3 часов → «Скидка недоступна» → те же кнопки без
JavaScript. Полный разбор площадки — образ, ионКьюб, доступ к БД, CLI-пробы к ядру,
прогон через браузер и её собственные грабли — в `test-bitrix-environment.md` (файл не
в гите, лежит в корне репозитория).

## Что можно проверить руками

`bin/seed.php` выдаёт три кода, которые покрывают все ветки правил сразу:

| Пользователь | Код | Скидка | Возраст | Что покажет страница |
|---|---|---|---|---|
| alice | `AA11-BB22` | 15 % | 1 мин | «Получить скидку» вернёт этот же код (окно 1 ч), проверка — 15 % |
| bob | `CC33-DD44` | 7 % | 2 ч | «Получить скидку» выдаст новый код, а проверка старого ещё принимает 7 % (окно 3 ч) |
| carol | `EE55-FF66` | 42 % | 4 ч | проверка отвечает «Скидка недоступна» — скидке больше 3 часов |

Чужой код проверяется так: войти под alice и ввести `CC33-DD44` → «Скидка
недоступна». JSON-эндпоинт можно дёрнуть и руками (нужен `sessid` из сессии):

```bash
curl -s -b cookies.txt -X POST 'http://localhost:8010/bitrix/services/acme/discount/discount.php' \
     --data-urlencode action=getCode --data-urlencode sessid=<из страницы>
# {"status":"success","data":{"code":"AA11-BB22","percent":15,"createdAt":"..."},"errors":[]}
```

## Допущения и границы

* Роль «Интернет-магазин» из дистрибутива в демо не поднимается: ни карточки
  товара, ни корзины задание не требует, а код страницы от этого не зависит.
* Одна активная скидка на пользователя в каждый момент (по ТЗ повторный клик в
  течение часа возвращает «старую» скидку), история выданных кодов при этом
  сохраняется — строки не удаляются.
* Проверка кода не помечает его использованным: задание требует только показать
  значение скидки, «погасить» код при оформлении заказа не просили.
* `dev/` — только стенд для запуска без CMS (заглушки `DataTable`, `Option`, `Loc`,
  `CMain`, `CBitrixComponent`, `CUser`, диспетчер `/bitrix/services/`). В бою их
  заменяют настоящие классы ядра.
