<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * T-005: first-party funnel events for the steps the business tables do not record
 * (product views, add to cart, begin checkout, pricing views, subscribe clicks, quota reached).
 * No IP, user agent or cookie is stored; visitor is a salted hash of the session id. Pruned after 400 days.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('funnel_events', function (Blueprint $table) {
            $table->id();
            $table->string('name', 40);
            $table->unsignedInteger('customer_id')->nullable();
            $table->string('visitor', 32)->nullable();
            $table->string('item_type', 20)->nullable();
            $table->string('item_id', 80)->nullable();
            $table->json('props')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['name', 'created_at']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('funnel_events');
    }
};
