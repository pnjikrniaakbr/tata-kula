<?php

declare(strict_types=1);

use App\Enums\RawMaterialCategory;
use App\Livewire\Procurement\RawMaterialInventoryTable;
use App\Models\RawMaterial;
use App\Models\RawMaterialPriceLog;
use App\Models\UnitConversion;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->owner = User::factory()->owner()->create();
    $this->kitchen = User::factory()->kitchen()->create();
    $this->cashier = User::factory()->cashier()->create();
});

describe('access control', function () {
    it('lets owner and kitchen open the inventory page', function (string $role) {
        $user = $role === 'owner' ? $this->owner : $this->kitchen;

        $this->actingAs($user)
            ->get(route('inventory.index'))
            ->assertOk()
            ->assertSee('Bahan Baku Dapur');
    })->with(['owner', 'kitchen']);

    it('forbids cashier role with HTTP 403', function () {
        $this->actingAs($this->cashier)
            ->get(route('inventory.index'))
            ->assertForbidden();
    });

    it('redirects guests to login', function () {
        $this->get(route('inventory.index'))->assertRedirect(route('login'));
    });

    it('rejects livewire mount and direct calls from cashier', function () {
        Livewire::actingAs($this->cashier)
            ->test(RawMaterialInventoryTable::class)
            ->assertForbidden();
    });

    it('renders sidebar and dashboard links for owner and kitchen, but hides from cashier', function () {
        $this->actingAs($this->owner)
            ->get(route('dashboard'))
            ->assertSee(route('inventory.index'), false)
            ->assertSee('data-test="nav-inventory"', false);

        $this->actingAs($this->kitchen)
            ->get(route('dashboard'))
            ->assertSee(route('inventory.index'), false)
            ->assertSee('data-test="nav-inventory"', false);

        $this->actingAs($this->cashier)
            ->get(route('dashboard'))
            ->assertDontSee(route('inventory.index'), false)
            ->assertDontSee('data-test="nav-inventory"', false);
    });
});

describe('search and filter', function () {
    it('filters raw materials by search keyword in code or name', function () {
        $ayam = RawMaterial::factory()->create([
            'code' => 'MAT-KPL-01',
            'name' => 'Kepala Ayam',
            'category' => RawMaterialCategory::UNGGAS,
        ]);
        $beras = RawMaterial::factory()->create([
            'code' => 'MAT-TPG-01',
            'name' => 'Tepung Terigu',
            'category' => RawMaterialCategory::SEMBAKO,
        ]);

        Livewire::actingAs($this->kitchen)
            ->test(RawMaterialInventoryTable::class)
            ->set('search', 'TPG')
            ->assertSee('MAT-TPG-01')
            ->assertDontSee('MAT-KPL-01')
            ->set('search', 'Kepala')
            ->assertSee('MAT-KPL-01')
            ->assertDontSee('MAT-TPG-01');
    });

    it('filters raw materials by category dropdown', function () {
        $daging = RawMaterial::factory()->create([
            'code' => 'MAT-SAP-01',
            'name' => 'Daging Sapi Paha',
            'category' => RawMaterialCategory::DAGING,
        ]);
        $bumbu = RawMaterial::factory()->create([
            'code' => 'MAT-BMB-01',
            'name' => 'Bawang Merah Brebes',
            'category' => RawMaterialCategory::BUMBU,
        ]);

        Livewire::actingAs($this->owner)
            ->test(RawMaterialInventoryTable::class)
            ->set('categoryFilter', RawMaterialCategory::DAGING->value)
            ->assertSee('MAT-SAP-01')
            ->assertDontSee('MAT-BMB-01')
            ->set('categoryFilter', RawMaterialCategory::BUMBU->value)
            ->assertSee('MAT-BMB-01')
            ->assertDontSee('MAT-SAP-01');
    });

    it('renders semantic stock status badges correctly', function () {
        $safe = RawMaterial::factory()->create([
            'code' => 'MAT-SFE-01',
            'name' => 'Bahan Aman',
            'min_stock' => '100.00',
            'current_stock' => '500.00',
        ]);
        $low = RawMaterial::factory()->create([
            'code' => 'MAT-LOW-01',
            'name' => 'Bahan Menipis',
            'min_stock' => '500.00',
            'current_stock' => '200.00',
        ]);
        $out = RawMaterial::factory()->create([
            'code' => 'MAT-OUT-01',
            'name' => 'Bahan Habis',
            'min_stock' => '500.00',
            'current_stock' => '0.00',
        ]);

        expect($safe->stockStatus())->toBe('safe')
            ->and($safe->stockStatusLabel())->toBe('Aman')
            ->and($safe->stockStatusColor())->toBe('emerald')
            ->and($low->stockStatus())->toBe('low_stock')
            ->and($low->stockStatusLabel())->toBe('Menipis')
            ->and($low->stockStatusColor())->toBe('amber')
            ->and($out->stockStatus())->toBe('out_of_stock')
            ->and($out->stockStatusLabel())->toBe('Habis')
            ->and($out->stockStatusColor())->toBe('rose');

        Livewire::actingAs($this->kitchen)
            ->test(RawMaterialInventoryTable::class)
            ->assertSee('Aman')
            ->assertSee('Menipis')
            ->assertSee('Habis');
    });
});

