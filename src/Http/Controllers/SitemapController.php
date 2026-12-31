<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineSeo\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use SchilinskiAlexander\MoonShineSeo\Models\SeoMeta;
use SchilinskiAlexander\MoonShineSeo\Support\AdapterRegistry;
use SchilinskiAlexander\MoonShineSeo\Support\SitemapEntry;

final class SitemapController
{
    public const string CACHE_KEY = 'moonshine-seo.sitemap';

    public function __invoke(AdapterRegistry $adapters): Response
    {
        $seconds = (int) config('moonshine-seo.sitemap_cache_seconds', 3600);
        $build = fn (): string => $this->build($adapters);
        $xml = $seconds > 0 ? Cache::remember(self::CACHE_KEY, $seconds, $build) : $build();

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    private function build(AdapterRegistry $adapters): string
    {
        /** @var array<string, SitemapEntry> $entries */
        $entries = [];
        $add = static function (SitemapEntry $entry) use (&$entries): void {
            $entries[$entry->loc] ??= $entry;
        };

        $add(new SitemapEntry(url('/')));

        // Gesamtliste nur, wenn der Shop sie nicht abgeschaltet hat (dann leitet sie nur um).
        if (Route::has('shop.index') && (bool) config('moonshine-shop.catalog_index', true)) {
            $add(new SitemapEntry(route('shop.index')));
        }

        // Auf „noindex“ gestellte Einträge gehören nicht in die Sitemap (widersprüchliches Signal).
        $noindex = SeoMeta::query()->where('noindex', true)->get(['seoable_type', 'seoable_id'])
            ->mapWithKeys(static fn (SeoMeta $meta): array => [$meta->seoable_type.':'.$meta->seoable_id => true])
            ->all();

        foreach ($adapters->all() as $adapter) {
            foreach ($adapter->sitemap() as $entry) {
                if ($entry->model !== null && isset($noindex[$entry->model->getMorphClass().':'.$entry->model->getKey()])) {
                    continue;
                }

                $add($entry);
            }
        }

        $lines = ['<?xml version="1.0" encoding="UTF-8"?>', '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'];

        foreach ($entries as $entry) {
            $lines[] = '  <url><loc>'.e($entry->loc).'</loc>'
                .($entry->lastmod !== null ? '<lastmod>'.$entry->lastmod->toAtomString().'</lastmod>' : '')
                .'</url>';
        }

        $lines[] = '</urlset>';

        return implode("\n", $lines)."\n";
    }
}
