<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Eigene Meta-Angaben je Produkt, Kategorie, Seite … (leer = automatisch).
        Schema::create('seo_meta', function (Blueprint $table): void {
            $table->id();
            $table->morphs('seoable');
            $table->json('title')->nullable();
            $table->json('description')->nullable();
            $table->boolean('noindex')->default(false);
            $table->string('image')->nullable();
            $table->timestamps();

            $table->unique(['seoable_type', 'seoable_id']);
        });

        Schema::create('seo_redirects', function (Blueprint $table): void {
            $table->id();
            // Pfad ohne führenden und abschließenden Schrägstrich, z. B. „produkt/demo_snowflake“.
            $table->string('from_path')->unique();
            $table->string('to');
            $table->unsignedSmallInteger('status')->default(301);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('hits')->default(0);
            $table->timestamp('last_hit_at')->nullable();
            $table->timestamps();
        });

        Schema::create('seo_not_found', function (Blueprint $table): void {
            $table->id();
            $table->string('path')->unique();
            $table->unsignedInteger('hits')->default(0);
            $table->string('referer')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_not_found');
        Schema::dropIfExists('seo_redirects');
        Schema::dropIfExists('seo_meta');
    }
};
