<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineSeo\Support;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

final readonly class SitemapEntry
{
    public function __construct(
        public string $loc,
        public ?CarbonInterface $lastmod = null,
        public ?Model $model = null,
    ) {}

    /**
     * Eintrag mit dem Änderungsdatum des Models (`updated_at`).
     */
    public static function forModel(string $loc, Model $model): self
    {
        $updated = $model->getAttribute($model->getUpdatedAtColumn() ?? 'updated_at');

        return new self($loc, $updated instanceof CarbonInterface ? $updated : null, $model);
    }
}
