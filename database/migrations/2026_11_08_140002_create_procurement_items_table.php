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
        Schema::create('procurement_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('procurement_id')
                ->constrained('procurements')
                ->onDelete('cascade');
            $table->foreignId('raw_material_id')
                ->constrained('raw_materials')
                ->onDelete('restrict');
            $table->decimal('quantity', 12, 2);
            $table->string('unit', 20);
            $table->decimal('unit_price', 15, 2);
            $table->decimal('subtotal_price', 15, 2);
            $table->timestamps();

            $table->index('raw_material_id', 'idx_procurement_items_material');
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('procurement_items');
    }
};
