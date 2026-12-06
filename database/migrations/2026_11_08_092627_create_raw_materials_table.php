<?php

declare(strict_types=1);

use App\Enums\RawMaterialCategory;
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
        Schema::create('raw_materials', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 150);
            $table->string('category', 50)->default(RawMaterialCategory::LAINNYA->value);
            $table->string('standard_unit', 20);
            $table->string('purchase_unit', 20);
            $table->decimal('conversion_factor', 12, 4)->default('1.0000');
            $table->decimal('min_stock', 12, 2)->default('0.00');
            $table->decimal('current_stock', 12, 2)->default('0.00');
            $table->decimal('current_purchase_price', 15, 2)->default('0.00');
            $table->timestamps();

            $table->index('category');
            $table->index(['current_stock', 'min_stock'], 'idx_raw_materials_stock_alert');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('raw_materials');
    }
};
