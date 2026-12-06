<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales', function (Blueprint $table): void {
            $table->id();
            $table->string('invoice_number', 40)->unique();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->dateTime('sale_date');
            $table->decimal('total_amount', 15, 2);
            $table->decimal('total_cogs', 15, 2);
            $table->decimal('gross_profit', 15, 2);
            $table->string('payment_method', 20)->default('cash');
            $table->string('payment_status', 20)->default('paid');
            $table->decimal('cash_received', 15, 2);
            $table->decimal('change_amount', 15, 2)->default(0);
            $table->timestamp('paid_at');
            $table->string('status', 20)->default('completed');
            $table->timestamp('voided_at')->nullable();
            $table->text('void_reason')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['sale_date', 'status'], 'idx_sales_date_status');
            $table->index(['customer_id', 'sale_date'], 'idx_sales_customer_date');
        });

        Schema::create('sale_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sale_id')->constrained('sales')->restrictOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->unsignedInteger('qty');
            $table->decimal('unit_sell_price', 15, 2);
            $table->decimal('subtotal', 15, 2);
            $table->decimal('total_cogs', 15, 2);
            $table->timestamps();

            $table->index(['sale_id', 'product_id'], 'idx_sale_items_pair');
        });

        Schema::create('sale_item_batches', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sale_item_id')->constrained('sale_items')->restrictOnDelete();
            $table->foreignId('product_batch_id')->constrained('product_batches')->restrictOnDelete();
            $table->unsignedInteger('qty_deducted');
            $table->decimal('unit_cost', 15, 2);
            $table->decimal('cogs_subtotal', 15, 2);
            $table->timestamps();

            $table->index(['sale_item_id', 'product_batch_id'], 'idx_sale_item_batches_pair');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_item_batches');
        Schema::dropIfExists('sale_items');
        Schema::dropIfExists('sales');
    }
};
