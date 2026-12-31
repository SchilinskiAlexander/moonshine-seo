<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineSeo\MoonShine;

use MoonShine\Laravel\Resources\ModelResource;
use MoonShine\MenuManager\Attributes\Group;
use MoonShine\MenuManager\Attributes\Order;
use MoonShine\Support\Attributes\Icon;
use MoonShine\Support\Enums\Action;
use MoonShine\Support\ListOf;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Fields\Text;
use SchilinskiAlexander\MoonShineSeo\Models\NotFound;

/**
 * Protokoll nicht gefundener Adressen (nur ansehen und löschen).
 *
 * @extends ModelResource<NotFound>
 */
#[Icon('exclamation-triangle')]
#[Group('moonshine-seo::seo.admin.menu', 'magnifying-glass', translatable: true)]
#[Order(72)]
class NotFoundResource extends ModelResource
{
    protected string $model = NotFound::class;

    protected bool $detailInModal = true;

    protected string $column = 'path';

    protected string $sortColumn = 'hits';

    public function getTitle(): string
    {
        return SeoMetaResource::label('not_found');
    }

    protected function activeActions(): ListOf
    {
        return new ListOf(Action::class, [Action::VIEW, Action::DELETE, Action::MASS_DELETE]);
    }

    protected function indexFields(): iterable
    {
        $t = SeoMetaResource::label(...);

        return [
            // Mit führendem Schrägstrich; die Startseite steht sonst als leerer Pfad da.
            Text::make($t('path'), 'path', static fn (NotFound $item): string => '/'.ltrim((string) $item->path, '/')),
            Number::make($t('hits'), 'hits')->sortable(),
            Text::make($t('referer'), 'referer'),
            Date::make($t('last_seen_at'), 'last_seen_at')->format('d.m.Y H:i')->sortable(),
        ];
    }

    protected function detailFields(): iterable
    {
        return $this->indexFields();
    }

    protected function search(): array
    {
        return ['path', 'referer'];
    }
}
