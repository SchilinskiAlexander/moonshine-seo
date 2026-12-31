<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineSeo\MoonShine;

use Illuminate\Database\Eloquent\Model;
use MoonShine\Laravel\Fields\Relationships\MorphTo;
use MoonShine\Laravel\Pages\Crud\DetailPage;
use MoonShine\Laravel\Pages\Crud\IndexPage;
use MoonShine\Laravel\Resources\ModelResource;
use MoonShine\MenuManager\Attributes\Group;
use MoonShine\MenuManager\Attributes\Order;
use MoonShine\Support\Attributes\Icon;
use MoonShine\UI\Fields\Switcher;
use MoonShine\UI\Fields\Text;
use SchilinskiAlexander\MoonShineSeo\Models\SeoMeta;
use SchilinskiAlexander\MoonShineSeo\MoonShine\Pages\SeoMetaFormPage;
use SchilinskiAlexander\MoonShineSeo\Support\AdapterRegistry;
use SchilinskiAlexander\MoonShineTranslatable\Fields\Translatable;

/**
 * Eigene Meta-Angaben je Produkt, Kategorie oder Seite.
 *
 * @extends ModelResource<SeoMeta>
 */
#[Icon('document-magnifying-glass')]
#[Group('moonshine-seo::seo.admin.menu', 'magnifying-glass', translatable: true)]
#[Order(70)]
class SeoMetaResource extends ModelResource
{
    protected string $model = SeoMeta::class;

    protected bool $createInModal = true;

    protected bool $editInModal = true;

    protected string $column = 'title';

    /** @var list<string> */
    protected array $with = ['seoable'];

    public function getTitle(): string
    {
        return self::label('meta');
    }

    public static function label(string $key): string
    {
        return (string) __("moonshine-seo::seo.admin.{$key}");
    }

    protected function pages(): array
    {
        return [
            IndexPage::class,
            SeoMetaFormPage::class,
            DetailPage::class,
        ];
    }

    private function seoable(): MorphTo
    {
        $types = [];

        foreach (app(AdapterRegistry::class)->all() as $adapter) {
            $types[$adapter->modelClass()] = [$adapter->searchColumn(), $adapter->label()];
        }

        return MorphTo::make(self::label('item'), 'seoable', static fn (Model $item): string => self::itemLabel($item))->types($types);
    }

    /**
     * „Produkt: Demo_Winter“ (MoonShine zeigt MorphTo in Listen sonst als „Produkt(Demo_Winter)“).
     */
    private static function itemLabel(?Model $item): string
    {
        if ($item === null) {
            return '';
        }

        $adapter = app(AdapterRegistry::class)->for($item);

        return $adapter !== null ? $adapter->label().': '.$adapter->title($item) : (string) $item->getKey();
    }

    protected function indexFields(): iterable
    {
        return [
            Text::make(self::label('item'), 'seoable_type', static fn (Model $meta): string => self::itemLabel($meta->getRelationValue('seoable'))),
            Translatable::make(self::label('title'), 'title'),
            Switcher::make(self::label('noindex'), 'noindex'),
        ];
    }

    protected function formFields(): iterable
    {
        return [
            $this->seoable()->required(),
            Translatable::make(self::label('title'), 'title')->hint(self::label('title_hint')),
            Translatable::make(self::label('description'), 'description')->textarea()->hint(self::label('description_hint')),
            Text::make(self::label('image'), 'image')->hint(self::label('image_hint')),
            Switcher::make(self::label('noindex'), 'noindex'),
        ];
    }

    protected function detailFields(): iterable
    {
        return $this->indexFields();
    }
}
