<?php

declare(strict_types=1);

namespace Tests\Feature\Recipe;

use App\Enums\MenuCategory;
use App\Livewire\Recipe\MenuCardCatalog;
use App\Livewire\Recipe\MenuRecipeBuilder;
use App\Models\Menu;
use App\Models\RawMaterial;
use App\Models\User;
use App\Services\Media\Contracts\MediaServiceInterface;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\Fakes\FakeMediaService;

beforeEach(function (): void {
    $this->owner = User::factory()->owner()->create();
    $this->kitchen = User::factory()->kitchen()->create();
    $this->cashier = User::factory()->cashier()->create();

    $this->ayam = RawMaterial::factory()->create([
        'code' => 'MAT-AYM-01',
        'name' => 'Ayam Ras Segar',
        'standard_unit' => 'gram',
        'purchase_unit' => 'kg',
        'conversion_factor' => '1000.0000',
        'current_purchase_price' => '38000.00',
    ]);
    $this->minyak = RawMaterial::factory()->create([
        'code' => 'MAT-MYK-01',
        'name' => 'Minyak Goreng Sawit',
        'standard_unit' => 'ml',
        'purchase_unit' => 'liter',
        'conversion_factor' => '1000.0000',
        'current_purchase_price' => '18000.00',
    ]);
});

describe('access control', function (): void {
    it('allows owner and kitchen to access menu routes', function (string $role): void {
        $user = $role === 'owner' ? $this->owner : $this->kitchen;
        $menu = Menu::factory()->create();

        $this->actingAs($user)
            ->get(route('menus.index'))
            ->assertOk()
            ->assertSee('Katalog Menu & Margin');

        $this->actingAs($user)
            ->get(route('menus.create'))
            ->assertOk()
            ->assertSee('Buat Menu & Formula Resep');

        $this->actingAs($user)
            ->get(route('menus.edit', $menu))
            ->assertOk()
            ->assertSee('Ubah Formula Resep');
    })->with(['owner', 'kitchen']);

    it('forbids cashier role with HTTP 403 on all menu management routes', function (): void {
        $menu = Menu::factory()->create();

        $this->actingAs($this->cashier)
            ->get(route('menus.index'))
            ->assertForbidden();

        $this->actingAs($this->cashier)
            ->get(route('menus.create'))
            ->assertForbidden();

        $this->actingAs($this->cashier)
            ->get(route('menus.edit', $menu))
            ->assertForbidden();

        Livewire::actingAs($this->cashier)
            ->test(MenuRecipeBuilder::class)
            ->assertForbidden();

        Livewire::actingAs($this->cashier)
            ->test(MenuCardCatalog::class)
            ->assertForbidden();
    });

    it('redirects guests to login', function (): void {
        $this->get(route('menus.index'))->assertRedirect(route('login'));
        $this->get(route('menus.create'))->assertRedirect(route('login'));
    });
});

