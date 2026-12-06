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
        Schema::create('catering_orders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained('orders')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->date('event_date');
            $table->time('delivery_time');
            $table->text('delivery_address');
            $table->decimal('total_pax', 10, 2)->default(1.00);
            $table->decimal('dp_amount', 15, 2)->default(0.00);
            $table->decimal('remaining_balance', 15, 2)->default(0.00);
            $table->date('due_date')->nullable();
            $table->string('production_status', 30)->default('PENDING');
            $table->timestamps();

            $table->index(['event_date', 'delivery_time'], 'idx_catering_schedule');
            $table->index('due_date', 'idx_catering_due_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('catering_orders');
    }
};
