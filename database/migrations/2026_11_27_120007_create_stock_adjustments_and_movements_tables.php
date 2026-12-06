<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_adjustments', function (Blueprint $table): void {
            $table->id();
            $table->string('adjustment_number', 40)->unique();
            $table->foreignId('product_batch_id')->constrained('product_batches')->restrictOnDelete();
            $table->string('reason_type', 30);
            $table->integer('qty_adjusted');
            $table->decimal('cost_impact', 15, 2);
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->text('notes');
            $table->timestamps();

            $table->index(['reason_type', 'created_at'], 'idx_adjustments_reason_created');
        });

        Schema::create('stock_movements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->foreignId('product_batch_id')->constrained('product_batches')->restrictOnDelete();
            $table->string('type', 30);
            $table->integer('qty_change');
            $table->unsignedInteger('qty_before');
            $table->unsignedInteger('qty_after');
            $table->decimal('unit_cost', 15, 2);
            $table->string('reference_type', 80);
            $table->unsignedBigInteger('reference_id');
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['product_id', 'created_at'], 'idx_movements_product_created');
            $table->index(['product_batch_id', 'created_at'], 'idx_movements_batch_created');
            $table->index(['reference_type', 'reference_id'], 'idx_movements_reference');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('stock_adjustments');
    }
};
