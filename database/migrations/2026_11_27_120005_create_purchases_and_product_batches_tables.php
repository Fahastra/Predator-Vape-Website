<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchases', function (Blueprint $table): void {
            $table->id();
            $table->string('invoice_number', 40)->unique();
            $table->string('supplier_invoice_ref', 80)->nullable();
            $table->foreignId('supplier_id')->constrained('suppliers')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->date('purchase_date');
            $table->decimal('total_amount', 15, 2);
            $table->string('payment_method', 20)->default('cash');
            $table->string('payment_status', 20)->default('paid');
            $table->timestamp('paid_at');
            $table->string('status', 20)->default('completed');
            $table->timestamp('voided_at')->nullable();
            $table->text('void_reason')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['purchase_date', 'status'], 'idx_purchases_date_status');
            $table->index(['supplier_id', 'purchase_date'], 'idx_purchases_supplier_date');
        });

        Schema::create('purchase_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('purchase_id')->constrained('purchases')->restrictOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->string('batch_code', 64);
            $table->date('expired_date')->nullable();
            $table->unsignedInteger('qty');
            $table->decimal('unit_cost', 15, 2);
            $table->decimal('subtotal', 15, 2);
            $table->timestamps();

            $table->index(['purchase_id', 'product_id'], 'idx_purchase_items_pair');
        });

        Schema::create('product_batches', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->foreignId('purchase_item_id')->nullable()->constrained('purchase_items')->restrictOnDelete();
            $table->string('batch_code', 64)->unique();
            $table->date('expired_date')->nullable();
            $table->unsignedInteger('qty_initial');
            $table->unsignedInteger('qty_remaining');
            $table->decimal('unit_cost', 15, 2);
            $table->timestamp('received_at');
            $table->string('status', 20)->default('active');
            $table->string('last_alert_tier', 20)->default('none');
            $table->timestamp('last_notified_at')->nullable();
            $table->timestamps();

            $table->index(
                ['product_id', 'status', 'expired_date', 'received_at', 'id'],
                'idx_fefo_allocation',
            );
            $table->index(
                ['status', 'expired_date', 'qty_remaining'],
                'idx_expiry_monitor',
            );
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE product_batches ADD CONSTRAINT chk_batch_qty_remaining CHECK (qty_remaining <= qty_initial)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('product_batches');
        Schema::dropIfExists('purchase_items');
        Schema::dropIfExists('purchases');
    }
};
