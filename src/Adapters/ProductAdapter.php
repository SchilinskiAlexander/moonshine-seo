<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineSeo\Adapters;

use Illuminate\Database\Eloquent\Model;
use SchilinskiAlexander\MoonShineSeo\Contracts\SeoAdapter;
use SchilinskiAlexander\MoonShineSeo\Support\SitemapEntry;
use SchilinskiAlexander\MoonShineSeo\Support\Text;
use SchilinskiAlexander\MoonShineShop\Models\Product;

/**
 * @implements SeoAdapter<Product>
 */
final class ProductAdapter implements SeoAdapter
{
    public function modelClass(): string
    {
        return Product::class;
    }

    public function label(): string
    {
        return (string) __('moonshine-seo::seo.types.product');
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
        return Text::excerpt($model->short_description) ?? Text::excerpt($model->description);
    }

    public function url(Model $model): string
    {
        return route('shop.product', ['slug' => $model->slug]);
    }

    public function image(Model $model): ?string
    {
        $url = $model->getFirstMediaUrl('images');

        return $url !== '' ? $url : null;
    }

    public function isIndexable(Model $model): bool
    {
        return $model->isPublished();
    }

    public function schema(Model $model): array
    {
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $this->title($model),
            'url' => $this->url($model),
            'offers' => [
                '@type' => 'Offer',
                'url' => $this->url($model),
                'price' => number_format($model->displayPrice() / 100, 2, '.', ''),
                'priceCurrency' => (string) config('moonshine-shop.currency', 'EUR'),
                'availability' => 'https://schema.org/InStock',
            ],
        ];

        if (($description = $this->description($model)) !== null) {
            $schema['description'] = $description;
        }

        if (filled($model->sku)) {
            $schema['sku'] = $model->sku;
        }

        if (($image = $this->image($model)) !== null) {
            $schema['image'] = $image;
        }

        if ($model->rating_count > 0) {
            $schema['aggregateRating'] = [
                '@type' => 'AggregateRating',
                'ratingValue' => round($model->rating_avg, 1),
                'reviewCount' => $model->rating_count,
            ];
        }

        return [$schema];
    }

    public function sitemap(): iterable
    {
        $query = Product::query()->published()->orderBy('id');

        // Einzeldesigns mit Design-Set leiten per 301 auf das Set um und gehören nicht in die Sitemap.
        if ((bool) config('moonshine-shop.prefer_design_sets', false)) {
            $query->withoutSetSingles();
        }

        foreach ($query->lazy() as $product) {
            yield SitemapEntry::forModel($this->url($product), $product);
        }
    }
}
