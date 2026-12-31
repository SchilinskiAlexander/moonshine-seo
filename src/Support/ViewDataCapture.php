<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineSeo\Support;

/**
 * Merkt sich die Daten der ersten gerenderten View einer Anfrage, also die
 * vom Controller übergebenen Daten. Variablen aus Schleifen (z. B. `$product`
 * in einer Produktliste) landen so nicht in der SEO-Erkennung.
 */
final class ViewDataCapture
{
    /** @var array<string, mixed>|null */
    private ?array $data = null;

    /**
     * @param  array<string, mixed>  $data
     */
    public function remember(array $data): void
    {
        $this->data ??= $data;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function data(): ?array
    {
        return $this->data;
    }
}
