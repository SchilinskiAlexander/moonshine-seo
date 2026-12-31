<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineSeo\Contracts;

use Illuminate\Database\Eloquent\Model;
use SchilinskiAlexander\MoonShineSeo\Support\SitemapEntry;

/**
 * Verbindet ein Model (Produkt, Kategorie, Seite …) mit der SEO-Ausgabe:
 * Vorgaben für Titel/Beschreibung, Adresse, Bild, Schema.org und Sitemap.
 *
 * @template TModel of Model
 */
interface SeoAdapter
{
    /**
     * @return class-string<TModel>
     */
    public function modelClass(): string;

    /**
     * Bezeichnung im Admin (z. B. „Produkt“).
     */
    public function label(): string;

    /**
     * Spalte für die Suche im Admin.
     */
    public function searchColumn(): string;

    /**
     * @param  TModel  $model
     */
    public function title(Model $model): string;

    /**
     * @param  TModel  $model
     */
    public function description(Model $model): ?string;

    /**
     * @param  TModel  $model
     */
    public function url(Model $model): string;

    /**
     * @param  TModel  $model
     */
    public function image(Model $model): ?string;

    /**
     * Darf das Model in Suchmaschinen erscheinen (veröffentlicht, aktiv …)?
     *
     * @param  TModel  $model
     */
    public function isIndexable(Model $model): bool;

    /**
     * Strukturierte Daten (JSON-LD).
     *
     * @param  TModel  $model
     * @return list<array<string, mixed>>
     */
    public function schema(Model $model): array;

    /**
     * @return iterable<SitemapEntry>
     */
    public function sitemap(): iterable;
}
