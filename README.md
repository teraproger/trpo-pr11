# Практическая работа №11. PHP MVC интернет-магазин: рефакторинг и проверка архитектуры

Учебный интернет-магазин на PHP без фреймворков: единая точка входа, Router, контроллеры, модели, репозитории, сервисы и представления. В этой версии выполнен рефакторинг, добавлены автоматические проверки маршрутов, безопасности и архитектуры.

## Технологии

PHP 8+ (без Composer и расширений, кроме стандартных), HTML, CSS.

## Запуск

```
php -S localhost:8000 -t public
```

Затем открыть http://localhost:8000/ в браузере. Подробности ошибок на странице 500 показываются в локальном режиме; чтобы скрыть их, задайте переменную окружения `APP_DEBUG=0`.

## Ход работы и история Git

- Репозиторий работы 10 склонирован в `trpo-pr11-student`.
- Перед рефакторингом создан резервный тег `before-refactor` (остальные точки: `work-08`, `work-09`, `work-10`).
- Рефакторинг выполнен небольшими коммитами (`git log --oneline`), итоговая версия отмечена тегом `v1.0`.
- Что изменено: сборка приложения вынесена в `src/bootstrap.php`; добавлены `Request` (весь доступ к `$_GET`/`$_POST` теперь только там) и функция `e()` для экранирования; добавлены обработка исключений и страница 500; добавлены скрипты проверок.

## Структура

- `public/index.php` — единая точка входа: подключает `src/bootstrap.php` и вызывает `Router::dispatch`
- `src/autoload.php` — автозагрузка по namespace `App\...` через `spl_autoload_register`
- `src/bootstrap.php` — сборка приложения: session, репозитории, сервисы, фабрики контроллеров, Router
- `src/helpers.php` — функция `e()` (экранирование HTML)
- `src/Core/` — `Router`, `View`, `Request`, `Session`
- `src/Controller/` — `HomeController`, `CatalogController`, `CartController`, `CheckoutController`, `ErrorController`
- `src/Model/` — `Product`, `Category`, `CartItem`, `DeliveryMethod`, `Order`
- `src/Repository/` — `ProductRepository`, `CategoryRepository`, `PageRepository`, `DeliveryRepository`, `OrderRepository`, `JsonReader`
- `src/Service/` — `CartService`, `OrderService`
- `src/Validator/` — `OrderValidator`
- `views/` — `layout.php`, `home.php`, `about.php`, `catalog.php`, `product.php`, `product-not-found.php`, `cart.php`, `cart-empty.php`, `checkout.php`, `order-success.php`, `404.php`, `500.php`
- `data/` — `routes.csv`, `pages.json`, `products.json`, `categories.json`, `delivery_methods.json`, `orders_seed.json` (`orders.json` создаётся при первом заказе и не хранится в Git)
- `tests/` — скрипты проверок и их данные в `tests/data/`

## Использование dataset

- `routes.csv` — Router строит из него таблицу маршрутов. `pages.json` и логотип — главная, шапка, футер.
- `products.json`, `categories.json` — `ProductRepository` и `CategoryRepository` превращают строки в модели.
- `delivery_methods.json` — варианты доставки в форме и цена доставки.
- `orders_seed.json` — начальное содержимое хранилища заказов.
- `catalog_cases.csv`, `cart_scenarios.json`, `cart_products.json`, `order_cases.json` — сценарии проверок работ 8–10.
- `architecture_checklist.csv`, `route_tests.csv`, `security_cases.json` — проверки этой работы (`tests/data/`).

## Маршруты

| Маршрут                | Контроллер                 | Представление              | Статус |
|------------------------|----------------------------|----------------------------|--------|
| `/`                    | `HomeController::index`    | `home.php`                 | 200    |
| `/about`               | `HomeController::about`    | `about.php`                | 200    |
| `/catalog`, `?category=&sort=` | `CatalogController::index` | `catalog.php`      | 200    |
| `/product/{id}`        | `CatalogController::show`  | `product.php` / `product-not-found.php` | 200 / 404 |
| `/cart`                | `CartController::show`     | `cart.php` / `cart-empty.php` | 200 |
| `POST /cart/add`, `/cart/update`, `/cart/remove` | `CartController` | redirect на `/cart` | 302 |
| `/checkout`            | `CheckoutController::form` | `checkout.php` (пустая корзина — redirect на `/cart`) | 200 / 302 |
| `POST /checkout`       | `CheckoutController::submit` | ошибки — `checkout.php`, успех — redirect на `/order/{id}` | 422 / 302 |
| `/order/{id}`          | `CheckoutController::success` | `order-success.php` / `404.php` | 200 / 404 |
| `/missing`, любой другой | `ErrorController::notFound` | `404.php`               | 404    |
| неожиданное исключение | `ErrorController::serverError` | `500.php`            | 500    |

