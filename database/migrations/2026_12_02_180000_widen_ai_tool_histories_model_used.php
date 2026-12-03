<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * T-014: OpenRouter model ids ("vendor/model:variant") can be longer than 50 characters.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_tool_histories', function (Blueprint $table) {
            $table->string('model_used', 120)->change();
        });
    }

    public function down(): void
    {
        Schema::table('ai_tool_histories', function (Blueprint $table) {
            $table->string('model_used', 50)->change();
        });
    }
};
