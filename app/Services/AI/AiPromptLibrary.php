<?php

namespace App\Services\AI;

use App\Models\AiEngine;
use App\Models\AiPromptCategory;
use App\Models\AiPromptTemplate;
use Illuminate\Support\Facades\Cache;

/**
 * Prompt library and engine list for AI For Game (T-018), cached for 10 minutes.
 * Call flush() after writing prompts, categories or engines (manage API, T-019).
 */
class AiPromptLibrary
{
    public const LOCALES = ['vi', 'en', 'de'];

    private const TTL = 600;

    /**
     * Active engines keyed by slug. Falls back to config('ai-tools.context.engines') when the table is empty.
     *
     * @return array<string, array{name: string, language: ?string, prompt_hint: ?string}>
     */
    public function engines(): array
    {
        $engines = Cache::remember('ai:engines:v1', self::TTL, fn () => AiEngine::active()
            ->get(['slug', 'name', 'language', 'prompt_hint'])
            ->mapWithKeys(fn ($e) => [$e->slug => [
                'name'        => $e->name,
                'language'    => $e->language,
                'prompt_hint' => $e->prompt_hint,
            ]])
            ->all());

        return $engines ?: array_map(
            fn ($e) => $e + ['prompt_hint' => null],
            (array) config('ai-tools.context.engines', []),
        );
    }

    /**
     * Categories and prompts for one locale.
     *
     * @return array{categories: list<array>, prompts: list<array>}
     */
    public function library(?string $locale = null): array
    {
        $locale = in_array($locale ??= app()->getLocale(), self::LOCALES, true) ? $locale : 'vi';

        return Cache::remember('ai:prompts:v1:'.$locale, self::TTL, function () use ($locale) {
            $categories = AiPromptCategory::active()->get();

            $prompts = AiPromptTemplate::active()
                ->with('category:id,slug')
                ->get()
                ->map(fn (AiPromptTemplate $p) => [
                    'id'          => $p->id,
                    'slug'        => $p->slug,
                    'category'    => $p->category->slug,
                    'title'       => $p->localized('title', $locale),
                    'body'        => $p->localized('body', $locale),
                    'description' => $p->localized('description', $locale),
                    'engines'     => $p->engines ?: null,
                    'is_featured' => $p->is_featured,
                ])
                ->values()
                ->all();

            return [
                'categories' => $categories->map(fn ($c) => [
                    'slug' => $c->slug,
                    'name' => $c->localized('name', $locale),
                    'icon' => $c->icon,
                ])->values()->all(),
                'prompts' => $prompts,
            ];
        });
    }

    /**
     * Up to $max featured prompts for the welcome screen.
     */
    public function featured(?string $locale = null, int $max = 3): array
    {
        return array_slice(array_values(array_filter(
            $this->library($locale)['prompts'],
            fn ($p) => $p['is_featured'],
        )), 0, $max);
    }

    public function flush(): void
    {
        Cache::forget('ai:engines:v1');
        foreach (self::LOCALES as $locale) {
            Cache::forget('ai:prompts:v1:'.$locale);
        }
    }
}
