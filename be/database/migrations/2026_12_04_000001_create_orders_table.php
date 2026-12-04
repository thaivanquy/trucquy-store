<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->enum('order_type', ['pos', 'online'])->default('pos')->index();
            $table->unsignedBigInteger('cashier_id')->nullable()->index();
            $table->string('cashier_name', 150)->nullable();
            $table->unsignedBigInteger('customer_id')->nullable()->index();
            $table->string('customer_name', 150)->nullable();
            $table->string('customer_phone', 30)->nullable()->index();

            $table->unsignedInteger('total_items')->default(0);
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->enum('discount_type', ['amount', 'percent'])->default('amount');
            $table->decimal('discount_value', 15, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('vat_percent', 5, 2)->default(0);
            $table->decimal('vat_amount', 15, 2)->default(0);
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->enum('payment_method', ['cash', 'transfer', 'card', 'qr'])->default('cash');

            $table->text('note')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
