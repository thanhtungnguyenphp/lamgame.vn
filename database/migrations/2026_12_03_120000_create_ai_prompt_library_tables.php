<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * T-018: prompt library and engine list for AI For Game, managed through the manage API (T-019).
 * Text columns are JSON objects keyed by locale: {"vi": "...", "en": "...", "de": "..."}.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_engines', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 40)->unique();
            $table->string('name', 80);
            $table->string('language', 80)->nullable();
            $table->string('prompt_hint', 500)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('ai_prompt_categories', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 60)->unique();
            $table->json('name');
            $table->string('icon', 16)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('ai_prompt_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('ai_prompt_categories')->restrictOnDelete();
            $table->string('slug', 80)->unique();
            $table->json('title');
            $table->json('body');
            $table->json('description')->nullable();
            $table->json('engines')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('usage_count')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['is_active', 'category_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_prompt_templates');
        Schema::dropIfExists('ai_prompt_categories');
        Schema::dropIfExists('ai_engines');
    }
};
