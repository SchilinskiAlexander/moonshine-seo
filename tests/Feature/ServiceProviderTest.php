<?php

declare(strict_types=1);

it('lädt die Paket-Konfiguration', function (): void {
    expect(config('moonshine-seo'))->toBeArray();
});

it('lädt die deutschen Übersetzungen', function (): void {
    expect(__('moonshine-seo::messages.title'))->toBe('SEO');
});
