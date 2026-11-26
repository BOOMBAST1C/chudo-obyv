# «Чудо Обувь» — Laravel API + Vue 3 + PostgreSQL

Учебный проект по ТЗ КИМ 09.02.07: каталог обуви, корзина, заказы, роли пользователей.

## Что такое Laravel API (если коротко)

Laravel работает **backend**-ом: по адресам `/api/...` он отдаёт не HTML-страницы, а **JSON** (данные из PostgreSQL). Vue-приложение работает **frontend**-ом: оно запрашивает эти данные через `axios`, показывает их пользователю и отправляет действия обратно (логин, добавление в корзину, создание заказа).

* Маршруты API — в `routes/api.php`.
* Контроллеры — в `app/Http/Controllers`.
* База и модели — в `database/migrations` и `app/Models`.
* Vue-приложение — в `resources/js`, один Blade-файл `resources/views/app.blade.php` используется только чтобы подключить Vite (никаких Blade-шаблонов интерфейса).

## Стек

* PHP 8.5, Laravel 13, PostgreSQL
* Laravel Sanctum — API-токены для авторизации
* Vue 3 + Vite + Pinia + vue-router + axios
* PhpSpreadsheet — импорт данных из Excel
* Шрифт Calibri и цвета из `Прил_3`: `#FFFFFF`, `#D2F6E7`, `#70B2AF`; товары с остатком ≤ 3 подсвечиваются `#ff8080`

## Запуск

Параметры БД уже записаны в `.env`. Если клонируете проект заново — скопируйте `.env.example` в `.env`, задайте свой пароль PostgreSQL и сгенерируйте ключ:

```powershell
copy .env.example .env
php artisan key:generate
```

База `chudo-obyv` уже создана. Для чистой установки:

```powershell
composer install
npm install
php artisan migrate:fresh --seed
npm run build
php artisan serve --host=127.0.0.1 --port=8000
```

Для разработки с горячей перезагрузкой дополнительно запустите:

```powershell
npm run dev
```

Откройте **http://localhost:8000** (именно Laravel-сервер; Vite подключает свои ресурсы через HMR, а `/api` проксируется на порт 8000).

## Данные в базе

Импорт идёт из папки `database/imports` (исходные файлы из архива):

| Источник | Результат |
|---|---|
| `Users_import.xlsx` | 20 пользователей с ролями |
| `Products_import.xlsx` | 31 товар |
| `Sizes_import.xlsx` | 35 размеров |
| `Stock_Items_import.xlsx` | 87 уникальных товарных позиций «модель + размер» |
| `Orders_import.xlsx` | 10 заказов, 30 позиций |
| `Images/` | 31 изображение товара, логотип и иконка |

Изображения скопированы в `public/images/products`, логотип — `public/images/logo.png`, иконка — `public/favicon.ico`.

## Учётные записи

Пароль для всехdemo-пользователей: **`password`**.

| Логин | Роль |
|---|---|
| `isivanov` | Администратор |
| `apopov` | Администратор |
| `papetrov`, `ekuznetsova` | Менеджер |
| `asidorova`, `dsmirnov`, `ovasileva` и др. | Авторизованный пользователь |

Войти можно по **логину**, **номеру телефона** или **email**. Для примера у `isivanov`: email `isivanov@chudo-obuv.ru`, телефон `+7 (999) 100-00-01`.

> Восстановление пароля сделано без почтового сервера: токен возвращается в JSON-ответе и показывается на экране. Это учебное упрощение.

## Возможности по ролям

* **Гость** — смотрит каталог без фильтров, сортировки и поиска.
* **Авторизованный пользователь** — каталог с фильтрами/поиском/сортировкой, корзина, оформление заказа, история своих заказов, редактирование профиля, смена и восстановление пароля.
* **Менеджер** — всё выше плюс просмотр всех заказов, создание и удаление заказов.
* **Администратор** — всё выше плюс редактирование заказа (клиент, состав, статус).

## Основные API-маршруты

| Метод | Адрес | Назначение |
|---|---|---|
| `GET` | `/api/catalog` | Каталог (фильтры доступны только с токеном) |
| `GET` | `/api/catalog/filters` | Категории, подкатегории, размеры |
| `GET` | `/api/catalog/{id}` | Карточка товара |
| `POST` | `/api/login` | Вход, возвращает токен |
| `GET/POST` | `/api/me`, `/api/logout` | Профиль, выход |
| `PUT` | `/api/me` | Редактирование данных |
| `POST` | `/api/me/password` | Смена пароля |
| `POST` | `/api/password/forgot`, `/api/password/reset` | Восстановление пароля |
| `GET/POST` | `/api/cart`, `/api/cart/items` | Корзина |
| `POST` | `/api/cart/checkout` | Оформление заказа из корзины |
| `GET/POST` | `/api/orders` | Список заказов / новый заказ |
| `GET/PUT/DELETE` | `/api/orders/{id}` | Просмотр, редактирование, удаление |

## Полезные команды

```powershell
php artisan migrate:fresh --seed   # пересоздать БД и заново импортировать данные
php artisan route:list --path=api  # посмотреть все API-маршруты
php artisan tinker                 # интерактивная работа с моделями
npm run build                      # собрать Vue для Laravel
```
