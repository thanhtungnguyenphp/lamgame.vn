<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * T-019: the manage API can hide an AI result (e.g. abusive content) from the customer's asset picker.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_tool_histories', function (Blueprint $table) {
            $table->boolean('is_hidden')->default(false)->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('ai_tool_histories', function (Blueprint $table) {
            $table->dropColumn('is_hidden');
        });
    }
};
