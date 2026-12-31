# moonshine-seo

[English](README.md) | [Deutsch](README.de.md) | **Русский**

SEO для [MoonShine](https://getmoonshine.app) v5 (Laravel 13): метаданные, Open Graph, Schema.org, XML-карта сайта, robots.txt, перенаправления и журнал 404.

Требуется `schilinskialexander/moonshine-translatable`; магазин и страницы поддерживаются, если они установлены.

![moonshine-seo: Снимок экрана 1](https://raw.githubusercontent.com/SchilinskiAlexander/moonshine-seo/main/docs/images/seo.png)

![moonshine-seo: Снимок экрана 2](https://raw.githubusercontent.com/SchilinskiAlexander/moonshine-seo/main/docs/images/seo-meta.png)

## Возможности

- **Метаданные** для каждого товара, категории или страницы (админ-панель: SEO → Метаданные). Пустые поля заполняются автоматически:
  заголовок «Название – Имя сайта», описание из краткого описания/содержания (160 символов), изображение – первое изображение товара.
- **Вывод в head:** `<title>`, описание, robots, canonical, Open Graph, Twitter Card, JSON-LD
  (Product с ценой и отзывами; WebSite и Organization на главной странице).
- **noindex** для корзины, оформления заказа, личного кабинета, страниц заказов и загрузок, неопубликованных товаров, неактивных категорий и черновиков.
- **Карта сайта** по адресу `/sitemap.xml` (главная, магазин, товары, категории, страницы; кэшируется).
- **robots.txt** по адресу `/robots.txt`; вне рабочего окружения (production) все закрыто от индексации.
- **llms.txt** по адресу `/llms.txt`: обзор для языковых моделей в Markdown (категории и страницы с описаниями, ссылки на карту сайта и правовые тексты). Вступление берется из `default_description`; отключается через `llms_txt`.
- **Изображение предпросмотра для категорий:** если у категории нет своего изображения, используется изображение первого опубликованного товара.
- **Перенаправления** 301/302/410 (админ-панель: SEO → Перенаправления). Срабатывают, только если адрес иначе вернул бы 404; параметры запроса сохраняются; обращения подсчитываются.
- **Журнал 404** с числом обращений и источником перехода (админ-панель: SEO → Журнал 404) как основа для новых перенаправлений. Запросы сканеров (`*.php`, `.env` …) игнорируются.

## Установка

```bash
composer require schilinskialexander/moonshine-seo
php artisan migrate
```

В `<head>` макета (заменяет тег `<title>`):

```blade
@include('moonshine-seo::head', ['fallbackTitle' => trim($__env->yieldContent('title'))])
```

Модель страницы определяется по данным, которые контроллер передает в представление (`product`, `page`, `category`; настраивается через `view_variables`). Если модели нет, используется секция `title`.

**Важно:** файл `public/robots.txt` отдается веб-сервером напрямую и перекрывает маршрут `/robots.txt`. Его необходимо удалить.

## Подключение собственных моделей

Реализуйте адаптер с `SchilinskiAlexander\MoonShineSeo\Contracts\SeoAdapter` (заголовок, описание, адрес, изображение, индексируемость, Schema.org, карта сайта) и зарегистрируйте его в конфигурации в `adapters`. После этого модель появится и в выборе метаданных в админ-панели.

## Настройка

```bash
php artisan vendor:publish --tag=moonshine-seo-config
php artisan vendor:publish --tag=moonshine-seo-lang
```

| Ключ | По умолчанию | Значение |
|---|---|---|
| `site_name` | `null` (= `app.name`) | Имя сайта |
| `title_separator` | ` – ` | Разделитель в заголовке |
| `default_description`, `default_image` | `null` | Значения по умолчанию, если других данных нет |
| `adapters` | Товар, категория, страница | Подключенные модели |
| `view_variables` | `product`, `page`, `category` | Переменные представления для определения модели |
| `noindex_routes` | Корзина, оформление заказа, личный кабинет … | Маршруты с noindex |
| `robots_disallow` | `/admin`, `/warenkorb`, `/kasse`, `/mein-konto` | Пути, закрытые в robots.txt |
| `log_not_found`, `not_found_ignore` | `true`, шаблоны сканеров | Журнал 404 |
| `sitemap_cache_seconds` | `3600` | Кэш карты сайта |

## Разработка

```bash
composer install
composer test      # Pest
composer lint      # Pint
composer analyse   # Larastan
```

## Связанные пакеты

| Пакет | Назначение | Связь |
|---|---|---|
| [moonshine-translatable](https://github.com/SchilinskiAlexander/moonshine-translatable/blob/main/README.ru.md) | Переводимые поля, slug и языковые префиксы | обязателен |
| [moonshine-shop](https://github.com/SchilinskiAlexander/moonshine-shop/blob/main/README.ru.md) | Магазин: каталог, корзина, оформление, заказы, личный кабинет | необязателен |
| [moonshine-pages](https://github.com/SchilinskiAlexander/moonshine-pages/blob/main/README.ru.md) | Страницы с подстраницами, шаблонами и меню | необязателен |
| [moonshine-portfolio](https://github.com/SchilinskiAlexander/moonshine-portfolio/blob/main/README.ru.md) | Портфолио с обзором и страницами проектов | необязательная интеграция |
| [moonshine-services](https://github.com/SchilinskiAlexander/moonshine-services/blob/main/README.ru.md) | Услуги с обзором и отдельными страницами | необязательная интеграция |

Все пакеты предназначены для MoonShine 5: [обзор на Packagist](https://packagist.org/users/SchilinskiAlexander/packages/).

## Поддержать проект

Если этот пакет экономит вам время, вы можете сказать спасибо через [GitHub Sponsors](https://github.com/sponsors/SchilinskiAlexander). Я коплю на парусный катамаран. ⛵

## Лицензия

MIT, см. [LICENSE](LICENSE).
