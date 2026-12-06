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
        Schema::create('menus', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 150);
            $table->string('category', 50)->default('makanan');
            $table->text('description')->nullable();
            $table->decimal('selling_price', 15, 2)->default(0.00);
            $table->decimal('current_hpp', 15, 2)->default(0.00);
            $table->decimal('overhead_percentage', 5, 2)->default(10.00);
            $table->decimal('target_margin_percentage', 5, 2)->default(35.00);
            $table->string('image_url', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['category', 'is_active'], 'idx_menus_category_active');
            $table->index('name', 'idx_menus_search');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('menus');
    }
};
