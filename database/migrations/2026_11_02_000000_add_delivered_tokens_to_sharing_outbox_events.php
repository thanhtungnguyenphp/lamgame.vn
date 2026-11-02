<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sharing_outbox_events', function (Blueprint $table) {
            // SHA-256 hashes of FCM tokens already delivered for this event, so a
            // retry never re-pushes to a device that already received it.
            $table->json('delivered_tokens')->nullable()->after('attempts');
        });
    }

    public function down(): void
    {
        Schema::table('sharing_outbox_events', function (Blueprint $table) {
            $table->dropColumn('delivered_tokens');
        });
    }
};
