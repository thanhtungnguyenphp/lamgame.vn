<?php

namespace Database\Seeders;

use App\Models\AiEngine;
use App\Models\AiPromptCategory;
use App\Models\AiPromptTemplate;
use App\Services\AI\AiPromptLibrary;
use Illuminate\Database\Seeder;

/**
 * T-018: initial AI For Game prompt library and engines.
 *
 * Safe to run again: rows are matched by slug and only missing rows are created, so edits made later
 * through the manage API (T-019) are not overwritten. Use --class with AI_PROMPTS_OVERWRITE=1 to reset text.
 *
 *   php artisan db:seed --class=AiPromptLibrarySeeder --force
 */
class AiPromptLibrarySeeder extends Seeder
{
    public function run(): void
    {
        $data = require database_path('seeders/data/ai_prompt_library.php');
        $overwrite = (bool) env('AI_PROMPTS_OVERWRITE', false);
        $method = $overwrite ? 'updateOrCreate' : 'firstOrCreate';

        foreach ($data['engines'] as $i => $engine) {
            AiEngine::{$method}(['slug' => $engine['slug']], $engine + ['sort_order' => ($i + 1) * 10, 'is_active' => true]);
        }

        $categoryIds = [];
        foreach ($data['categories'] as $i => $category) {
            $categoryIds[$category['slug']] = AiPromptCategory::{$method}(
                ['slug' => $category['slug']],
                $category + ['sort_order' => ($i + 1) * 10, 'is_active' => true],
            )->id;
        }

        $order = [];
        foreach ($data['prompts'] as $prompt) {
            $cat = $prompt['category'];
            $order[$cat] = ($order[$cat] ?? 0) + 10;

            $values = [
                'category_id' => $categoryIds[$cat],
                'title'       => $prompt['title'],
                'body'        => $prompt['body'],
                'description' => $prompt['description'] ?? null,
                'engines'     => $prompt['engines'] ?? null,
                'is_featured' => $prompt['is_featured'] ?? false,
                'sort_order'  => $order[$cat],
                'is_active'   => true,
            ];

            $existing = AiPromptTemplate::withTrashed()->where('slug', $prompt['slug'])->first();
            if (! $existing) {
                AiPromptTemplate::create(['slug' => $prompt['slug']] + $values);
            } elseif ($overwrite) {
                $existing->fill($values)->save();
            }
        }

        app(AiPromptLibrary::class)->flush();

        $this->command?->info(sprintf(
            'AI prompt library: %d engines, %d categories, %d prompts',
            AiEngine::count(), AiPromptCategory::count(), AiPromptTemplate::count(),
        ));
    }
}
