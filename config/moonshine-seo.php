<?php

declare(strict_types=1);

use SchilinskiAlexander\MoonShineSeo\Adapters\CategoryAdapter;
use SchilinskiAlexander\MoonShineSeo\Adapters\PageAdapter;
use SchilinskiAlexander\MoonShineSeo\Adapters\ProductAdapter;

return [
    /*
    | Name der Seite (Titel-Zusatz, Open Graph, Schema.org). null = app.name
    */
    'site_name' => null,

    /*
    | Trenner zwischen Seitentitel und Name der Seite.
    */
    'title_separator' => ' – ',

    /*
    | Standard-Beschreibung und -Bild (absolute URL oder Pfad unter public/).
    */
    'default_description' => null,
    'default_image' => null,

    /*
    | Anbindung an Models anderer Plugins. Adapter, deren Model nicht
    | installiert ist, werden ignoriert. Eigene Adapter implementieren
    | SchilinskiAlexander\MoonShineSeo\Contracts\SeoAdapter.
    */
    'adapters' => [
        ProductAdapter::class,
        CategoryAdapter::class,
        PageAdapter::class,
    ],

    /*
    | View-Variablen, in denen nach dem Model der aktuellen Seite gesucht wird.
    */
    'view_variables' => ['product', 'page', 'category'],

    /*
    | Routen, die nicht indexiert werden sollen (Muster wie bei Route::is()).
    */
    'noindex_routes' => [
        'shop.cart*',
        'shop.checkout*',
        'shop.order.*',
        'shop.account*',
        'invoices.*',
        'order-files.*',
    ],

    /*
    | robots.txt: Pfade, die gesperrt werden. Die Sitemap wird automatisch ergänzt.
    | Hinweis: Eine Datei public/robots.txt hat Vorrang vor dieser Route.
    */
    'robots_disallow' => [
        '/admin',
        '/warenkorb',
        '/kasse',
        '/mein-konto',
    ],

    /*
    | Nicht gefundene Adressen (404) protokollieren. Pfade, die auf eines der
    | Muster passen (Regex), werden ignoriert.
    */
    'log_not_found' => true,
    'not_found_ignore' => [
        '#\.php$#i',
        '#(^|/)\.#',
        '#\.(map|ico)$#i',
    ],

    /*
    | Sitemap zwischenspeichern (Sekunden, 0 = aus).
    */
    'sitemap_cache_seconds' => 3600,

    /*
    | /llms.txt: Übersicht für KI-Systeme (Kategorien, Seiten, Verweis auf die
    | Sitemap). Einleitung ist die default_description. Gleiche Cache-Dauer wie die Sitemap.
    */
    'llms_txt' => true,

    /*
    | Kurze Fakten für /llms.txt (Abschnitt „Fakten“), z. B. Lieferzeit oder Zahlarten.
    */
    'llms_facts' => [],

    /*
    | Zusätzliche Schema.org-Angaben zum Betreiber (Organization auf der Startseite),
    | z. B. legalName, logo, email, telephone, address, sameAs. Relative Pfade bei
    | „logo“ werden zu vollständigen Adressen.
    */
    'organization' => [],
];
