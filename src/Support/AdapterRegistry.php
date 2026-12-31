<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineSeo\Support;

use Illuminate\Database\Eloquent\Model;
use SchilinskiAlexander\MoonShineSeo\Contracts\SeoAdapter;

/**
 * Aktive Adapter laut Konfiguration (nur solche, deren Model installiert ist).
 */
final class AdapterRegistry
{
    /** @var list<SeoAdapter<Model>>|null */
    private ?array $adapters = null;

    /**
     * @return list<SeoAdapter<Model>>
     */
    public function all(): array
    {
        if ($this->adapters !== null) {
            return $this->adapters;
        }

        $adapters = [];

        foreach ((array) config('moonshine-seo.adapters', []) as $class) {
            if (! is_string($class) || ! class_exists($class)) {
                continue;
            }

            $adapter = app($class);

            if ($adapter instanceof SeoAdapter && class_exists($adapter->modelClass())) {
                $adapters[] = $adapter;
            }
        }

        return $this->adapters = $adapters;
    }

    /**
     * @return SeoAdapter<Model>|null
     */
    public function for(Model $model): ?SeoAdapter
    {
        foreach ($this->all() as $adapter) {
            if (is_a($model, $adapter->modelClass())) {
                return $adapter;
            }
        }

        return null;
    }
}
