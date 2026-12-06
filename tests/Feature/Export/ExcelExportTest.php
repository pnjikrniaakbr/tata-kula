<?php

declare(strict_types=1);

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Livewire\Dashboard\DashboardOverview;
use App\Models\Customer;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\RawMaterial;
use App\Models\ReceivableLedger;
use App\Models\User;
use Carbon\CarbonImmutable;
use Livewire\Livewire;
use Spatie\SimpleExcel\SimpleExcelReader;
use Symfony\Component\HttpFoundation\StreamedResponse;

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-11-15 12:00:00'));
});

/**
 * Baca seluruh baris dari stream download Response Excel.
 *
 * @return array<int, array<string, mixed>>
 */
function readExcelRowsFromResponse(StreamedResponse $response): array
{
    $temp = tempnam(sys_get_temp_dir(), 'test_read_xlsx_');
    if ($temp === false) {
        throw new RuntimeException('Gagal membuat berkas sementara.');
    }

    $xlsxPath = $temp.'.xlsx';
    @unlink($temp);

    ob_start();
    $response->sendContent();
    $binary = (string) ob_get_clean();

    file_put_contents($xlsxPath, $binary);

    try {
        return SimpleExcelReader::create($xlsxPath, 'xlsx')->getRows()->toArray();
    } finally {
        @unlink($xlsxPath);
    }
}

