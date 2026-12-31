<?php

declare(strict_types=1);

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use SchilinskiAlexander\MoonShinePages\Models\Page;
use SchilinskiAlexander\MoonShineSeo\Models\NotFound;
use SchilinskiAlexander\MoonShineSeo\Models\Redirect;
use SchilinskiAlexander\MoonShineSeo\Models\SeoMeta;
use SchilinskiAlexander\MoonShineSeo\Support\SeoData;
use SchilinskiAlexander\MoonShineSeo\Support\SeoManager;
use SchilinskiAlexander\MoonShineShop\Enums\ProductStatus;
use SchilinskiAlexander\MoonShineShop\Models\Category;
use SchilinskiAlexander\MoonShineShop\Models\Product;

function seoFor(array $data, string $fallback = ''): SeoData
{
    return app(SeoManager::class)->resolve($data, $fallback);
}

function headHtml(array $data = []): string
{
    return view('moonshine-seo::head', $data)->render();
}

it('erzeugt Titel, Beschreibung und Canonical eines Produkts automatisch', function (): void {
    $product = Product::factory()->create([
        'name' => ['de' => 'Demo Snowflake'],
        'slug' => ['de' => 'demo_snowflake'],
        'short_description' => ['de' => "**Winterliches** Design für deinen Verein.\n\nMit <em>Schneeflocken</em>."],
        'price' => 2990,
        'status' => ProductStatus::Published,
    ]);

    $seo = seoFor(['product' => $product]);

    expect($seo->title)->toBe('Demo Snowflake – Demo-Shop')
        ->and($seo->description)->toBe('Winterliches Design für deinen Verein. Mit Schneeflocken.')
        ->and($seo->canonical)->toBe(route('shop.product', ['slug' => 'demo_snowflake']))
        ->and($seo->robots)->toBe('index, follow')
        ->and($seo->ogType)->toBe('product')
        ->and($seo->schema[0]['@type'])->toBe('Product')
        ->and($seo->schema[0]['offers']['price'])->toBe('29.90')
        ->and($seo->schema[0]['offers']['priceCurrency'])->toBe('EUR');
});

it('nutzt eigene Meta-Angaben und noindex', function (): void {
    $product = Product::factory()->create(['name' => ['de' => 'Demo Snowflake'], 'status' => ProductStatus::Published]);
    SeoMeta::query()->create([
        'seoable_type' => $product->getMorphClass(),
        'seoable_id' => $product->id,
        'title' => ['de' => 'Winter-Design für Vereine kaufen'],
        'description' => ['de' => 'Eigene Beschreibung.'],
        'noindex' => true,
    ]);

    $seo = seoFor(['product' => $product]);

    expect($seo->title)->toBe('Winter-Design für Vereine kaufen')
        ->and($seo->description)->toBe('Eigene Beschreibung.')
        ->and($seo->robots)->toBe('noindex, follow');
});

it('indexiert unveröffentlichte Produkte und inaktive Kategorien nicht', function (): void {
    $draft = Product::factory()->create(['status' => ProductStatus::Draft]);
    $category = Category::factory()->create(['is_active' => false]);

    expect(seoFor(['product' => $draft])->robots)->toBe('noindex, follow')
        ->and(seoFor(['category' => $category])->robots)->toBe('noindex, follow');
});

it('nutzt den Abschnittstitel, wenn kein Model erkannt wird', function (): void {
    expect(seoFor([], 'Warenkorb')->title)->toBe('Warenkorb – Demo-Shop')
        ->and(seoFor([])->title)->toBe('Demo-Shop');
});

it('setzt noindex für Warenkorb, Kasse und Konto', function (): void {
    Route::middleware('web')->get('test-warenkorb', static fn (): string => headHtml(['fallbackTitle' => 'Warenkorb']))->name('shop.cart.test');

    $this->get('/test-warenkorb')->assertSee('<meta name="robots" content="noindex, follow">', false);
});

it('gibt Startseite mit Seitenname, WebSite-Schema und Canonical / aus', function (): void {
    $home = Page::factory()->create(['title' => ['de' => 'Startseite'], 'content' => ['de' => 'Designs für deine Homepage.'], 'is_home' => true]);
    config(['moonshine-pages.layout' => 'seo-test::layout']);
    view()->addNamespace('seo-test', __DIR__.'/../views');

    $this->get('/')
        ->assertOk()
        ->assertSee('<title>Demo-Shop</title>', false)
        ->assertSee('<meta name="description" content="Designs für deine Homepage.">', false)
        ->assertSee('<link rel="canonical" href="'.url('/').'">', false)
        ->assertSee('"@type":"WebSite"', false);

    expect($home->is_home)->toBeTrue();
});

