<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineSeo\Http\Controllers;

use Illuminate\Http\Response;

final class RobotsController
{
    public function __invoke(): Response
    {
        $lines = ['User-agent: *'];

        // Außerhalb der Produktion nichts indexieren lassen (lokal, Staging).
        if (! app()->isProduction()) {
            $lines[] = 'Disallow: /';
        } else {
            foreach ((array) config('moonshine-seo.robots_disallow', []) as $path) {
                $lines[] = 'Disallow: '.$path;
            }
        }

        $lines[] = '';
        $lines[] = 'Sitemap: '.route('seo.sitemap');

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
