<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineSeo\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Protokoll nicht gefundener Adressen (Grundlage für neue Weiterleitungen).
 *
 * @property int $id
 * @property string $path
 * @property int $hits
 * @property string|null $referer
 * @property Carbon|null $last_seen_at
 */
class NotFound extends Model
{
    protected $table = 'seo_not_found';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'hits' => 'integer',
            'last_seen_at' => 'datetime',
        ];
    }

    public static function record(string $path, ?string $referer): void
    {
        $path = Str::limit(Redirect::normalize($path), 250, '');

        $entry = self::query()->firstOrNew(['path' => $path]);
        $entry->hits = ($entry->hits ?? 0) + 1;
        $entry->last_seen_at = now();

        if ($referer !== null && $referer !== '') {
            $entry->referer = Str::limit($referer, 250, '');
        }

        $entry->save();
    }
}