describe('recipe builder saving and hpp calculation', function (): void {
    it('creates menu, saves recipe items, and calculates hpp automatically', function (): void {
        Livewire::actingAs($this->kitchen)
            ->test(MenuRecipeBuilder::class)
            ->set('code', 'MNU-AYM-GNG')
            ->set('name', 'Ayam Goreng Sambal Matah')
            ->set('category', MenuCategory::MAKANAN->value)
            ->set('selling_price', '22000.00')
            ->set('overhead_percentage', '10.00')
            ->set('target_margin_percentage', '35.00')
            ->set('items', [
                ['raw_material_id' => $this->ayam->id, 'quantity_needed' => '200.0000'],
                ['raw_material_id' => $this->minyak->id, 'quantity_needed' => '50.0000'],
            ])
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('menus.index'));

        $menu = Menu::query()->where('code', 'MNU-AYM-GNG')->first();

        // 7600 + 900 = 8500; +10% = 9350.00
        expect($menu)->not->toBeNull()
            ->and($menu->current_hpp)->toBe('9350.00')
            ->and($menu->recipeItems)->toHaveCount(2)
            ->and($menu->recipeItems->firstWhere('raw_material_id', $this->ayam->id)?->subtotal_cost)->toBe('7600.00')
            ->and($menu->recipeItems->firstWhere('raw_material_id', $this->ayam->id)?->unit)->toBe('gram');
    });

    it('uploads menu image to cloudinary tata-kula/menus folder via media service', function (): void {
        $fakeMedia = new FakeMediaService;
        $this->app->instance(MediaServiceInterface::class, $fakeMedia);

        $file = UploadedFile::fake()->image('nasi-ayam.jpg');

        Livewire::actingAs($this->owner)
            ->test(MenuRecipeBuilder::class)
            ->set('code', 'MNU-TST-FTO')
            ->set('name', 'Menu Dengan Foto')
            ->set('category', MenuCategory::MAKANAN->value)
            ->set('selling_price', '15000.00')
            ->set('overhead_percentage', '10.00')
            ->set('target_margin_percentage', '35.00')
            ->set('photo', $file)
            ->set('items', [
                ['raw_material_id' => $this->ayam->id, 'quantity_needed' => '100.0000'],
            ])
            ->call('save')
            ->assertHasNoErrors();

        $fakeMedia->assertUploadedTo('tata-kula/menus');

        $menu = Menu::query()->where('code', 'MNU-TST-FTO')->firstOrFail();
        expect($menu->image_url)->toContain('tata-kula/menus/nasi-ayam.webp');
    });

    it('rejects duplicate raw materials in recipe items', function (): void {
        Livewire::actingAs($this->kitchen)
            ->test(MenuRecipeBuilder::class)
            ->set('code', 'MNU-DUP-CHK')
            ->set('name', 'Menu Duplikat Bahan')
            ->set('selling_price', '10000.00')
            ->set('items', [
                ['raw_material_id' => $this->ayam->id, 'quantity_needed' => '100.0000'],
                ['raw_material_id' => $this->ayam->id, 'quantity_needed' => '150.0000'],
            ])
            ->call('save')
            ->assertHasErrors(['items.1.raw_material_id']);

        expect(Menu::query()->where('code', 'MNU-DUP-CHK')->exists())->toBeFalse();
    });

    it('updates existing menu and recalculates recipe items and hpp', function (): void {
        $menu = Menu::factory()->create([
            'selling_price' => '20000.00',
            'overhead_percentage' => '10.00',
        ]);
        $menu->recipeItems()->create([
            'raw_material_id' => $this->ayam->id,
            'quantity_needed' => '200.0000',
            'unit' => 'gram',
            'subtotal_cost' => '7600.00',
        ]);

        Livewire::actingAs($this->owner)
            ->test(MenuRecipeBuilder::class, ['menu' => $menu])
            ->set('name', 'Nama Menu Diperbarui')
            ->set('items', [
                ['raw_material_id' => $this->ayam->id, 'quantity_needed' => '250.0000'], // 250g @38.000 = 9500; +10% = 10450.00
            ])
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('menus.index'));

        $fresh = $menu->fresh();
        expect($fresh->name)->toBe('Nama Menu Diperbarui')
            ->and($fresh->current_hpp)->toBe('10450.00')
            ->and($fresh->recipeItems)->toHaveCount(1)
            ->and($fresh->recipeItems->first()->quantity_needed)->toBe('250.0000')
            ->and($fresh->recipeItems->first()->subtotal_cost)->toBe('9500.00');
    });
});

describe('menu card catalog component', function (): void {
    it('toggles menu active status', function (): void {
        $menu = Menu::factory()->create(['is_active' => true]);

        Livewire::actingAs($this->kitchen)
            ->test(MenuCardCatalog::class)
            ->call('toggleActive', $menu->id);

        expect($menu->fresh()->is_active)->toBeFalse();

        Livewire::actingAs($this->kitchen)
            ->test(MenuCardCatalog::class)
            ->call('toggleActive', $menu->id);

        expect($menu->fresh()->is_active)->toBeTrue();
    });

    it('filters menus by category and search keyword', function (): void {
        $makanan = Menu::factory()->create(['name' => 'Ayam Bakar Madu', 'category' => MenuCategory::MAKANAN]);
        $minuman = Menu::factory()->create(['name' => 'Es Jeruk Manis', 'category' => MenuCategory::MINUMAN]);

        Livewire::actingAs($this->owner)
            ->test(MenuCardCatalog::class)
            ->set('categoryFilter', MenuCategory::MAKANAN->value)
            ->assertSee($makanan->name)
            ->assertDontSee($minuman->name)
            ->set('categoryFilter', '')
            ->set('search', 'Jeruk')
            ->assertSee($minuman->name)
            ->assertDontSee($makanan->name);
    });
});
