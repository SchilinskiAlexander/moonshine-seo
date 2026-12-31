<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineSeo\MoonShine\Pages;

use Illuminate\Validation\Rule;
use MoonShine\Contracts\Core\TypeCasts\DataWrapperContract;
use MoonShine\Laravel\Pages\Crud\FormPage;
use SchilinskiAlexander\MoonShineSeo\Models\SeoMeta;
use SchilinskiAlexander\MoonShineSeo\MoonShine\SeoMetaResource;
use SchilinskiAlexander\MoonShineSeo\Support\AdapterRegistry;
use SchilinskiAlexander\MoonShineTranslatable\Support\Locales;

/**
 * Felder kommen aus `SeoMetaResource::formFields()`, hier nur die Validierung.
 *
 * @extends FormPage<SeoMetaResource, SeoMeta>
 */
class SeoMetaFormPage extends FormPage
{
    protected function rules(DataWrapperContract $item): array
    {
        $types = array_map(
            static fn ($adapter): string => $adapter->modelClass(),
            app(AdapterRegistry::class)->all(),
        );

        return [
            'seoable_type' => ['required', 'string', Rule::in($types)],
            'seoable_id' => ['required', 'integer'],
            ...Locales::rules('title', ['nullable', 'string', 'max:70']),
            ...Locales::rules('description', ['nullable', 'string', 'max:300']),
            'image' => ['nullable', 'string', 'max:255'],
        ];
    }
}
