<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineSeo\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Spatie\Translatable\HasTranslations;

/**
 * Eigene Meta-Angaben zu einem Model. Leere Felder werden automatisch befüllt.
 *
 * @property int $id
 * @property string $seoable_type
 * @property int $seoable_id
 * @property string|null $title
 * @property string|null $description
 * @property bool $noindex
 * @property string|null $image
 */
class SeoMeta extends Model
{
    use HasTranslations;

    protected $table = 'seo_meta';

    protected $guarded = ['id'];

    /** @var list<string> */
    public array $translatable = ['title', 'description'];

    protected function casts(): array
    {
        return [
            'noindex' => 'boolean',
        ];
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function seoable(): MorphTo
    {
        return $this->morphTo();
    }

    public static function for(Model $model): ?self
    {
        return self::query()
            ->where('seoable_type', $model->getMorphClass())
            ->where('seoable_id', $model->getKey())
            ->first();
    }
}
