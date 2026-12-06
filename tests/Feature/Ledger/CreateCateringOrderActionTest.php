<?php

declare(strict_types=1);

namespace Tests\Feature\Ledger;

use App\Actions\Catering\CreateCateringOrderAction;
use App\Enums\LedgerType;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ProductionStatus;
use App\Models\Customer;
use App\Models\Menu;
use App\Models\Order;
use App\Models\RawMaterial;
use App\Models\RecipeItem;
use App\Models\User;
use Illuminate\Validation\ValidationException;

beforeEach(function (): void {
    $this->cashier = User::factory()->cashier()->create();

    $this->ayam = RawMaterial::factory()->create([
        'code' => 'MAT-AYM-01',
        'name' => 'Ayam Ras Segar',
        'standard_unit' => 'gram',
        'purchase_unit' => 'kg',
        'conversion_factor' => '1000.0000',
        'current_purchase_price' => '38000.00',
        'current_stock' => '10000.00',
    ]);

    $this->menu = Menu::factory()->create([
        'name' => 'Paket Nasi Kotak Ayam Bakar',
        'selling_price' => '25000.00',
        'current_hpp' => '12000.00',
        'is_active' => true,
    ]);

    RecipeItem::factory()->create([
        'menu_id' => $this->menu->id,
        'raw_material_id' => $this->ayam->id,
        'quantity_needed' => '200.0000',
        'unit' => 'gram',
        'subtotal_cost' => '7600.00',
    ]);

    $this->customer = Customer::factory()->create([
        'name' => 'PT Maju Bersama',
        'credit_limit' => '10000000.00',
        'current_balance' => '0.00',
    ]);
});

