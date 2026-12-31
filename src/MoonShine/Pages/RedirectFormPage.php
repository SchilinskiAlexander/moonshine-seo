<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineSeo\MoonShine\Pages;

use Illuminate\Validation\Rule;
use MoonShine\Contracts\Core\TypeCasts\DataWrapperContract;
use MoonShine\Laravel\Pages\Crud\FormPage;
use SchilinskiAlexander\MoonShineSeo\Models\Redirect;
use SchilinskiAlexander\MoonShineSeo\MoonShine\RedirectResource;

/**
 * Felder kommen aus `RedirectResource::formFields()`, hier nur die Validierung.
 *
 * @extends FormPage<RedirectResource, Redirect>
 */
class RedirectFormPage extends FormPage
{
    protected function rules(DataWrapperContract $item): array
    {
        return [
            'from_path' => ['required', 'string', 'max:255'],
            'to' => ['required_unless:status,410', 'nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(Redirect::STATUSES)],
        ];
    }
}
