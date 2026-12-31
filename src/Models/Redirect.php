<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineSeo\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Weiterleitung von einem alten Pfad auf eine neue Adresse.
 *
 * @property int $id
 * @property string $from_path
 * @property string $to
 * @property int $status
 * @property bool $is_active
 * @property int $hits
 * @property Carbon|null $last_hit_at
 */
class Redirect extends Model
{
    public const array STATUSES = [301, 302, 410];

    protected $table = 'seo_redirects';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => 'integer',
            'is_active' => 'boolean',
            'hits' => 'integer',
            'last_hit_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(static function (Redirect $redirect): void {
            $redirect->from_path = self::normalize($redirect->from_path);
            $redirect->to = trim($redirect->to);
        });
    }

    /**
     * Pfad vergleichbar machen: ohne Domain, Query, führende/abschließende
     * Schrägstriche; URL-kodierte Zeichen dekodiert.
     */
    public static function normalize(string $path): string
    {
        $path = (string) (parse_url(trim($path), PHP_URL_PATH) ?? '');

        return trim(rawurldecode($path), '/');
    }

    public static function findForPath(string $path): ?self
    {
        return self::query()
            ->where('is_active', true)
            ->where('from_path', self::normalize($path))
            ->first();
    }

    /**
     * Ziel als absolute URL (interne Pfade relativ zur Seite).
     */
    public function targetUrl(): string
    {
        return preg_match('#^https?://#i', $this->to) === 1 ? $this->to : url($this->to);
    }
}