it('mengizinkan owner mengunduh laporan mutasi penjualan dengan header dan data kalkulasi benar', function (): void {
    $owner = User::factory()->owner()->create();
    $cashier = User::factory()->cashier()->create(['name' => 'Siti Kasir']);
    $menu = Menu::factory()->create(['name' => 'Nasi Ayam Goreng']);

    $order = Order::factory()->create([
        'status' => OrderStatus::COMPLETED,
        'order_type' => OrderType::DINE_IN,
        'subtotal' => '50000.00',
        'discount_amount' => '5000.00',
        'final_amount' => '45000.00',
        'amount_paid' => '50000.00',
        'change_due' => '5000.00',
        'cashier_user_id' => $cashier->id,
        'created_at' => '2026-11-15 10:00:00',
    ]);

    OrderItem::factory()->create([
        'order_id' => $order->id,
        'menu_id' => $menu->id,
        'quantity' => '2.00',
        'unit_price' => '25000.00',
        'unit_hpp' => '12000.00',
        'subtotal_price' => '50000.00',
    ]);

    // Order berstatus selain COMPLETED dilarang masuk
    Order::factory()->create([
        'status' => OrderStatus::CANCELLED,
        'created_at' => '2026-11-15 11:00:00',
    ]);

    $response = $this->actingAs($owner)->get(route('exports.sales-mutation', [
        'start_date' => '2026-11-01',
        'end_date' => '2026-11-30',
    ]));

    $response->assertOk();
    expect($response->headers->get('content-type'))->toBe('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    expect($response->headers->get('content-disposition'))->toContain('mutasi-penjualan-2026-11-01-sd-2026-11-30.xlsx');

    /** @var StreamedResponse $baseResponse */
    $baseResponse = $response->baseResponse;
    $rows = readExcelRowsFromResponse($baseResponse);

    expect($rows)->toHaveCount(1);
    $first = $rows[0];
    expect($first)->toHaveKeys([
        'Tanggal',
        'No. Transaksi',
        'Tipe Pesanan',
        'Pelanggan',
        'Kasir',
        'Metode Bayar',
        'Status Bayar',
        'Subtotal',
        'Diskon',
        'Omzet',
        'HPP',
        'Laba Kotor',
    ]);
    expect($first['No. Transaksi'])->toBe($order->invoice_number);
    expect($first['Kasir'])->toBe('Siti Kasir');
    expect((float) $first['Omzet'])->toEqualWithDelta(45000.0, 0.01);
    expect((float) $first['HPP'])->toEqualWithDelta(24000.0, 0.01); // 2 x 12.000
    expect((float) $first['Laba Kotor'])->toEqualWithDelta(21000.0, 0.01); // 45.000 - 24.000
});

it('mengizinkan owner mengunduh laporan inventaris bahan baku dapur', function (): void {
    $owner = User::factory()->owner()->create();

    RawMaterial::factory()->create([
        'code' => 'MAT-AYM-01',
        'name' => 'Ayam Broiler Utuh',
        'current_stock' => '25.5000',
        'standard_unit' => 'ekor',
        'min_stock' => '10.0000',
        'purchase_unit' => 'ekor',
        'current_purchase_price' => '35000.00',
    ]);

    $response = $this->actingAs($owner)->get(route('exports.raw-materials'));

    $response->assertOk();
    expect($response->headers->get('content-type'))->toBe('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    expect($response->headers->get('content-disposition'))->toContain('inventaris-bahan-2026-11-15.xlsx');

    /** @var StreamedResponse $baseResponse */
    $baseResponse = $response->baseResponse;
    $rows = readExcelRowsFromResponse($baseResponse);

    expect($rows)->toHaveCount(1);
    $first = $rows[0];
    expect($first)->toHaveKeys([
        'Kode',
        'Nama Bahan',
        'Kategori',
        'Stok Saat Ini',
        'Satuan',
        'Stok Minimum',
        'Status Stok',
        'Satuan Beli',
        'Harga Beli Terakhir',
    ]);
    expect($first['Kode'])->toBe('MAT-AYM-01');
    expect($first['Nama Bahan'])->toBe('Ayam Broiler Utuh');
    expect((float) $first['Stok Saat Ini'])->toEqualWithDelta(25.5, 0.001);
});

it('mengizinkan owner mengunduh buku besar piutang pelanggan', function (): void {
    $owner = User::factory()->owner()->create(['name' => 'Pak Elan']);
    $customer = Customer::factory()->create([
        'code' => 'CUST-001',
        'name' => 'PT Maju Bersama',
        'company_name' => 'PT Maju Bersama Tbk',
    ]);

    ReceivableLedger::factory()->create([
        'customer_id' => $customer->id,
        'amount' => '1500000.00',
        'balance_after' => '1500000.00',
        'reference_number' => 'INV-KTR-20261115-0001',
        'recorded_by_user_id' => $owner->id,
        'notes' => 'Pesanan katering nasi kotak',
    ]);

    $response = $this->actingAs($owner)->get(route('exports.receivables'));

    $response->assertOk();
    expect($response->headers->get('content-type'))->toBe('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    expect($response->headers->get('content-disposition'))->toContain('buku-piutang-2026-11-15.xlsx');

    /** @var StreamedResponse $baseResponse */
    $baseResponse = $response->baseResponse;
    $rows = readExcelRowsFromResponse($baseResponse);

    expect($rows)->toHaveCount(1);
    $first = $rows[0];
    expect($first)->toHaveKeys([
        'Tanggal',
        'Kode Pelanggan',
        'Pelanggan',
        'Instansi',
        'Jenis',
        'No. Referensi',
        'Nominal',
        'Saldo Setelah',
        'Dicatat Oleh',
        'Catatan',
    ]);
    expect($first['Kode Pelanggan'])->toBe('CUST-001');
    expect($first['Pelanggan'])->toBe('PT Maju Bersama');
    expect((float) $first['Nominal'])->toEqualWithDelta(1500000.0, 0.01);
    expect($first['Dicatat Oleh'])->toBe('Pak Elan');
});

it('menolak akses non-owner (kasir dan dapur) dengan status 403 Forbidden', function (): void {
    $cashier = User::factory()->cashier()->create();
    $kitchen = User::factory()->kitchen()->create();

    $routes = [
        route('exports.sales-mutation'),
        route('exports.raw-materials'),
        route('exports.receivables'),
    ];

    foreach ($routes as $url) {
        $this->actingAs($cashier)->get($url)->assertForbidden();
        $this->actingAs($kitchen)->get($url)->assertForbidden();
    }
});

it('menampilkan tombol ekspor di dasbor hanya untuk peran owner', function (): void {
    $owner = User::factory()->owner()->create();
    $cashier = User::factory()->cashier()->create();
    $kitchen = User::factory()->kitchen()->create();

    Livewire::actingAs($owner)
        ->test(DashboardOverview::class)
        ->assertSee('data-test="export-panel"', false)
        ->assertSee('data-test="export-sales"', false)
        ->assertSee('data-test="export-raw-materials"', false)
        ->assertSee('data-test="export-receivables"', false);

    Livewire::actingAs($cashier)
        ->test(DashboardOverview::class)
        ->assertDontSee('data-test="export-panel"', false)
        ->assertDontSee('data-test="export-sales"', false);

    Livewire::actingAs($kitchen)
        ->test(DashboardOverview::class)
        ->assertDontSee('data-test="export-panel"', false)
        ->assertDontSee('data-test="export-sales"', false);
});

it('menghasilkan berkas xlsx valid dengan header lengkap meskipun belum ada baris data', function (): void {
    $owner = User::factory()->owner()->create();

    $expected = [
        route('exports.sales-mutation', ['start_date' => '2026-01-01', 'end_date' => '2026-01-02']) => 12,
        route('exports.raw-materials') => 9,
        route('exports.receivables') => 10,
    ];

    foreach ($expected as $url => $headerCount) {
        $response = $this->actingAs($owner)->get($url);
        $response->assertOk();

        /** @var StreamedResponse $baseResponse */
        $baseResponse = $response->baseResponse;

        ob_start();
        $baseResponse->sendContent();
        $binary = (string) ob_get_clean();

        $path = tempnam(sys_get_temp_dir(), 'test_empty_xlsx_').'.xlsx';
        file_put_contents($path, $binary);

        try {
            $zip = new ZipArchive;
            expect($zip->open($path, ZipArchive::CHECKCONS))->toBeTrue();
            expect($zip->locateName('[Content_Types].xml'))->not->toBeFalse();
            expect($zip->locateName('xl/workbook.xml'))->not->toBeFalse();
            $zip->close();

            $reader = SimpleExcelReader::create($path, 'xlsx');
            expect($reader->getHeaders())->toHaveCount($headerCount);
            expect($reader->getRows()->count())->toBe(0);
        } finally {
            @unlink($path);
        }
    }
});