Изменяющие состояние маршруты (`/cart/add`, `/cart/update`, `/cart/remove`, `POST /checkout`) принимают только POST: GET на них получает 404.

## Итоговая схема MVC

```
Браузер
   |
public/index.php ── require ──> src/bootstrap.php ──> Router, Request
   |                                  (autoload, session, репозитории, сервисы, фабрики)
   v
Router::dispatch(method, path)       (HTML не формирует; исключение -> ErrorController::serverError)
   |  routes.csv
   v
Controller  <── Request (query / POST)
   |   Home       : View, PageRepository
   |   Catalog    : View, Request, ProductRepository, CategoryRepository
   |   Cart       : View, Request, CartService, ProductRepository, Session
   |   Checkout   : View, Request, Session, CartService, DeliveryRepository,
   |                OrderValidator, OrderService, OrderRepository
   |   Error      : View
   v
Service / Validator          CartService(ProductRepository, Session)
   |                         OrderService(CartService, DeliveryRepository, OrderRepository)
   |                         OrderValidator(DeliveryRepository)
   v
Repository  ── читает/пишет data/*.json ──> Model (Product, Category, CartItem, DeliveryMethod, Order)
   |
   v
View::render(template, data) ──> views/<шаблон>.php внутри views/layout.php ──> HTML
```

- **Router** выбирает контроллер по `routes.csv`, не формирует HTML.
- **Controller** берёт данные из `Request`, вызывает сервисы и репозитории, выбирает представление.
- **Service / Validator** — бизнес-операции (корзина, создание заказа, проверка формы).
- **Repository** — доступ к данным (JSON), возвращает модели.
- **Model** — сущности без доступа к HTTP и файлам.
- **View** — только вывод готовых данных, все строки через `e()`.

## Чек-лист архитектуры

Пункты из `architecture_checklist.csv`. Статус каждого проверяет `php tests/check_architecture.php`.

| Пункт                    | Где реализован |
|--------------------------|----------------|
| Single entry point       | единственный PHP-файл в `public/` — `public/index.php` |
| Router without HTML      | `src/Core/Router.php`: только сопоставление и вызов контроллера, ни `echo`, ни разметки |
| Controllers choose views | каждый контроллер в `src/Controller/` вызывает `View::render('<шаблон>', ...)` |
| Models without HTTP globals | `$_GET`, `$_POST`, `$_SERVER` читает только `Core\Request`, `$_SESSION` — только `src/bootstrap.php` (передаётся в `Core\Session`); в `Model`, `Repository`, `Service`, `Validator` их нет |
| Views without data access | в `views/` нет чтения файлов, JSON и репозиториев: шаблоны получают готовые данные |
| Namespaces               | все классы в `src/` в namespace `App\...` (`Core`, `Controller`, `Model`, `Repository`, `Service`, `Validator`) |
| Autoload                 | `src/autoload.php` (`spl_autoload_register`), без `require_once` в контроллерах и представлениях |
| 404 handler              | `ErrorController::notFound`; Router вызывает его для неизвестного маршрута, метода, контроллера или действия |

Дополнительно проверяется, что в конструкторах классов нет неиспользуемых зависимостей.

## Безопасность

- Все выводимые в HTML значения экранируются функцией `e()` (`htmlspecialchars` с `ENT_QUOTES` и UTF-8), в том числе введённые пользователем значения формы при повторном показе.
- Состояние магазина меняется только POST-запросами, после них — redirect (302).
- Количество проверяется как положительное целое, неизвестные id товаров, заказов и способов доставки отклоняются (404 или сообщение об ошибке).
- Страница подтверждения заказа открывается только для последнего заказа текущей сессии и не показывает email и адрес.
- Запись заказа не перезаписывает повреждённый файл.
- В Git нет секретов и временных файлов: `.gitignore` исключает `.env`, `*.local`, `*.tmp`, `*.bak`, `data/orders.json`, настройки редакторов.

## Проверки

```
php tests/lint.php                                   # PHP lint для всех .php файлов
php tests/check_architecture.php                     # чек-лист архитектуры
php tests/check_security.php                         # security_cases.json
php tests/check_catalog.php                          # catalog_cases.csv
php tests/check_cart.php                             # cart_scenarios.json
php tests/check_orders.php                           # order_cases.json

php -S localhost:8000 -t public                      # в другом терминале
php tests/check_routes.php http://localhost:8000     # route_tests.csv (метод, статус)
```

Результат последнего запуска: lint — 46 файлов без ошибок; все остальные проверки завершаются со статусом `OK`. Ошибочные сценарии, проверенные вручную: неверный email и пустая форма заказа, неизвестный способ доставки, отрицательное количество, неизвестный товар, повреждённый `orders.json`.

## Корзина

