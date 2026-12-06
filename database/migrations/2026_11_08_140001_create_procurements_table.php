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
        Schema::create('procurements', function (Blueprint $table): void {
            $table->id();
            $table->string('invoice_code', 50)->unique();
            $table->string('supplier_name', 150);
            $table->date('purchase_date');
            $table->decimal('total_amount', 15, 2)->default(0.00);
            $table->string('receipt_image_url', 255)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by_user_id')
                ->constrained('users')
                ->onDelete('restrict');
            $table->timestamps();

            $table->index(['purchase_date', 'supplier_name'], 'idx_procurements_date_supplier');
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('procurements');
    }
};
