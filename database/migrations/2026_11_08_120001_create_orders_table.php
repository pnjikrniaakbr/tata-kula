<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->string('invoice_number', 50)->unique();
            $table->string('order_type', 30)->default('DINE_IN');
            $table->string('status', 30)->default('COMPLETED');
            $table->string('payment_status', 30)->default('PAID');
            $table->string('payment_method', 30)->default('CASH');
            $table->decimal('subtotal', 15, 2)->default(0.00);
            $table->decimal('discount_amount', 15, 2)->default(0.00);
            $table->decimal('final_amount', 15, 2)->default(0.00);
            $table->decimal('amount_paid', 15, 2)->default(0.00);
            $table->decimal('change_due', 15, 2)->default(0.00);
            $table->text('notes')->nullable();
            $table->foreignId('cashier_user_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['order_type', 'status', 'payment_status'], 'idx_orders_type_status');
            $table->index('created_at', 'idx_orders_created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
