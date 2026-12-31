# moonshine-seo

[English](README.md) | **Deutsch** | [Русский](README.ru.md)

SEO für [MoonShine](https://getmoonshine.app) v5 (Laravel 13): Meta-Angaben, Open Graph, Schema.org, XML-Sitemap, robots.txt, Weiterleitungen und 404-Protokoll.

Benötigt `schilinskialexander/moonshine-translatable`; Shop und Seiten werden unterstützt, wenn installiert.

![moonshine-seo: Bildschirmfoto 1](https://raw.githubusercontent.com/SchilinskiAlexander/moonshine-seo/main/docs/images/seo.png)

![moonshine-seo: Bildschirmfoto 2](https://raw.githubusercontent.com/SchilinskiAlexander/moonshine-seo/main/docs/images/seo-meta.png)

## Funktionen

- **Meta-Angaben** je Produkt, Kategorie oder Seite (Admin: SEO → Meta-Angaben). Leere Felder werden automatisch befüllt:
  Titel „Name – Seitenname“, Beschreibung aus Kurzbeschreibung/Inhalt (160 Zeichen), Bild aus dem ersten Produktbild.
- **Head-Ausgabe:** `<title>`, Beschreibung, robots, Canonical, Open Graph, Twitter Card, JSON-LD
  (Product mit Preis und Bewertungen; WebSite und Organization auf der Startseite).
- **noindex** für Warenkorb, Kasse, Konto, Bestell- und Download-Seiten, unveröffentlichte Produkte, inaktive Kategorien und Entwürfe.
- **Sitemap** unter `/sitemap.xml` (Startseite, Shop, Produkte, Kategorien, Seiten; zwischengespeichert).
- **robots.txt** unter `/robots.txt`; außerhalb der Produktion wird alles gesperrt.
- **llms.txt** unter `/llms.txt`: Übersicht für KI-Systeme in Markdown (Kategorien und Seiten mit Beschreibung, Verweis auf Sitemap und Rechtstexte). Einleitung ist `default_description`; abschaltbar mit `llms_txt`.
- **Vorschaubild für Kategorien:** ohne eigenes Kategoriebild das Bild des ersten veröffentlichten Produkts.
- **Weiterleitungen** 301/302/410 (Admin: SEO → Weiterleitungen). Greifen nur, wenn die Adresse sonst 404 liefert; Query-Parameter bleiben erhalten; Aufrufe werden gezählt.
- **404-Protokoll** mit Aufrufen und Herkunft (Admin: SEO → 404-Protokoll) als Grundlage für neue Weiterleitungen. Scanner-Aufrufe (`*.php`, `.env` …) werden ignoriert.

## Installation

```bash
composer require schilinskialexander/moonshine-seo
php artisan migrate
```

Im `<head>` des Layouts (ersetzt das `<title>`-Tag):

```blade
@include('moonshine-seo::head', ['fallbackTitle' => trim($__env->yieldContent('title'))])
```

Das Model der Seite wird aus den Daten erkannt, die der Controller an die View übergibt (`product`, `page`, `category`; einstellbar über `view_variables`). Ohne Model wird der Abschnitt `title` verwendet.

**Wichtig:** Eine Datei `public/robots.txt` wird vom Webserver direkt ausgeliefert und verdeckt die Route `/robots.txt`. Sie muss entfernt werden.

## Eigene Models anbinden

Adapter mit `SchilinskiAlexander\MoonShineSeo\Contracts\SeoAdapter` umsetzen (Titel, Beschreibung, Adresse, Bild, Indexierbarkeit, Schema.org, Sitemap) und in der Konfiguration unter `adapters` eintragen. Das Model erscheint dann auch in der Auswahl der Meta-Angaben im Admin.

## Konfiguration

```bash
php artisan vendor:publish --tag=moonshine-seo-config
php artisan vendor:publish --tag=moonshine-seo-lang
```

| Schlüssel | Standard | Bedeutung |
|---|---|---|
| `site_name` | `null` (= `app.name`) | Name der Seite |
| `title_separator` | ` – ` | Trenner im Titel |
| `default_description`, `default_image` | `null` | Vorgaben, wenn nichts anderes vorhanden ist |
| `adapters` | Produkt, Kategorie, Seite | Angebundene Models |
| `view_variables` | `product`, `page`, `category` | View-Variablen für die Erkennung |
| `noindex_routes` | Warenkorb, Kasse, Konto … | Routen mit noindex |
| `robots_disallow` | `/admin`, `/warenkorb`, `/kasse`, `/mein-konto` | Gesperrte Pfade in robots.txt |
| `log_not_found`, `not_found_ignore` | `true`, Scanner-Muster | 404-Protokoll |
| `sitemap_cache_seconds` | `3600` | Zwischenspeicher der Sitemap |

## Entwicklung

```bash
composer install
composer test      # Pest
composer lint      # Pint
composer analyse   # Larastan
```

## Verwandte Pakete

| Paket | Zweck | Beziehung |
|---|---|---|
| [moonshine-translatable](https://github.com/SchilinskiAlexander/moonshine-translatable/blob/main/README.de.md) | Übersetzbare Felder, Slugs und Sprachpräfixe | erforderlich |
| [moonshine-shop](https://github.com/SchilinskiAlexander/moonshine-shop/blob/main/README.de.md) | Shop: Katalog, Warenkorb, Kasse, Bestellungen, Kundenkonto | optional |
| [moonshine-pages](https://github.com/SchilinskiAlexander/moonshine-pages/blob/main/README.de.md) | Inhaltsseiten mit Unterseiten, Vorlagen und Menü | optional |
| [moonshine-portfolio](https://github.com/SchilinskiAlexander/moonshine-portfolio/blob/main/README.de.md) | Portfolio mit Übersicht und Detailseiten | optionale Anbindung |
| [moonshine-services](https://github.com/SchilinskiAlexander/moonshine-services/blob/main/README.de.md) | Leistungen mit Übersicht und Detailseiten | optionale Anbindung |

Alle Pakete sind für MoonShine 5: [Übersicht auf Packagist](https://packagist.org/users/SchilinskiAlexander/packages/).

## Unterstützen

Wenn dir dieses Paket Zeit spart, kannst du dich über [GitHub Sponsors](https://github.com/sponsors/SchilinskiAlexander) bedanken. Ich spare auf einen Segelkatamaran. ⛵

## Lizenz

MIT, siehe [LICENSE](LICENSE).
