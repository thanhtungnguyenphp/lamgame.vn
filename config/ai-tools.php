<?php

/*
| Model chain helper: AI_CHAIN_<PLAN>_<KIND>="model-a,model-b" overrides the default list.
*/
$chain = static function (string $env, array $default): array {
    $value = env($env);

    return $value ? array_values(array_filter(array_map('trim', explode(',', $value)))) : $default;
};

return [
    'ii_agent' => [
        'url'     => env('II_AGENT_URL', 'http://lg-ii-agent:8000'),
        'timeout' => (int) env('II_AGENT_TIMEOUT', 120),
        'attempts' => (int) env('AI_PROVIDER_ATTEMPTS', 2),
        'retry_delay_ms' => (int) env('AI_PROVIDER_RETRY_DELAY_MS', 300),
    ],

    'ohha_api_key' => env('OHHA_API_KEY', ''),
    'ohha_public_url' => env('OHHA_PUBLIC_URL', 'http://45.77.241.79:8100'),

    'openai_key'    => env('OPENAI_API_KEY'),
    'deepseek_key'  => env('DEEPSEEK_API_KEY'),
    'gemini_key'    => env('GEMINI_API_KEY'),
    'anthropic_key' => env('ANTHROPIC_API_KEY'),

    /*
    |--------------------------------------------------------------------------
    | OpenRouter (T-014)
    |--------------------------------------------------------------------------
    | When OPENROUTER_API_KEY is set, AI Tools and (with AI_CHAT_DRIVER=direct) AI Chat use the
    | model chains below instead of the legacy `models` map. A chain is tried in order: the first
    | model answers; if it fails (free quota used up, 429, provider error, empty answer) the next
    | one is tried. Free/trial plans start with free models and fall back to cheap paid ones;
    | higher plans use stronger models. OpenRouter ids are "vendor/model" (":free" = no cost).
    | Prices (USD per 1M tokens in/out, 02/12/2026) are in docs/ai/README.md.
    */
    'openrouter' => [
        'key'       => env('OPENROUTER_API_KEY'),
        'base_url'  => env('OPENROUTER_BASE_URL', 'https://openrouter.ai/api/v1'),
        'referer'   => env('OPENROUTER_REFERER', env('APP_URL', 'https://lamgame.vn')),
        'title'     => env('OPENROUTER_TITLE', 'LamGame AI'),
        'timeout'   => (int) env('OPENROUTER_TIMEOUT', 90),
        // Free models are slower and less reliable; give up on them early and move to the next model (T-015).
        'free_timeout' => (int) env('OPENROUTER_FREE_TIMEOUT', 20),
        // Reasoning models spend output tokens on thinking. "off" (default) sends reasoning.enabled=false:
        // measured 03/12/2026, "low" used all 1024 tokens on thinking and returned empty answers (T-015).
        // Other values: minimal, low, medium, high.
        'reasoning_effort' => env('OPENROUTER_REASONING_EFFORT', 'off'),
        'chains' => [
            'free' => [
                'default' => $chain('AI_CHAIN_FREE_DEFAULT', ['nvidia/nemotron-3.5-lightning:free', 'deepseek/deepseek-v4.1-flash', 'openai/gpt-4.1-nano']),
                'code'    => $chain('AI_CHAIN_FREE_CODE', ['nvidia/nemotron-3.5-lightning:free', 'qwen/qwen3-coder-next', 'deepseek/deepseek-v4.1-flash']),
            ],
            'basic' => [
                'default' => $chain('AI_CHAIN_BASIC_DEFAULT', ['deepseek/deepseek-v4.1-flash', 'openai/gpt-4.1-nano', 'nvidia/nemotron-3.5-lightning:free']),
                'code'    => $chain('AI_CHAIN_BASIC_CODE', ['qwen/qwen3-coder-next', 'deepseek/deepseek-v4.1-flash']),
            ],
            'pro' => [
                'default' => $chain('AI_CHAIN_PRO_DEFAULT', ['deepseek/deepseek-v3.2', 'deepseek/deepseek-v4.1-flash']),
                'code'    => $chain('AI_CHAIN_PRO_CODE', ['qwen/qwen3-coder-next', 'deepseek/deepseek-v3.2']),
            ],
            'studio' => [
                'default' => $chain('AI_CHAIN_STUDIO_DEFAULT', ['openai/gpt-5-mini', 'deepseek/deepseek-v3.2']),
                'code'    => $chain('AI_CHAIN_STUDIO_CODE', ['anthropic/claude-sonnet-4.6', 'qwen/qwen3-coder-next']),
            ],
        ],
        // Plans without their own chain use another plan's chain.
        'chain_aliases' => [
            'enterprise' => 'studio',
            'business'   => 'studio',
        ],
    ],

    /*
    | AI Chat backend: "ohha" = lg-ohha-ai /api/chat (separate project), "direct" = model chain above.
    */
    'chat' => [
        'driver'              => env('AI_CHAT_DRIVER', 'ohha'),
        'history_messages'    => (int) env('AI_CHAT_HISTORY_MESSAGES', 10),
        'history_ttl_minutes' => (int) env('AI_CHAT_HISTORY_TTL', 120),
        'max_tokens'          => (int) env('AI_CHAT_MAX_TOKENS', 1536),
    ],

    // T-017: context the user can attach to a chat in the AI For Game workspace. Only the customer's own
    // data and only text descriptions are used (no code, no files, nothing from the system or other users).
    // T-018 moves engines and suggestions to the database.
    'context' => [
        'max_assets'      => 3,
        'max_asset_chars' => 2000,
        'engines' => [
            'unity'   => ['name' => 'Unity',         'language' => 'C#'],
            'godot4'  => ['name' => 'Godot 4',       'language' => 'GDScript'],
            'unreal'  => ['name' => 'Unreal Engine', 'language' => 'C++ / Blueprint'],
            'cocos'   => ['name' => 'Cocos Creator', 'language' => 'TypeScript'],
            'phaser3' => ['name' => 'Phaser 3',      'language' => 'JavaScript / TypeScript'],
            'threejs' => ['name' => 'Three.js',      'language' => 'JavaScript / TypeScript'],
            'defold'  => ['name' => 'Defold',        'language' => 'Lua'],
            'pygame'  => ['name' => 'Pygame',        'language' => 'Python'],
        ],
    ],

    // Keep legacy "business" as an alias while production uses "studio".
    'plan_aliases' => [
        'business' => 'studio',
    ],

    'models' => [
        'free'  => 'gemini-2.5-flash',
        'basic' => 'gemini-2.5-flash',
        'pro'   => 'gemini-2.5-flash',
        'studio' => [
            'default' => 'gemini-2.5-flash',
            'code'    => 'gemini-2.5-flash',
        ],
        'enterprise' => [
            'default' => 'gemini-2.5-flash',
            'code'    => 'gemini-2.5-flash',
        ],
        'business' => [
            'default' => 'gemini-2.5-flash',
            'code'    => 'gemini-2.5-flash',
        ],
    ],

    // Used only when the primary provider fails; duplicates are removed.
    'fallback_models' => [
        'gemini-2.5-flash',
        'deepseek-chat',
    ],

    'max_tokens' => [
        'concept' => 4096,
        'codegen' => 8192,
        'debug'   => 4096,
        'test'    => 4096,
        'review'  => 4096,
        'asset'   => 1024,
    ],

    'quota_map' => [
        'concept' => 'ai_concept',
        'codegen' => 'ai_generate',
        'debug'   => 'ai_debug',
        'test'    => 'ai_test',
        'review'  => 'ai_code_review',
        'asset'   => 'ai_asset',
        'generate_image' => 'ai_asset',
        'gdd_generator'  => 'ai_generate',
        'chat'    => 'ai_chat', // T-020: own quota, was ai_concept
    ],

    'rate_limit' => [
        'per_minute' => 30,
    ],
];
