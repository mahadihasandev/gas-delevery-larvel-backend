<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dealer_purchases', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('product_name', 180);
            $table->string('product_type', 30)->default('refill');
            $table->string('dealer_name', 140)->nullable();
            $table->string('van_number', 60)->nullable();
            $table->string('invoice_no', 60)->nullable();
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('empty_returned')->default(0);
            $table->decimal('unit_buy_price', 10, 2);
            $table->decimal('van_fare', 10, 2)->default(0);
            $table->decimal('total_cost', 12, 2);
            $table->string('payment_method', 20)->default('cash');
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->decimal('due_amount', 12, 2)->default(0);
            $table->date('purchased_at')->index();
            $table->string('notes', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['product_id', 'purchased_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dealer_purchases');
    }
};
