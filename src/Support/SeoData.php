<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineSeo\Support;

/**
 * Alles, was im <head> einer Seite ausgegeben wird.
 */
final readonly class SeoData
{
    /**
     * @param  list<array<string, mixed>>  $schema
     */
    public function __construct(
        public string $title,
        public ?string $description,
        public string $canonical,
        public string $robots,
        public ?string $image,
        public string $ogType,
        public string $siteName,
        public string $locale,
        public array $schema = [],
    ) {}

    public function isIndexable(): bool
    {
        return str_starts_with($this->robots, 'index');
    }
}
