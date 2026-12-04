<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_debt_payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_debt_id')->index();
            $table->unsignedBigInteger('customer_id')->index();
            $table->decimal('amount', 15, 2);
            $table->date('payment_date')->index();
            $table->enum('payment_method', ['cash', 'transfer', 'card', 'qr'])->default('cash');
            $table->text('note')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_debt_payments');
    }
};