it('maskiert Daten im JSON-LD gegen Skript-Injektion', function (): void {
    $product = Product::factory()->create(['name' => ['de' => 'Böse</script><script>alert(1)</script>'], 'status' => ProductStatus::Published]);

    $html = headHtml(['product' => $product]);

    expect($html)->not->toContain('</script><script>alert(1)')
        ->and($html)->toContain('</script>');
});

it('erstellt eine Sitemap mit Startseite, Produkten, Kategorien und Seiten', function (): void {
    $product = Product::factory()->create(['slug' => ['de' => 'demo_snowflake'], 'status' => ProductStatus::Published]);
    Product::factory()->create(['slug' => ['de' => 'entwurf'], 'status' => ProductStatus::Draft]);
    $category = Category::factory()->create(['slug' => ['de' => 'cms-classic'], 'is_active' => true]);
    Page::factory()->create(['title' => ['de' => 'Analoge Uhr']]);
    Page::factory()->draft()->create(['title' => ['de' => 'Geheim']]);

    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->assertSee('<loc>'.url('/').'</loc>', false)
        ->assertSee('<loc>'.route('shop.product', ['slug' => 'demo_snowflake']).'</loc>', false)
        ->assertSee('<loc>'.route('shop.category', ['path' => $category->path()]).'</loc>', false)
        ->assertSee('<loc>'.url('analoge-uhr').'</loc>', false)
        ->assertDontSee('entwurf')
        ->assertDontSee('geheim');

    expect($product->exists)->toBeTrue();
});

it('lässt auf noindex gestellte Produkte aus der Sitemap weg', function (): void {
    $hidden = Product::factory()->create(['slug' => ['de' => 'versteckt'], 'status' => ProductStatus::Published]);
    Product::factory()->create(['slug' => ['de' => 'sichtbar'], 'status' => ProductStatus::Published]);
    SeoMeta::query()->create(['seoable_type' => $hidden->getMorphClass(), 'seoable_id' => $hidden->id, 'noindex' => true]);

    $this->get('/sitemap.xml')->assertOk()->assertSee('sichtbar')->assertDontSee('versteckt');
});

it('ergänzt Betreiberangaben auf der Startseite und Fakten in der llms.txt', function (): void {
    Page::factory()->create(['title' => ['de' => 'Startseite'], 'is_home' => true]);
    view()->addNamespace('seo-test', __DIR__.'/../views');
    config([
        'moonshine-pages.layout' => 'seo-test::layout',
        'moonshine-seo.organization' => ['legalName' => 'Beispiel UG', 'logo' => 'images/logo.png', 'sameAs' => []],
        'moonshine-seo.llms_facts' => ['Lieferung als Download.'],
    ]);

    $this->get('/')
        ->assertSee('"legalName":"Beispiel UG"', false)
        ->assertSee('"logo":"'.url('images/logo.png').'"', false)
        ->assertDontSee('sameAs');

    $this->get('/llms.txt')->assertSee('## Fakten', false)->assertSee('- Lieferung als Download.', false);
});

it('liefert eine llms.txt mit Kategorien, Seiten und eigener Beschreibung', function (): void {
    config(['moonshine-seo.default_description' => 'Homepage-Designs für Vereine.']);

    $parent = Category::factory()->create(['name' => ['de' => 'CMS Classic'], 'slug' => ['de' => 'cms-classic'], 'is_active' => true]);
    $child = Category::factory()->create(['name' => ['de' => 'Zum Ostern'], 'slug' => ['de' => 'ostern'], 'parent_id' => $parent->id, 'is_active' => true]);
    Category::factory()->create(['name' => ['de' => 'Versteckt'], 'is_active' => false]);
    $page = Page::factory()->create(['title' => ['de' => 'Analoge Uhr']]);
    SeoMeta::query()->create([
        'seoable_type' => $page->getMorphClass(),
        'seoable_id' => $page->id,
        'description' => ['de' => 'Kostenlose Uhren zum Einbinden.'],
    ]);

    $this->get('/llms.txt')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertSee('# Demo-Shop', false)
        ->assertSee('> Homepage-Designs für Vereine.', false)
        ->assertSee('- [CMS Classic › Zum Ostern]('.route('shop.category', ['path' => $child->path()]).')', false)
        ->assertSee('- [Analoge Uhr]('.url('analoge-uhr').'): Kostenlose Uhren zum Einbinden.', false)
        ->assertSee('[Sitemap mit allen Produkten]('.route('seo.sitemap').')', false)
        ->assertDontSee('Versteckt');
});

