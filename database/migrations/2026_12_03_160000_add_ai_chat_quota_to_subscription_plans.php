<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * T-020: chat in AI For Game gets its own monthly quota (ai_chat) instead of sharing ai_concept
 * (which gave Free users 3 questions a month). -1 = unlimited. Existing values are not overwritten.
 */
return new class extends Migration
{
    private const LIMITS = [
        'free'       => 30,
        'basic'      => 150,
        'pro'        => 500,
        'studio'     => -1,
        'business'   => -1,
        'enterprise' => -1,
    ];

    public function up(): void
    {
        foreach (DB::table('subscription_plans')->get(['id', 'slug', 'features']) as $plan) {
            $features = json_decode((string) $plan->features, true) ?: [];
            if (array_key_exists('ai_chat', $features) || ! array_key_exists($plan->slug, self::LIMITS)) {
                continue;
            }
            $features['ai_chat'] = self::LIMITS[$plan->slug];
            DB::table('subscription_plans')->where('id', $plan->id)->update(['features' => json_encode($features), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        foreach (DB::table('subscription_plans')->get(['id', 'features']) as $plan) {
            $features = json_decode((string) $plan->features, true) ?: [];
            unset($features['ai_chat']);
            DB::table('subscription_plans')->where('id', $plan->id)->update(['features' => json_encode($features)]);
        }
    }
};