describe('validation', function () {
    it('validates raw material code regex pattern ^MAT-[A-Z]{3}-\d{2}$', function (string $invalidCode) {
        Livewire::actingAs($this->owner)
            ->test(RawMaterialInventoryTable::class)
            ->call('create')
            ->set('code', $invalidCode)
            ->set('name', 'Bahan Tes')
            ->set('category', RawMaterialCategory::UNGGAS->value)
            ->set('standard_unit', 'gram')
            ->set('purchase_unit', 'kg')
            ->set('conversion_factor', '1000.0000')
            ->set('min_stock', '500.00')
            ->set('current_purchase_price', '30000.00')
            ->call('save')
            ->assertHasErrors(['code' => 'regex']);
    })->with([
        'mat-aym-01',    // huruf kecil
        'MAT-AY-01',     // 2 huruf
        'MAT-AYAM-01',   // 4 huruf
        'MAT-AYM-1',     // 1 digit
        'AYM-01',        // tanpa prefix MAT-
        'MAT-123-01',    // angka di slug
    ]);

    it('rejects duplicate raw material code', function () {
        RawMaterial::factory()->create(['code' => 'MAT-DUP-01']);

        Livewire::actingAs($this->kitchen)
            ->test(RawMaterialInventoryTable::class)
            ->call('create')
            ->set('code', 'MAT-DUP-01')
            ->set('name', 'Bahan Duplikat')
            ->set('category', RawMaterialCategory::BUMBU->value)
            ->set('standard_unit', 'gram')
            ->set('purchase_unit', 'kg')
            ->set('conversion_factor', '1000.0000')
            ->set('min_stock', '100.00')
            ->set('current_purchase_price', '15000.00')
            ->call('save')
            ->assertHasErrors(['code' => 'unique']);
    });

    it('allows keeping current code during edit', function () {
        $material = RawMaterial::factory()->create(['code' => 'MAT-KEE-01']);

        Livewire::actingAs($this->kitchen)
            ->test(RawMaterialInventoryTable::class)
            ->call('edit', $material->id)
            ->set('name', 'Nama Diperbarui')
            ->call('save')
            ->assertHasNoErrors();

        expect($material->fresh()->name)->toBe('Nama Diperbarui');
    });
});

