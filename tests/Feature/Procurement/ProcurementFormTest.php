<?php

declare(strict_types=1);

namespace Tests\Feature\Procurement;

use App\Livewire\Procurement\ProcurementForm;
use App\Livewire\Procurement\ProcurementIndex;
use App\Models\Menu;
use App\Models\Procurement;
use App\Models\RawMaterial;
use App\Models\RawMaterialPriceLog;
use App\Models\RecipeItem;
use App\Models\UnitConversion;
use App\Models\User;
use App\Services\Media\Contracts\MediaServiceInterface;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\Fakes\FakeMediaService;

beforeEach(function (): void {
    $this->owner = User::factory()->owner()->create();
    $this->kitchen = User::factory()->kitchen()->create();
    $this->cashier = User::factory()->cashier()->create();

    $this->fakeMedia = new FakeMediaService;
    app()->instance(MediaServiceInterface::class, $this->fakeMedia);

    $this->ayam = RawMaterial::factory()->create([
        'code' => 'MAT-AYM-01',
        'name' => 'Daging Ayam Broiler',
        'standard_unit' => 'gram',
        'purchase_unit' => 'kg',
        'conversion_factor' => '1000.0000',
        'current_stock' => '1000.00',
        'current_purchase_price' => '35000.00',
    ]);

    $this->telur = RawMaterial::factory()->create([
        'code' => 'MAT-TLR-01',
        'name' => 'Telur Ayam Negeri',
        'standard_unit' => 'butir',
        'purchase_unit' => 'kg',
        'conversion_factor' => '16.0000',
        'current_stock' => '50.00',
        'current_purchase_price' => '28000.00',
    ]);

    UnitConversion::factory()->create([
        'raw_material_id' => $this->telur->id,
        'from_unit' => 'peti',
        'to_unit' => 'butir',
        'conversion_multiplier' => '160.0000',
    ]);
});

describe('Otorisasi Akses Pengadaan', function (): void {
    it('mengizinkan akses form pengadaan untuk peran Owner dan Kitchen', function (): void {
        $this->actingAs($this->owner)
            ->get(route('procurements.create'))
            ->assertOk();

        $this->actingAs($this->kitchen)
            ->get(route('procurements.create'))
            ->assertOk();
    });

    it('mengizinkan akses riwayat pengadaan untuk peran Owner dan Kitchen', function (): void {
        $this->actingAs($this->owner)
            ->get(route('procurements.index'))
            ->assertOk();

        $this->actingAs($this->kitchen)
            ->get(route('procurements.index'))
            ->assertOk();
    });

    it('menolak peran Kasir dengan status HTTP 403', function (): void {
        $this->actingAs($this->cashier)
            ->get(route('procurements.create'))
            ->assertForbidden();

        $this->actingAs($this->cashier)
            ->get(route('procurements.index'))
            ->assertForbidden();
    });
});

describe('Validasi Form Pengadaan Belanja', function (): void {
    it('memvalidasi field wajib saat submit form', function (): void {
        Livewire::actingAs($this->kitchen)->test(ProcurementForm::class)
            ->set('purchase_date', '')
            ->set('supplier_name', '')
            ->set('items', [])
            ->call('save')
            ->assertHasErrors([
                'purchase_date' => 'required',
                'supplier_name' => 'required',
                'items' => 'required',
            ]);
    });

    it('memvalidasi bahwa bahan baku wajib dipilih serta kuantitas dan harga harus lebih dari nol', function (): void {
        Livewire::actingAs($this->kitchen)->test(ProcurementForm::class)
            ->set('items', [
                [
                    'raw_material_id' => null,
                    'quantity' => '0',
                    'unit' => '',
                    'unit_price' => '-500',
                ],
            ])
            ->call('save')
            ->assertHasErrors([
                'items.0.raw_material_id',
                'items.0.quantity',
                'items.0.unit_price',
            ]);
    });

    it('menolak berkas nota yang bukan gambar atau melebihi batas ukuran', function (): void {
        $invalidFile = UploadedFile::fake()->create('nota.pdf', 100, 'application/pdf');

        Livewire::actingAs($this->kitchen)->test(ProcurementForm::class)
            ->set('supplier_name', 'Toko Berkah')
            ->set('items', [
                [
                    'raw_material_id' => $this->ayam->id,
                    'quantity' => '2',
                    'unit' => 'kg',
                    'unit_price' => '35000',
                ],
            ])
            ->set('receipt', $invalidFile)
            ->call('save')
            ->assertHasErrors(['receipt']);
    });
});

