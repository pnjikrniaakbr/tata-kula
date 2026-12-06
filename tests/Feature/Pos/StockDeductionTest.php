<?php

declare(strict_types=1);

namespace Tests\Feature\Pos;

use App\Actions\Pos\CalculateMenuAvailablePortionsAction;
use App\Actions\Pos\FinalizeOrderTransactionAction;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Models\Menu;
use App\Models\Order;
use App\Models\RawMaterial;
use App\Models\RecipeItem;
use App\Models\User;

beforeEach(function (): void {
    $this->cashier = User::factory()->cashier()->create();

    $this->ayam = RawMaterial::factory()->create(['current_stock' => '5000.00']);
    $this->minyak = RawMaterial::factory()->create(['current_stock' => '1000.00']);

    $this->ayamGoreng = Menu::factory()->create(['selling_price' => '16000.00']);
    RecipeItem::factory()->create([
        'menu_id' => $this->ayamGoreng->id,
        'raw_material_id' => $this->ayam->id,
        'quantity_needed' => '200.0000',
    ]);
    RecipeItem::factory()->create([
        'menu_id' => $this->ayamGoreng->id,
        'raw_material_id' => $this->minyak->id,
        'quantity_needed' => '30.0000',
    ]);
});

function sellMenu(Menu $menu, string $quantity): void
{
    resolve(FinalizeOrderTransactionAction::class)->execute(User::query()->firstOrFail(), [
        'order_type' => OrderType::DINE_IN,
        'items' => [['menu_id' => $menu->id, 'quantity' => $quantity]],
        'payment_method' => PaymentMethod::QRIS,
        'amount_paid' => '0.00',
    ]);
}

it('deducts raw material stock according to recipe and quantity', function (): void {
    sellMenu($this->ayamGoreng, '2');

    expect($this->ayam->fresh()->current_stock)->toBe('4600.00')
        ->and($this->minyak->fresh()->current_stock)->toBe('940.00');
});

it('does not fail for menu without recipe', function (): void {
    $noRecipe = Menu::factory()->create(['selling_price' => '3000.00']);

    sellMenu($noRecipe, '1');

    expect($this->ayam->fresh()->current_stock)->toBe('5000.00');
});

it('allows stock to go negative instead of blocking the sale', function (): void {
    sellMenu($this->ayamGoreng, '30'); // butuh 6000 gram, stok 5000

    expect($this->ayam->fresh()->current_stock)->toBe('-1000.00');
});

it('generates sequential invoice numbers', function (): void {
    sellMenu($this->ayamGoreng, '1');
    sellMenu($this->ayamGoreng, '1');

    $numbers = Order::query()->orderBy('id')->pluck('invoice_number')->all();

    expect($numbers[0])->toEndWith('-0001')
        ->and($numbers[1])->toEndWith('-0002');
});

it('calculates available portions in bulk from stock', function (): void {
    $menus = Menu::query()->with('recipeItems.rawMaterial')->get();

    $portions = resolve(CalculateMenuAvailablePortionsAction::class)->execute($menus);

    // ayam 5000/200 = 25, minyak 1000/30 = 33 -> min 25
    expect($portions[$this->ayamGoreng->id])->toBe(25);
});
