<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineSeo\Http\Controllers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use SchilinskiAlexander\MoonShineSeo\Models\SeoMeta;
use SchilinskiAlexander\MoonShineSeo\Support\AdapterRegistry;
use SchilinskiAlexander\MoonShineSeo\Support\SeoManager;
use SchilinskiAlexander\MoonShineTranslatable\Support\Locales;

/**
 * llms.txt: kurze Übersicht der Seite in Markdown für KI-Systeme
 * (Vorschlag llmstxt.org). Kategorien und Seiten mit Beschreibung,
 * Produkte über die Sitemap.
 */
final class LlmsController
{
    public const string CACHE_KEY = 'moonshine-seo.llms';

    public function __invoke(AdapterRegistry $adapters): Response
    {
        abort_unless((bool) config('moonshine-seo.llms_txt', true), 404);

        $seconds = (int) config('moonshine-seo.sitemap_cache_seconds', 3600);
        $build = fn (): string => $this->build($adapters);
        $text = $seconds > 0 ? Cache::remember(self::CACHE_KEY, $seconds, $build) : $build();

        return response($text, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    private function build(AdapterRegistry $adapters): string
    {
        // Die Datei ist je Domain einmalig, daher immer in der Hauptsprache.
        $t = static fn (string $key): string => (string) __('moonshine-seo::seo.llms.'.$key, [], Locales::default());
        $lines = ['# '.SeoManager::siteName(), ''];

        $intro = trim((string) config('moonshine-seo.default_description'));

        if ($intro !== '') {
            $lines[] = '> '.$intro;
            $lines[] = '';
        }

        $facts = array_filter((array) config('moonshine-seo.llms_facts', []), static fn (mixed $fact): bool => is_string($fact) && trim($fact) !== '');

        if ($facts !== []) {
            $lines = [...$lines, '## '.$t('facts'), '', ...array_map(static fn (string $fact): string => '- '.trim($fact), array_values($facts)), ''];
        }

        foreach ([
            'SchilinskiAlexander\MoonShineShop\Models\Category' => $t('categories'),
            'SchilinskiAlexander\MoonShinePages\Models\Page' => $t('pages'),
        ] as $class => $heading) {
            $items = $this->items($adapters, $class);

            if ($items !== []) {
                $lines = [...$lines, '## '.$heading, '', ...$items, ''];
            }
        }

        $lines = [...$lines, '## '.$t('more'), '', '- ['.$t('sitemap').']('.route('seo.sitemap').')'];

        foreach (['contact.show' => $t('contact'), 'legal.imprint' => $t('imprint'), 'legal.privacy' => $t('privacy'), 'legal.terms' => $t('terms')] as $route => $label) {
            if (app('router')->has($route)) {
                $lines[] = '- ['.$label.']('.route($route).')';
            }
        }

        return implode("\n", $lines)."\n";
    }

    /**
     * @param  class-string  $class
     * @return list<string>
     */
    private function items(AdapterRegistry $adapters, string $class): array
    {
        if (! class_exists($class)) {
            return [];
        }

        /** @var Model $prototype */
        $prototype = new $class;
        $adapter = $adapters->for($prototype);

        if ($adapter === null) {
            return [];
        }

        $items = [];

        // Oberste Ebene nach Reihenfolge, Unterebenen direkt unter ihrem Elternteil.
        $models = $class::query()->with('parent')->orderBy('sort')->orderBy('id')->get();
        $models = $models->whereNull('parent_id')
            ->flatMap(static fn (Model $root) => [$root, ...$models->where('parent_id', $root->getKey())->all()])
            ->merge($models->whereNotNull('parent_id')->filter(static fn (Model $model) => $models->doesntContain('id', $model->getAttribute('parent_id'))))
            ->unique('id');

        foreach ($models as $model) {
            /** @var Model $model */
            if (! $adapter->isIndexable($model)) {
                continue;
            }

            $meta = SeoMeta::for($model);
            $description = trim((string) $meta?->description) ?: $adapter->description($model);
            // Unterkategorien/-seiten mit Elternteil, damit gleiche Namen unterscheidbar bleiben.
            $parent = $model->getRelationValue('parent');
            $title = $adapter->title($model);
            $parentTitle = $parent instanceof Model ? $adapter->title($parent) : '';

            if ($parentTitle !== '' && ! str_contains($title, $parentTitle)) {
                $title = $parentTitle.' › '.$title;
            }

            $title = str_replace(['[', ']'], '', $title);

            $items[] = '- ['.$title.']('.$adapter->url($model).')'.(filled($description) ? ': '.$description : '');
        }

        return $items;
    }
}
