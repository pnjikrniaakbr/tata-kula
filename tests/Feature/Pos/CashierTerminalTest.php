<?php

declare(strict_types=1);

namespace Tests\Feature\Pos;

use App\Livewire\Pos\CashierTerminal;
use App\Models\Menu;
use App\Models\Order;
use App\Models\RawMaterial;
use App\Models\RecipeItem;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->cashier = User::factory()->cashier()->create();

    $this->ayam = Menu::factory()->create([
        'name' => 'Ayam Goreng',
        'selling_price' => '16000.00',
        'current_hpp' => '9000.00',
    ]);
    $this->nasi = Menu::factory()->create([
        'name' => 'Nasi Putih',
        'selling_price' => '5000.00',
        'current_hpp' => '2000.00',
    ]);
});

describe('akses terminal', function (): void {
    it('mengizinkan kasir, owner dan dapur membuka halaman pos', function (): void {
        foreach ([$this->cashier, User::factory()->owner()->create(), User::factory()->kitchen()->create()] as $user) {
            $this->actingAs($user)->get(route('pos'))->assertOk();
        }
    });

    it('menolak tamu', function (): void {
        $this->get(route('pos'))->assertRedirect(route('login'));
    });
});

describe('keranjang', function (): void {
    it('menambah item, menaikkan qty, mengubah catatan dan menghapus', function (): void {
        $component = Livewire::actingAs($this->cashier)->test(CashierTerminal::class)
            ->call('addToCart', $this->ayam->id)
            ->call('addToCart', $this->ayam->id)
            ->assertSet("cart.{$this->ayam->id}.quantity", 2)
            ->assertSet("cart.{$this->ayam->id}.unit_price", '16000.00')
            ->call('incrementQuantity', $this->ayam->id)
            ->assertSet("cart.{$this->ayam->id}.quantity", 3)
            ->call('updateQuantity', $this->ayam->id, 5)
            ->assertSet("cart.{$this->ayam->id}.quantity", 5)
            ->call('updateItemNotes', $this->ayam->id, 'Sambal terpisah')
            ->assertSet("cart.{$this->ayam->id}.notes", 'Sambal terpisah')
            ->call('decrementQuantity', $this->ayam->id)
            ->assertSet("cart.{$this->ayam->id}.quantity", 4);

        $component->call('updateQuantity', $this->ayam->id, 0)->assertSet('cart', []);
    });

    it('mengosongkan keranjang', function (): void {
        Livewire::actingAs($this->cashier)->test(CashierTerminal::class)
            ->call('addToCart', $this->ayam->id)
            ->call('resetCart')
            ->assertSet('cart', []);
    });

    it('menolak menu nonaktif ditambahkan ke keranjang', function (): void {
        $inactive = Menu::factory()->inactive()->create();

        Livewire::actingAs($this->cashier)->test(CashierTerminal::class)
            ->call('addToCart', $inactive->id)
            ->assertNotFound();
    });

    it('menyiklus metode pembayaran', function (): void {
        Livewire::actingAs($this->cashier)->test(CashierTerminal::class)
            ->assertSet('paymentMethod', 'CASH')
            ->call('cyclePaymentMethod')
            ->assertSet('paymentMethod', 'QRIS')
            ->call('cyclePaymentMethod')
            ->assertSet('paymentMethod', 'TRANSFER')
            ->call('cyclePaymentMethod')
            ->assertSet('paymentMethod', 'CASH');
    });
});

describe('katalog', function (): void {
    it('tidak menampilkan menu nonaktif dan memfilter berdasarkan pencarian', function (): void {
        Menu::factory()->inactive()->create(['name' => 'Rendang Nonaktif']);

        Livewire::actingAs($this->cashier)->test(CashierTerminal::class)
            ->assertSee('Ayam Goreng')
            ->assertSee('Nasi Putih')
            ->assertDontSee('Rendang Nonaktif')
            ->set('search', 'Rendang')
            ->assertDontSee('Rendang Nonaktif')
            ->assertDontSee('Ayam Goreng')
            ->set('search', 'ayam')
            ->assertSee('Ayam Goreng')
            ->assertDontSee('Nasi Putih');
    });

    it('memfilter berdasarkan kategori', function (): void {
        $minuman = Menu::factory()->create(['name' => 'Es Teh', 'category' => 'minuman']);

        Livewire::actingAs($this->cashier)->test(CashierTerminal::class)
            ->set('selectedCategories', ['minuman'])
            ->assertSee($minuman->name)
            ->assertDontSee('Ayam Goreng');
    });

    it('menampilkan porsi tersedia dari stok bahan', function (): void {
        $bahan = RawMaterial::factory()->create(['current_stock' => '1000.00']);
        RecipeItem::factory()->create([
            'menu_id' => $this->ayam->id,
            'raw_material_id' => $bahan->id,
            'quantity_needed' => '200.0000',
        ]);

        Livewire::actingAs($this->cashier)->test(CashierTerminal::class)
            ->assertSee('Stok: 5');
    });
});

describe('finalisasi', function (): void {
    it('membuat order, memotong stok dan mengosongkan keranjang', function (): void {
        $bahan = RawMaterial::factory()->create(['current_stock' => '1000.00']);
        RecipeItem::factory()->create([
            'menu_id' => $this->ayam->id,
            'raw_material_id' => $bahan->id,
            'quantity_needed' => '200.0000',
        ]);

        Livewire::actingAs($this->cashier)->test(CashierTerminal::class)
            ->call('addToCart', $this->ayam->id)
            ->call('addToCart', $this->ayam->id)
            ->call('addToCart', $this->nasi->id)
            ->set('orderType', 'TAKEAWAY')
            ->set('discountAmount', '2000')
            ->set('paymentMethod', 'CASH')
            ->set('amountPaid', '50000')
            ->call('finalize')
            ->assertHasNoErrors()
            ->assertSet('cart', [])
            ->assertDispatched('order-finalized');

        $order = Order::query()->with('items')->firstOrFail();

        expect($order->cashier_user_id)->toBe($this->cashier->id)
            ->and($order->order_type->value)->toBe('TAKEAWAY')
            ->and($order->subtotal)->toBe('37000.00')
            ->and($order->final_amount)->toBe('35000.00')
            ->and($order->change_due)->toBe('15000.00')
            ->and($order->items)->toHaveCount(2)
            ->and($bahan->fresh()->current_stock)->toBe('600.00');
    });

    it('menolak tunai kurang dan tidak menyimpan order', function (): void {
        Livewire::actingAs($this->cashier)->test(CashierTerminal::class)
            ->call('addToCart', $this->ayam->id)
            ->set('amountPaid', '1000')
            ->call('finalize')
            ->assertHasErrors('amount_paid');

        expect(Order::query()->count())->toBe(0);
    });

    it('menolak keranjang kosong', function (): void {
        Livewire::actingAs($this->cashier)->test(CashierTerminal::class)
            ->call('finalize')
            ->assertHasErrors('cart');
    });

    it('mengembalikan 403 untuk dapur saat finalisasi dan aksi keranjang', function (): void {
        $kitchen = User::factory()->kitchen()->create();

        Livewire::actingAs($kitchen)->test(CashierTerminal::class)
            ->assertOk()
            ->assertSee('Mode baca-saja')
            ->call('addToCart', $this->ayam->id)
            ->assertForbidden();

        Livewire::actingAs($kitchen)->test(CashierTerminal::class)
            ->call('finalize')
            ->assertForbidden();

        expect(Order::query()->count())->toBe(0);
    });
});