describe('CreateCateringOrderAction', function (): void {
    it('berhasil membuat pesanan katering kasbon penuh, mencatat mutasi debit, dan memotong stok bahan baku', function (): void {
        $action = app(CreateCateringOrderAction::class);

        $cateringOrder = $action->execute($this->cashier, [
            'customer_id' => $this->customer->id,
            'event_date' => '2026-11-20',
            'delivery_time' => '11:30',
            'delivery_address' => 'Gedung Wisma Antara Lt. 5, Jakarta Pusat',
            'total_pax' => 10,
            'items' => [
                [
                    'menu_id' => $this->menu->id,
                    'quantity' => 10,
                    'notes' => 'Sambal dipisah',
                ],
            ],
            'discount_amount' => '0.00',
            'payment_method' => PaymentMethod::TRANSFER,
            'dp_amount' => '0.00',
            'due_date' => '2026-11-25',
            'notes' => 'Pesanan makan siang rapat direksi',
        ]);

        $order = $cateringOrder->order;

        expect($order->order_type)->toBe(OrderType::CATERING)
            ->and($order->invoice_number)->toStartWith('INV-KTR-')
            ->and($order->subtotal)->toBe('250000.00')
            ->and($order->final_amount)->toBe('250000.00')
            ->and($order->payment_status)->toBe(PaymentStatus::UNPAID)
            ->and($cateringOrder->total_pax)->toBe('10.00')
            ->and($cateringOrder->remaining_balance)->toBe('250000.00')
            ->and($cateringOrder->dp_amount)->toBe('0.00')
            ->and($cateringOrder->production_status)->toBe(ProductionStatus::PENDING);

        // Verifikasi saldo customer diperbarui
        expect($this->customer->fresh()->current_balance)->toBe('250000.00');

        // Verifikasi mutasi debit pada buku besar
        $ledgerEntries = $this->customer->ledgerEntries;
        expect($ledgerEntries)->toHaveCount(1)
            ->and($ledgerEntries->first()->transaction_type)->toBe(LedgerType::DEBIT)
            ->and($ledgerEntries->first()->amount)->toBe('250000.00')
            ->and($ledgerEntries->first()->balance_after)->toBe('250000.00')
            ->and($ledgerEntries->first()->reference_number)->toBe($order->invoice_number);

        // Verifikasi pemotongan stok bahan baku (10 porsi * 200 gram = 2000 gram, stok 10000 -> 8000)
        expect($this->ayam->fresh()->current_stock)->toBe('8000.00');
    });

    it('menolak pesanan katering jika tagihan baru melebihi batas limit kredit pelanggan', function (): void {
        $this->customer->update([
            'credit_limit' => '1000000.00',
            'current_balance' => '800000.00',
        ]);

        $action = app(CreateCateringOrderAction::class);

        // Tagihan 40 porsi * 25.000 = 1.000.000, projected = 800.000 + 1.000.000 = 1.800.000 > 1.000.000
        expect(fn () => $action->execute($this->cashier, [
            'customer_id' => $this->customer->id,
            'event_date' => '2026-11-20',
            'delivery_time' => '12:00',
            'delivery_address' => 'Jl. Kebon Sirih No. 12',
            'total_pax' => 40,
            'items' => [
                ['menu_id' => $this->menu->id, 'quantity' => 40],
            ],
            'dp_amount' => '0.00',
        ]))->toThrow(ValidationException::class);

        // Memastikan tidak ada order yang tersimpan di database
        expect(Order::query()->count())->toBe(0)
            ->and($this->customer->fresh()->current_balance)->toBe('800000.00');
    });

    it('mengizinkan pesanan jika uang muka (DP) membuat sisa tagihan baru di bawah limit kredit', function (): void {
        $this->customer->update([
            'credit_limit' => '1000000.00',
            'current_balance' => '800000.00',
        ]);

        $action = app(CreateCateringOrderAction::class);

        // Tagihan 40 porsi * 25.000 = 1.000.000, DP = 850.000. Sisa tagihan baru = 150.000
        // Projected balance = 800.000 + 150.000 = 950.000 <= 1.000.000
        $cateringOrder = $action->execute($this->cashier, [
            'customer_id' => $this->customer->id,
            'event_date' => '2026-11-20',
            'delivery_time' => '12:00',
            'delivery_address' => 'Jl. Kebon Sirih No. 12',
            'total_pax' => 40,
            'items' => [
                ['menu_id' => $this->menu->id, 'quantity' => 40],
            ],
            'dp_amount' => '850000.00',
            'dp_payment_method' => PaymentMethod::TRANSFER,
        ]);

        $order = $cateringOrder->order;

        expect($order->payment_status)->toBe(PaymentStatus::PARTIAL)
            ->and($order->amount_paid)->toBe('850000.00')
            ->and($cateringOrder->dp_amount)->toBe('850000.00')
            ->and($cateringOrder->remaining_balance)->toBe('150000.00')
            ->and($this->customer->fresh()->current_balance)->toBe('950000.00');

        // Memastikan ada 2 mutasi ledger: DEBIT 1.000.000 dan KREDIT DP 850.000
        $entries = $this->customer->ledgerEntries()->orderBy('id')->get();
        expect($entries)->toHaveCount(2)
            ->and($entries[0]->transaction_type)->toBe(LedgerType::DEBIT)
            ->and($entries[0]->amount)->toBe('1000000.00')
            ->and($entries[1]->transaction_type)->toBe(LedgerType::CREDIT)
            ->and($entries[1]->amount)->toBe('850000.00');
    });

    it('berhasil memproses pesanan katering lunas penuh saat dipesan', function (): void {
        $action = app(CreateCateringOrderAction::class);

        $cateringOrder = $action->execute($this->cashier, [
            'customer_id' => $this->customer->id,
            'event_date' => '2026-11-22',
            'delivery_time' => '10:00',
            'delivery_address' => 'Jl. Thamrin No. 1',
            'total_pax' => 10,
            'items' => [
                ['menu_id' => $this->menu->id, 'quantity' => 10],
            ],
            'dp_amount' => '250000.00',
        ]);

        $order = $cateringOrder->order;

        expect($order->payment_status)->toBe(PaymentStatus::PAID)
            ->and($order->amount_paid)->toBe('250000.00')
            ->and($cateringOrder->remaining_balance)->toBe('0.00')
            ->and($this->customer->fresh()->current_balance)->toBe('0.00');
    });

    it('menolak jika daftar item pesanan katering kosong', function (): void {
        $action = app(CreateCateringOrderAction::class);

        expect(fn () => $action->execute($this->cashier, [
            'customer_id' => $this->customer->id,
            'event_date' => '2026-11-20',
            'delivery_time' => '12:00',
            'delivery_address' => 'Gedung Kesenian',
            'total_pax' => 10,
            'items' => [],
        ]))->toThrow(ValidationException::class);
    });

    it('menolak jika nominal DP melebihi total tagihan pesanan', function (): void {
        $action = app(CreateCateringOrderAction::class);

        expect(fn () => $action->execute($this->cashier, [
            'customer_id' => $this->customer->id,
            'event_date' => '2026-11-20',
            'delivery_time' => '12:00',
            'delivery_address' => 'Gedung Kesenian',
            'total_pax' => 10,
            'items' => [
                ['menu_id' => $this->menu->id, 'quantity' => 10],
            ],
            'dp_amount' => '300000.00', // Total hanya 250.000
        ]))->toThrow(ValidationException::class);
    });
});
