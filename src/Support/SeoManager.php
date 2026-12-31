<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineSeo\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use SchilinskiAlexander\MoonShineSeo\Contracts\SeoAdapter;
use SchilinskiAlexander\MoonShineSeo\Models\SeoMeta;

/**
 * Ermittelt die SEO-Angaben einer Seite aus den View-Daten.
 */
final readonly class SeoManager
{
    public function __construct(
        private AdapterRegistry $adapters,
        private Request $request,
    ) {}

    /**
     * @param  array<string, mixed>  $viewData  Daten der aktuellen View (z. B. get_defined_vars())
     * @param  string  $fallbackTitle  Titel aus @section('title'), wenn kein Model erkannt wird
     */
    public function resolve(array $viewData, string $fallbackTitle = ''): SeoData
    {
        [$model, $adapter] = $this->detect($viewData);
        $meta = $model !== null ? SeoMeta::for($model) : null;
        $siteName = self::siteName();
        $isHome = $this->request->route() !== null
            && ($this->request->routeIs('pages.home') || $this->request->path() === '/');

        $customTitle = trim((string) $meta?->title);
        $baseTitle = $model !== null && $adapter !== null ? $adapter->title($model) : trim($fallbackTitle);

        $title = match (true) {
            $customTitle !== '' => $customTitle,
            $isHome || $baseTitle === '' => $siteName,
            default => $baseTitle.config('moonshine-seo.title_separator', ' – ').$siteName,
        };

        $description = trim((string) $meta?->description);
        $description = $description !== ''
            ? $description
            : ($model !== null && $adapter !== null ? $adapter->description($model) : null) ?? self::configString('default_description');

        $image = filled($meta?->image) ? (string) $meta->image : null;
        $image ??= $model !== null && $adapter !== null ? $adapter->image($model) : null;
        $image ??= self::configString('default_image');

        $noindex = (bool) $meta?->noindex
            || ($model !== null && $adapter !== null && ! $adapter->isIndexable($model))
            || $this->isNoindexRoute();

        $schema = $model !== null && $adapter !== null ? $adapter->schema($model) : [];

        if ($isHome) {
            $schema = [...$schema, ...$this->homeSchema($siteName)];
        }

        return new SeoData(
            title: $title,
            description: $description,
            canonical: $this->canonical($model, $adapter, $isHome),
            robots: $noindex ? 'noindex, follow' : 'index, follow',
            image: $image !== null ? self::absolute($image) : null,
            ogType: in_array('Product', array_column($schema, '@type'), true) ? 'product' : 'website',
            siteName: $siteName,
            locale: self::ogLocale(app()->getLocale()),
            schema: $schema,
        );
    }

    public static function siteName(): string
    {
        return self::configString('site_name') ?? (string) config('app.name');
    }

    /**
     * @param  array<string, mixed>  $viewData
     * @return array{0: Model|null, 1: SeoAdapter<Model>|null}
     */
    private function detect(array $viewData): array
    {
        foreach ((array) config('moonshine-seo.view_variables', []) as $variable) {
            $value = $viewData[(string) $variable] ?? null;

            if ($value instanceof Model && ($adapter = $this->adapters->for($value)) !== null) {
                return [$value, $adapter];
            }
        }

        return [null, null];
    }

    /**
     * @param  SeoAdapter<Model>|null  $adapter
     */
    private function canonical(?Model $model, ?SeoAdapter $adapter, bool $isHome): string
    {
        $url = match (true) {
            $isHome => url('/'),
            $model !== null && $adapter !== null => $adapter->url($model),
            default => $this->request->url(),
        };

        // Seitenzahlen bleiben Teil der Adresse, Sortierung/Filter nicht.
        $page = (int) $this->request->query('page', '1');

        return $page > 1 ? $url.'?page='.$page : $url;
    }

    private function isNoindexRoute(): bool
    {
        $patterns = array_values(array_filter((array) config('moonshine-seo.noindex_routes', []), 'is_string'));

        return $patterns !== [] && $this->request->route() !== null && $this->request->routeIs(...$patterns);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function homeSchema(string $siteName): array
    {
        $organization = (array) config('moonshine-seo.organization', []);

        if (is_string($organization['logo'] ?? null) && $organization['logo'] !== '') {
            $organization['logo'] = self::absolute($organization['logo']);
        }

        return [
            [
                '@context' => 'https://schema.org',
                '@type' => 'WebSite',
                '@id' => url('/').'#website',
                'name' => $siteName,
                'url' => url('/'),
                'inLanguage' => str_replace('_', '-', app()->getLocale()),
                'publisher' => ['@id' => self::organizationId()],
            ],
            [
                '@context' => 'https://schema.org',
                '@type' => 'Organization',
                '@id' => self::organizationId(),
                'name' => $siteName,
                'url' => url('/'),
                ...array_filter($organization, static fn (mixed $value): bool => filled($value)),
            ],
        ];
    }

    /**
     * Kennung des Betreibers in Schema.org, für Verweise aus anderen Angaben (z. B. Verkäufer).
     */
    public static function organizationId(): string
    {
        return url('/').'#organization';
    }

    private static function configString(string $key): ?string
    {
        $value = config("moonshine-seo.{$key}");

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    private static function absolute(string $url): string
    {
        return preg_match('#^https?://#i', $url) === 1 ? $url : url($url);
    }

    private static function ogLocale(string $locale): string
    {
        return strlen($locale) === 2 ? strtolower($locale).'_'.strtoupper($locale) : str_replace('-', '_', $locale);
    }
}
