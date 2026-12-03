<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * T-017: group chat turns into conversations so the AI For Game workspace can list and reopen them.
 * Old rows keep session_id = NULL and are not listed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_tool_histories', function (Blueprint $table) {
            $table->char('session_id', 36)->nullable()->after('tool_type');
            $table->index(['customer_id', 'session_id'], 'ai_tool_histories_customer_session_index');
        });
    }

    public function down(): void
    {
        Schema::table('ai_tool_histories', function (Blueprint $table) {
            $table->dropIndex('ai_tool_histories_customer_session_index');
            $table->dropColumn('session_id');
        });
    }
};
