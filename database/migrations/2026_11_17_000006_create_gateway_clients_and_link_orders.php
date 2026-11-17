<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gateway_clients', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 60)->unique();
            $table->char('api_key_hash', 64)->unique();
            $table->string('api_key_prefix', 20);
            $table->text('webhook_secret');
            $table->text('callback_url')->nullable();
            $table->text('success_url')->nullable();
            $table->text('cancel_url')->nullable();
            $table->json('allowed_ips')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::table('payment_orders', function (Blueprint $table) {
            $table->foreignId('gateway_client_id')->nullable()->after('id')->constrained('gateway_clients')->nullOnDelete();
            $table->string('external_order_id')->nullable()->after('payment_order_id');
            $table->char('checkout_token_hash', 64)->nullable()->after('external_order_id');
            $table->text('callback_url')->nullable();
            $table->text('success_url')->nullable();
            $table->text('cancel_url')->nullable();
            $table->unique(['gateway_client_id', 'external_order_id']);
        });
    }

    public function down(): void
    {
        Schema::table('payment_orders', function (Blueprint $table) {
            $table->dropUnique(['gateway_client_id', 'external_order_id']);
            $table->dropConstrainedForeignId('gateway_client_id');
            $table->dropColumn(['external_order_id', 'checkout_token_hash', 'callback_url', 'success_url', 'cancel_url']);
        });
        Schema::dropIfExists('gateway_clients');
    }
};
