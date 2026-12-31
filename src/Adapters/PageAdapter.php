<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineSeo\Adapters;

use Illuminate\Database\Eloquent\Model;
use SchilinskiAlexander\MoonShinePages\Models\Page;
use SchilinskiAlexander\MoonShineSeo\Contracts\SeoAdapter;
use SchilinskiAlexander\MoonShineSeo\Support\SitemapEntry;
use SchilinskiAlexander\MoonShineSeo\Support\Text;

/**
 * @implements SeoAdapter<Page>
 */
final class PageAdapter implements SeoAdapter
{
    public function modelClass(): string
    {
        return Page::class;
    }

    public function label(): string
    {
        return (string) __('moonshine-seo::seo.types.page');
    }

    public function searchColumn(): string
    {
        return 'title';
    }

    public function title(Model $model): string
    {
        return (string) $model->title;
    }

    public function description(Model $model): ?string
    {
        return Text::excerpt($model->content);
    }

    public function url(Model $model): string
    {
        return $model->url();
    }

    public function image(Model $model): ?string
    {
        return null;
    }

    public function isIndexable(Model $model): bool
    {
        return $model->is_published;
    }

    public function schema(Model $model): array
    {
        return [];
    }

    public function sitemap(): iterable
    {
        foreach (Page::query()->published()->with('parent.parent.parent')->orderBy('sort')->orderBy('id')->get() as $page) {
            yield SitemapEntry::forModel($this->url($page), $page);
        }
    }
}
