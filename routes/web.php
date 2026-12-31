<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use SchilinskiAlexander\MoonShineSeo\Http\Controllers\LlmsController;
use SchilinskiAlexander\MoonShineSeo\Http\Controllers\RobotsController;
use SchilinskiAlexander\MoonShineSeo\Http\Controllers\SitemapController;

Route::get('sitemap.xml', SitemapController::class)->name('seo.sitemap');
Route::get('robots.txt', RobotsController::class)->name('seo.robots');
Route::get('llms.txt', LlmsController::class)->name('seo.llms');