it('nimmt für Kategorien ohne Bild das Bild des ersten Produkts', function (): void {
    $category = Category::factory()->create(['is_active' => true]);
    $product = Product::factory()->create(['status' => ProductStatus::Published]);
    $product->categories()->attach($category);
    $product->addMedia(UploadedFile::fake()->image('design.jpg'))->toMediaCollection('images');

    expect(seoFor(['category' => $category])->image)->toContain('design');
});

it('lässt Einzeldesigns mit Design-Set aus der Sitemap weg (leiten auf das Set um)', function (): void {
    config(['moonshine-shop.prefer_design_sets' => true]);

    $single = Product::factory()->create(['slug' => ['de' => 'demo-einzeln'], 'status' => ProductStatus::Published]);
    $set = Product::factory()->create(['slug' => ['de' => 'demo-einzeln-set'], 'type' => 'bundle', 'status' => ProductStatus::Published]);
    $set->bundleItems()->create(['product_id' => $single->id, 'is_optional' => false, 'min_quantity' => 1, 'max_quantity' => 1]);
    Product::factory()->create(['slug' => ['de' => 'demo-ohne-set'], 'status' => ProductStatus::Published]);

    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertSee('<loc>'.route('shop.product', ['slug' => 'demo-einzeln-set']).'</loc>', false)
        ->assertSee('<loc>'.route('shop.product', ['slug' => 'demo-ohne-set']).'</loc>', false)
        ->assertDontSee('<loc>'.route('shop.product', ['slug' => 'demo-einzeln']).'</loc>', false);
});

it('sperrt außerhalb der Produktion alles in robots.txt', function (): void {
    $this->get('/robots.txt')
        ->assertOk()
        ->assertSee("Disallow: /\n", false)
        ->assertSee('Sitemap: '.route('seo.sitemap'), false);
});

it('listet in Produktion die gesperrten Pfade in robots.txt', function (): void {
    app()->detectEnvironment(static fn (): string => 'production');

    $this->get('/robots.txt')
        ->assertSee('Disallow: /admin', false)
        ->assertSee('Disallow: /kasse', false)
        ->assertDontSee("Disallow: /\n", false);
});

it('leitet alte Pfade per 301 weiter und zählt die Aufrufe', function (): void {
    Redirect::query()->create(['from_path' => 'https://demo-shop.test/produkt/demo_snowflake/', 'to' => '/alle-produkte']);

    expect(Redirect::query()->sole()->from_path)->toBe('produkt/demo_snowflake');

    $this->get('/produkt/demo_snowflake/?ref=alt')
        ->assertStatus(301)
        ->assertRedirect(url('/alle-produkte').'?ref=alt');

    expect(Redirect::query()->sole()->hits)->toBe(1);
});

it('liefert 410 für entfernte Inhalte und ignoriert inaktive Weiterleitungen', function (): void {
    Redirect::query()->create(['from_path' => 'wp-content/uploads/free-download/alt.zip', 'to' => '', 'status' => 410]);
    Redirect::query()->create(['from_path' => 'inaktiv', 'to' => '/', 'is_active' => false]);

    $this->get('/wp-content/uploads/free-download/alt.zip')->assertStatus(410);
    $this->get('/inaktiv')->assertNotFound();
});

it('greift nicht bei vorhandenen Seiten', function (): void {
    Page::factory()->create(['title' => ['de' => 'Kontakt']]);
    Redirect::query()->create(['from_path' => 'kontakt', 'to' => '/anderswo']);

    $this->get('/kontakt')->assertOk();
});

it('protokolliert 404 mit Aufrufen und Herkunft, ignoriert Scanner', function (): void {
    $this->get('/alte-seite', ['referer' => 'https://suche.example.test/'])->assertNotFound();
    $this->get('/alte-seite')->assertNotFound();
    $this->get('/wp-login.php')->assertNotFound();
    $this->get('/.env')->assertNotFound();
    $this->get('/admin/gibt-es-nicht')->assertNotFound();

    $entry = NotFound::query()->sole();

    expect($entry->path)->toBe('alte-seite')
        ->and($entry->hits)->toBe(2)
        ->and($entry->referer)->toBe('https://suche.example.test/');
});

it('übernimmt keine Schleifenvariablen einer Liste als Seiten-Model', function (): void {
    view()->addNamespace('seo-test', __DIR__.'/../views');
    Product::factory()->create(['name' => ['de' => 'Demo Snowflake'], 'status' => ProductStatus::Published]);
    Route::middleware('web')->get('test-liste', static fn () => view('seo-test::liste', ['products' => Product::query()->get()]));

    $this->get('/test-liste')
        ->assertOk()
        ->assertSee('<title>Alle Produkte – Demo-Shop</title>', false)
        ->assertSee('<link rel="canonical" href="'.url('test-liste').'">', false)
        ->assertDontSee('"@type":"Product"', false);
});
