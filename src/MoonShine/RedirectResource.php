<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineSeo\MoonShine;

use MoonShine\Laravel\Pages\Crud\DetailPage;
use MoonShine\Laravel\Pages\Crud\IndexPage;
use MoonShine\Laravel\Resources\ModelResource;
use MoonShine\MenuManager\Attributes\Group;
use MoonShine\MenuManager\Attributes\Order;
use MoonShine\Support\Attributes\Icon;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Fields\Select;
use MoonShine\UI\Fields\Switcher;
use MoonShine\UI\Fields\Text;
use SchilinskiAlexander\MoonShineSeo\Models\Redirect;
use SchilinskiAlexander\MoonShineSeo\MoonShine\Pages\RedirectFormPage;

/**
 * @extends ModelResource<Redirect>
 */
#[Icon('arrow-uturn-right')]
#[Group('moonshine-seo::seo.admin.menu', 'magnifying-glass', translatable: true)]
#[Order(71)]
class RedirectResource extends ModelResource
{
    protected string $model = Redirect::class;

    protected bool $createInModal = true;

    protected bool $editInModal = true;

    protected string $column = 'from_path';

    public function getTitle(): string
    {
        return SeoMetaResource::label('redirects');
    }

    protected function pages(): array
    {
        return [
            IndexPage::class,
            RedirectFormPage::class,
            DetailPage::class,
        ];
    }

    protected function indexFields(): iterable
    {
        $t = SeoMetaResource::label(...);

        return [
            Text::make($t('from_path'), 'from_path'),
            Text::make($t('to'), 'to'),
            Number::make($t('status'), 'status'),
            Number::make($t('hits'), 'hits'),
            Date::make($t('last_hit_at'), 'last_hit_at')->format('d.m.Y H:i'),
            Switcher::make($t('is_active'), 'is_active')->updateOnPreview(),
        ];
    }

    protected function formFields(): iterable
    {
        $t = SeoMetaResource::label(...);

        return [
            Text::make($t('from_path'), 'from_path')->required()->hint($t('from_path_hint')),
            Text::make($t('to'), 'to')->hint($t('to_hint')),
            Select::make($t('status'), 'status')
                ->options(array_combine(
                    array_map('strval', Redirect::STATUSES),
                    array_map(static fn (int $status): string => $t("status_{$status}"), Redirect::STATUSES),
                ))
                ->default('301'),
            Switcher::make($t('is_active'), 'is_active')->default(true),
        ];
    }

    protected function detailFields(): iterable
    {
        return $this->indexFields();
    }

    protected function search(): array
    {
        return ['from_path', 'to'];
    }
}
