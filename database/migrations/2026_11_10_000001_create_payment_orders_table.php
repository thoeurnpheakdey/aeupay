<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_orders', function (Blueprint $table) {
            $table->id();
            $table->uuid('payment_order_id')->unique();
            $table->text('student_id');
            $table->char('student_id_hash', 64)->index();
            $table->string('payment_type', 50)->index();
            $table->decimal('amount', 14, 2);
            $table->char('currency', 3)->default('USD');
            $table->string('status', 20)->default('draft')->index();
            $table->text('description')->nullable();
            $table->longText('khqr_text')->nullable();
            $table->text('qr_photo_url')->nullable();
            $table->text('qr_code_url')->nullable();
            $table->text('payment_url')->nullable();
            $table->string('provider_reference')->nullable()->unique();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamp('paid_at')->nullable();
            $table->json('metadata')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_orders');
    }
};