- **Что хранится в session:** только `cart` — массив `[id товара => количество]` и временное flash-сообщение. Названия и цены в session не дублируются, их берёт `ProductRepository`.
- **Почему POST:** добавление, изменение и удаление меняют состояние. GET-запрос должен быть безопасным (его можно повторить, открыть заново или перейти по ссылке без последствий), поэтому изменения идут через POST. После операции выполняется redirect (302) на `/cart`, чтобы обновление страницы не повторяло действие.
- **Где считается сумма:** в одном месте — `CartItem::getTotal()` (позиция) и `CartService::total()` (вся корзина). Представления только выводят готовые значения.
- **Session** запускается один раз в `src/bootstrap.php`. Классы работают с ней через `Core\Session`, поэтому `$_SESSION` напрямую не используется.
- **Подход:** выбран `CartService` (сервис), а не модель: он работает с репозиторием и session, а `CartItem` — простая модель позиции.
- **Счётчик в шапке и flash** передаются в layout через `View::share()` и вычисляются при отрисовке, поэтому обновляются после каждой операции. Flash удаляется при первом показе.
- Количество проверяется как положительное целое (`ctype_digit` и значение больше 0), неизвестный товар отклоняется.

## Оформление заказа

**Данные заказа.** Контакт: имя и email. Доставка: способ из `delivery_methods.json` и адрес (нужен для платной доставки, для самовывоза нет). Состав: позиции корзины (id, название, цена и количество на момент заказа). Итог = товары + цена доставки.

**Валидация** выполняется в `OrderValidator`, а не в контроллере. Для каждого поля возвращается своё сообщение: пустое имя, неверный email, неизвестный способ доставки, нет адреса при курьерской доставке. При ошибке форма показывается снова (статус 422) с ранее введёнными значениями, которые экранируются при выводе. Объект `Order` создаётся в `OrderService` только после успешной проверки.

**Сохранение.** `OrderRepository` пишет заказы в `data/orders.json` (файл в `.gitignore`) через временный файл. Если существующий файл повреждён, он не перезаписывается, пользователь видит сообщение об ошибке, корзина остаётся нетронутой.

**Подтверждение** показывает номер заказа, способ доставки и итоговую сумму. Email и адрес не выводятся, а страница доступна только для последнего заказа текущей сессии.

**CSRF.** Токен пока не добавлен, потому что механизм ещё не разбирался на лекции. Он будет добавлен в форму `views/checkout.php` (место отмечено комментарием) и в проверку в `CheckoutController::submit`: токен кладётся в session при показе формы и сверяется при POST.

### Диаграмма последовательности

```
Браузер            Router        CheckoutController     OrderValidator   OrderService    OrderRepository   View
   | GET /checkout     |                 |                     |               |                |            |
   |------------------>| form()          |                     |               |                |            |
   |                   |---------------->| корзина пуста? -> redirect /cart    |                |            |
   |                   |                 |-------------------------------------------------------------->| render checkout
   |<------------------------------------------------------------------------------------------ HTML форма |
   | POST /checkout    |                 |                     |               |                |            |
   |------------------>| submit()        |                     |               |                |            |
   |                   |---------------->| validate(input)---->|               |                |            |
   |                   |                 |<---- ошибки --------|               |                |            |
   |                   |                 | есть ошибки: render checkout (422) + старые значения + ошибки   |
   |                   |                 | нет ошибок: place(input)----------->| new Order      |            |
   |                   |                 |                     |               | save(order)--->| orders.json|
   |                   |                 |                     |               | cart->clear()  |            |
   |                   |                 |<----------- Order --------------------|               |            |
   |                   |                 | session: last_order_id              |                |            |
   |<-- 302 Location: /order/{id} -------|                     |               |                |            |
   | GET /order/{id}   |                 |                     |               |                |            |
   |------------------>| success(id)---->| find(id) -> render order-success -------------------------------->|
   |<------------------------------------------------------------------------------------------ HTML ----- |
```

## Ограничения проекта

Это учебная версия, она пока не является production-решением:

- нет CSRF-токенов (механизм не разбирался на лекции): форма и POST-маршруты уязвимы для подделки запросов;
- нет аутентификации и пользователей: заказ привязан только к session;
- данные хранятся в JSON-файлах, а не в базе данных; одновременные заказы могут конфликтовать, хотя запись идёт через временный файл с блокировкой;
- нет проверки остатков товара (`stock`) при добавлении в корзину и оформлении;
- нет оплаты, писем с подтверждением и административной части;
- Router простой: нет 405 (неверный метод даёт 404), нет middleware и кэширования маршрутов;
- нет автоматических тестов фреймворка (PHPUnit), только скрипты проверок в `tests/`;
- нет Composer и PSR-4: используется собственная автозагрузка;
- в локальном режиме на странице 500 показывается текст исключения, на «боевом» сервере нужно задавать `APP_DEBUG=0` и настроить логирование.
