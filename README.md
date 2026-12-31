# moonshine-seo

**English** | [Deutsch](README.de.md) | [Русский](README.ru.md)

SEO for [MoonShine](https://getmoonshine.app) v5 (Laravel 13): meta data, Open Graph, Schema.org, XML sitemap, robots.txt, redirects and a 404 log.

Requires `schilinskialexander/moonshine-translatable`; the shop and pages are supported if installed.

![moonshine-seo: Screenshot 1](https://raw.githubusercontent.com/SchilinskiAlexander/moonshine-seo/main/docs/images/seo.png)

![moonshine-seo: Screenshot 2](https://raw.githubusercontent.com/SchilinskiAlexander/moonshine-seo/main/docs/images/seo-meta.png)

## Features

- **Meta data** per product, category or page (admin: SEO → Meta data). Empty fields are filled automatically:
  title “Name – Site name”, description from the short description/content (160 characters), image from the first product image.
- **Head output:** `<title>`, description, robots, canonical, Open Graph, Twitter Card, JSON-LD
  (Product with price and reviews; WebSite and Organization on the homepage).
- **noindex** for cart, checkout, account, order and download pages, unpublished products, inactive categories and drafts.
- **Sitemap** at `/sitemap.xml` (homepage, shop, products, categories, pages; cached).
- **robots.txt** at `/robots.txt`; outside production everything is blocked.
- **llms.txt** at `/llms.txt`: overview for language models in Markdown (categories and pages with descriptions, references to the sitemap and legal texts). The introduction is `default_description`; can be switched off with `llms_txt`.
- **Preview image for categories:** without its own category image, the image of the first published product.
- **Redirects** 301/302/410 (admin: SEO → Redirects). They only apply if the address would otherwise return 404; query parameters are preserved; hits are counted.
- **404 log** with hits and referer (admin: SEO → 404 log) as a basis for new redirects. Scanner requests (`*.php`, `.env` …) are ignored.

## Installation

```bash
composer require schilinskialexander/moonshine-seo
php artisan migrate
```

In the `<head>` of the layout (replaces the `<title>` tag):

```blade
@include('moonshine-seo::head', ['fallbackTitle' => trim($__env->yieldContent('title'))])
```

The model of the page is detected from the data the controller passes to the view (`product`, `page`, `category`; configurable via `view_variables`). Without a model, the `title` section is used.

**Important:** A `public/robots.txt` file is served directly by the web server and hides the `/robots.txt` route. It has to be removed.

## Connecting your own models

Implement an adapter with `SchilinskiAlexander\MoonShineSeo\Contracts\SeoAdapter` (title, description, address, image, indexability, Schema.org, sitemap) and register it under `adapters` in the configuration. The model then also appears in the selection of the meta data in the admin.

## Configuration

```bash
php artisan vendor:publish --tag=moonshine-seo-config
php artisan vendor:publish --tag=moonshine-seo-lang
```

| Key | Default | Meaning |
|---|---|---|
| `site_name` | `null` (= `app.name`) | Name of the site |
| `title_separator` | ` – ` | Separator in the title |
| `default_description`, `default_image` | `null` | Defaults when nothing else is available |
| `adapters` | Product, category, page | Connected models |
| `view_variables` | `product`, `page`, `category` | View variables used for detection |
| `noindex_routes` | Cart, checkout, account … | Routes with noindex |
| `robots_disallow` | `/admin`, `/warenkorb`, `/kasse`, `/mein-konto` | Paths blocked in robots.txt |
| `log_not_found`, `not_found_ignore` | `true`, scanner patterns | 404 log |
| `sitemap_cache_seconds` | `3600` | Sitemap cache |

## Development

```bash
composer install
composer test      # Pest
composer lint      # Pint
composer analyse   # Larastan
```

## Related packages

| Package | Purpose | Relation |
|---|---|---|
| [moonshine-translatable](https://github.com/SchilinskiAlexander/moonshine-translatable) | Translatable fields, slugs and locale prefixes for MoonShine | required |
| [moonshine-shop](https://github.com/SchilinskiAlexander/moonshine-shop) | Shop for MoonShine: catalogue, cart, checkout, orders, promotions and customer accounts | optional |
| [moonshine-pages](https://github.com/SchilinskiAlexander/moonshine-pages) | Content pages with subpages, templates, home page and menu for MoonShine | optional |
| [moonshine-portfolio](https://github.com/SchilinskiAlexander/moonshine-portfolio) | Portfolio with overview, detail pages and admin for MoonShine | optional integration |
| [moonshine-services](https://github.com/SchilinskiAlexander/moonshine-services) | Services with overview, detail pages and admin for MoonShine | optional integration |

All packages target MoonShine 5: [overview on Packagist](https://packagist.org/users/SchilinskiAlexander/packages/).

## Support

If this package saves you time, you can say thank you via [GitHub Sponsors](https://github.com/sponsors/SchilinskiAlexander). I am saving up for a sailing catamaran. ⛵

## License

MIT, see [LICENSE](LICENSE).
