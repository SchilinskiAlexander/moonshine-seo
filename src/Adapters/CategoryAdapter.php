<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineSeo\Adapters;

use Illuminate\Database\Eloquent\Model;
use SchilinskiAlexander\MoonShineSeo\Contracts\SeoAdapter;
use SchilinskiAlexander\MoonShineSeo\Support\SitemapEntry;
use SchilinskiAlexander\MoonShineSeo\Support\Text;
use SchilinskiAlexander\MoonShineShop\Models\Category;

/**
 * @implements SeoAdapter<Category>
 */
final class CategoryAdapter implements SeoAdapter
{
    public function modelClass(): string
    {
        return Category::class;
    }

    public function label(): string
    {
        return (string) __('moonshine-seo::seo.types.category');
    }

    public function searchColumn(): string
    {
        return 'name';
    }

    public function title(Model $model): string
    {
        return (string) $model->name;
    }

    public function description(Model $model): ?string
    {
        return Text::excerpt($model->description);
    }

    public function url(Model $model): string
    {
        return route('shop.category', ['path' => $model->path()]);
    }

    public function image(Model $model): ?string
    {
        $url = $model->getFirstMediaUrl('image');

        if ($url !== '') {
            return $url;
        }

        // Ohne eigenes Kategoriebild: Bild des ersten veröffentlichten Produkts (für Vorschauen beim Teilen und in KI-Antworten).
        $product = $model->products()
            ->published()
            ->whereHas('media', static fn ($query) => $query->where('collection_name', 'images'))
            ->orderBy('sort')
            ->orderByDesc('published_at')
            ->first();

        $media = $product?->getFirstMedia('images');

        if ($media === null) {
            return null;
        }

        return $media->hasGeneratedConversion('large') ? $media->getUrl('large') : $media->getUrl();
    }

    public function isIndexable(Model $model): bool
    {
        return $model->is_active;
    }

    public function schema(Model $model): array
    {
        return [];
    }

    public function sitemap(): iterable
    {
        foreach (Category::query()->active()->with('parent.parent.parent')->orderBy('id')->get() as $category) {
            yield SitemapEntry::forModel($this->url($category), $category);
        }
    }
}