describe('Eksekusi Pengadaan Belanja Dapur & Mutasi Stok/Harga', function (): void {
    it('dapat menambah dan menghapus baris bahan pada formulir', function (): void {
        Livewire::actingAs($this->kitchen)->test(ProcurementForm::class)
            ->assertCount('items', 1)
            ->call('addRow')
            ->assertCount('items', 2)
            ->call('removeRow', 0)
            ->assertCount('items', 1);
    });

    it('otomatis mengisi satuan default dan harga saat bahan baku dipilih', function (): void {
        Livewire::actingAs($this->kitchen)->test(ProcurementForm::class)
            ->set('items.0.raw_material_id', $this->ayam->id)
            ->assertSet('items.0.unit', 'kg')
            ->assertSet('items.0.unit_price', '35000.00');
    });

    it('mendeteksi kenaikan harga satuan dan menghitung perkiraan menu terdampak', function (): void {
        $menu = Menu::factory()->create([
            'name' => 'Ayam Goreng Lengkuas',
            'overhead_percentage' => '10.00',
            'target_margin_percentage' => '35.00',
            'current_hpp' => '8000.00',
            'selling_price' => '20000.00',
        ]);

        RecipeItem::factory()->create([
            'menu_id' => $menu->id,
            'raw_material_id' => $this->ayam->id,
            'quantity_needed' => '200.0000',
            'unit' => 'gram',
            'subtotal_cost' => '7000.00',
        ]);

        $testable = Livewire::actingAs($this->kitchen)->test(ProcurementForm::class)
            ->set('items.0.raw_material_id', $this->ayam->id)
            ->set('items.0.unit', 'kg')
            ->set('items.0.unit_price', '40000.00'); // harga naik dari 35000

        $lines = $testable->get('lines');
        expect($lines[0]['price_changed'])->toBeTrue()
            ->and($lines[0]['direction'])->toBe('up')
            ->and($lines[0]['old_price'])->toBe('35000.00')
            ->and($lines[0]['new_price'])->toBe('40000.00')
            ->and($lines[0]['impacted_menus'])->toBe(1);
    });

    it('berhasil menyimpan belanja pasar, menambah stok bahan, mengunggah nota, dan mencatat riwayat harga', function (): void {
        $receipt = UploadedFile::fake()->image('nota_pasar.jpg', 800, 600);

        Livewire::actingAs($this->kitchen)->test(ProcurementForm::class)
            ->set('purchase_date', '2026-11-08')
            ->set('supplier_name', 'Lapak Daging Berkah')
            ->set('notes', 'Belanja rutin pagi')
            ->set('receipt', $receipt)
            ->set('items', [
                [
                    'raw_material_id' => $this->ayam->id,
                    'quantity' => '5.00',
                    'unit' => 'kg',
                    'unit_price' => '38000.00', // harga naik dari 35.000
                ],
                [
                    'raw_material_id' => $this->telur->id,
                    'quantity' => '1.00',
                    'unit' => 'peti', // 160 butir konversi
                    'unit_price' => '280000.00',
                ],
            ])
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('procurements.index'));

        // Verifikasi dokumen procurement tersimpan
        $procurement = Procurement::query()->where('supplier_name', 'Lapak Daging Berkah')->first();
        expect($procurement)->not->toBeNull()
            ->and($procurement->invoice_code)->toMatch('/^PRC-\d{8}-\d{4}$/')
            ->and($procurement->items)->toHaveCount(2)
            ->and($procurement->receipt_image_url)->not->toBeNull();

        $this->fakeMedia->assertUploadedTo('tata-kula/receipts');

        // Verifikasi stok fisik ayam bertambah: 1000 + (5 * 1000) = 6000 gram
        $this->ayam->refresh();
        expect((float) $this->ayam->current_stock)->toBe(6000.0)
            ->and((float) $this->ayam->current_purchase_price)->toBe(38000.0);

        // Verifikasi stok fisik telur bertambah: 50 + (1 * 160) = 210 butir
        $this->telur->refresh();
        expect((float) $this->telur->current_stock)->toBe(210.0);

        // Verifikasi log perubahan harga ayam tercatat
        $priceLog = RawMaterialPriceLog::query()->where('raw_material_id', $this->ayam->id)->latest('id')->first();
        expect($priceLog)->not->toBeNull()
            ->and((float) $priceLog->old_price)->toBe(35000.0)
            ->and((float) $priceLog->new_price)->toBe(38000.0)
            ->and($priceLog->source_note)->toContain($procurement->invoice_code);
    });
});

describe('Tabel Riwayat Pengadaan (ProcurementIndex)', function (): void {
    it('menampilkan daftar pengadaan dengan pencarian dan modal detail', function (): void {
        $procurement = Procurement::factory()->create([
            'invoice_code' => 'PRC-20261108-0001',
            'supplier_name' => 'Toko Sayur Segar Jaya',
            'purchase_date' => '2026-11-08',
            'total_amount' => '150000.00',
            'recorded_by_user_id' => $this->kitchen->id,
            'receipt_image_url' => 'https://res.cloudinary.com/demo/image/upload/tata-kula/receipts/test.webp',
        ]);

        Livewire::actingAs($this->kitchen)->test(ProcurementIndex::class)
            ->assertSee('PRC-20261108-0001')
            ->assertSee('Toko Sayur Segar Jaya')
            ->assertSee('150.000')
            ->set('search', 'Segar Jaya')
            ->assertSee('PRC-20261108-0001')
            ->set('search', 'Tidak Ada')
            ->assertDontSee('PRC-20261108-0001')
            ->call('showDetail', $procurement->id)
            ->assertSet('selectedProcurementId', $procurement->id)
            ->call('showReceipt', $procurement->receipt_image_url)
            ->assertSet('previewReceiptUrl', $procurement->receipt_image_url);
    });
});