describe('create and edit mutations', function () {
    it('creates raw material with dynamic conversion rows without creating price log', function () {
        Livewire::actingAs($this->kitchen)
            ->test(RawMaterialInventoryTable::class)
            ->call('create')
            ->set('code', 'MAT-TLR-02')
            ->set('name', 'Telur Bebek Mentah')
            ->set('category', RawMaterialCategory::SEMBAKO->value)
            ->set('standard_unit', 'butir')
            ->set('purchase_unit', 'peti')
            ->set('conversion_factor', '150.0000')
            ->set('min_stock', '50.00')
            ->set('current_stock', '300.00')
            ->set('current_purchase_price', '350000.00')
            ->call('addConversionRow')
            ->set('conversions.0.from_unit', 'tray')
            ->set('conversions.0.conversion_multiplier', '30.0000')
            ->call('save')
            ->assertHasNoErrors();

        $created = RawMaterial::query()->where('code', 'MAT-TLR-02')->firstOrFail();
        expect($created->name)->toBe('Telur Bebek Mentah')
            ->and($created->category)->toBe(RawMaterialCategory::SEMBAKO)
            ->and($created->current_stock)->toBe('300.00')
            ->and($created->current_purchase_price)->toBe('350000.00')
            ->and($created->priceLogs()->count())->toBe(0)
            ->and($created->unitConversions()->count())->toBe(1);

        $conversion = $created->unitConversions()->firstOrFail();
        expect($conversion->from_unit)->toBe('tray')
            ->and($conversion->to_unit)->toBe('butir')
            ->and($conversion->conversion_multiplier)->toBe('30.0000');
    });

    it('updates raw material master without altering current_stock', function () {
        $material = RawMaterial::factory()->create([
            'code' => 'MAT-STK-01',
            'current_stock' => '777.00',
            'min_stock' => '100.00',
        ]);

        Livewire::actingAs($this->owner)
            ->test(RawMaterialInventoryTable::class)
            ->call('edit', $material->id)
            ->set('name', 'Nama Baru Tetap Stok Sama')
            ->set('min_stock', '250.00')
            ->call('save')
            ->assertHasNoErrors();

        $fresh = $material->fresh();
        expect($fresh->name)->toBe('Nama Baru Tetap Stok Sama')
            ->and($fresh->min_stock)->toBe('250.00')
            ->and($fresh->current_stock)->toBe('777.00');
    });

    it('records price log when price changed during edit and ignores when price is unchanged', function () {
        $material = RawMaterial::factory()->create([
            'code' => 'MAT-PRC-01',
            'current_purchase_price' => '40000.00',
        ]);

        // Edit dengan harga sama -> tidak ada log
        Livewire::actingAs($this->owner)
            ->test(RawMaterialInventoryTable::class)
            ->call('edit', $material->id)
            ->set('name', 'Perubahan Tanpa Harga')
            ->call('save')
            ->assertHasNoErrors();

        expect(RawMaterialPriceLog::query()->where('raw_material_id', $material->id)->count())->toBe(0);

        // Edit dengan harga baru -> 1 log harga tercatat
        Livewire::actingAs($this->kitchen)
            ->test(RawMaterialInventoryTable::class)
            ->call('edit', $material->id)
            ->set('current_purchase_price', '45000.00')
            ->set('source_note', 'Pasar Kranji Naik')
            ->call('save')
            ->assertHasNoErrors();

        $logs = RawMaterialPriceLog::query()->where('raw_material_id', $material->id)->get();
        expect($logs)->toHaveCount(1)
            ->and($logs->first()->old_price)->toBe('40000.00')
            ->and($logs->first()->new_price)->toBe('45000.00')
            ->and($logs->first()->source_note)->toBe('Pasar Kranji Naik')
            ->and($logs->first()->recorded_by_user_id)->toBe($this->kitchen->id)
            ->and($material->fresh()->current_purchase_price)->toBe('45000.00');
    });

    it('syncs unit conversions during edit by adding and removing rows', function () {
        $material = RawMaterial::factory()->create([
            'standard_unit' => 'gram',
        ]);
        UnitConversion::query()->create([
            'raw_material_id' => $material->id,
            'from_unit' => 'ons',
            'to_unit' => 'gram',
            'conversion_multiplier' => '100.0000',
        ]);

        Livewire::actingAs($this->owner)
            ->test(RawMaterialInventoryTable::class)
            ->call('edit', $material->id)
            ->assertCount('conversions', 1)
            ->call('removeConversionRow', 0)
            ->assertCount('conversions', 0)
            ->call('addConversionRow')
            ->set('conversions.0.from_unit', 'pon')
            ->set('conversions.0.conversion_multiplier', '500.0000')
            ->call('save')
            ->assertHasNoErrors();

        $conversions = $material->fresh()->unitConversions;
        expect($conversions)->toHaveCount(1)
            ->and($conversions->first()->from_unit)->toBe('pon')
            ->and($conversions->first()->conversion_multiplier)->toBe('500.0000');
    });

    it('loads and views price audit logs in modal', function () {
        $material = RawMaterial::factory()->create(['code' => 'MAT-LOG-01', 'name' => 'Bahan Riwayat']);
        RawMaterialPriceLog::query()->create([
            'raw_material_id' => $material->id,
            'old_price' => '10000.00',
            'new_price' => '12000.00',
            'source_note' => 'Inflasi Pasar Induk',
            'recorded_by_user_id' => $this->owner->id,
            'recorded_at' => now(),
        ]);

        Livewire::actingAs($this->kitchen)
            ->test(RawMaterialInventoryTable::class)
            ->call('viewLogs', $material->id)
            ->assertSet('viewingLogId', $material->id)
            ->assertSee('Inflasi Pasar Induk')
            ->assertSee($this->owner->name);
    });
});
