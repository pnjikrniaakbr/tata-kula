<?php

declare(strict_types=1);

namespace App\Services\Export;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\RawMaterial;
use App\Models\ReceivableLedger;
use BcMath\Number;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Closure;
use Spatie\SimpleExcel\SimpleExcelWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExcelExportService
{
    private const string XLSX_MIME = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

    /** @var list<string> */
    private const array SALES_HEADERS = [
        'Tanggal', 'No. Transaksi', 'Tipe Pesanan', 'Pelanggan', 'Kasir', 'Metode Bayar',
        'Status Bayar', 'Subtotal', 'Diskon', 'Omzet', 'HPP', 'Laba Kotor',
    ];

    /** @var list<string> */
    private const array INVENTORY_HEADERS = [
        'Kode', 'Nama Bahan', 'Kategori', 'Stok Saat Ini', 'Satuan', 'Stok Minimum',
        'Status Stok', 'Satuan Beli', 'Harga Beli Terakhir',
    ];

    /** @var list<string> */
    private const array LEDGER_HEADERS = [
        'Tanggal', 'Kode Pelanggan', 'Pelanggan', 'Instansi', 'Jenis', 'No. Referensi',
        'Nominal', 'Saldo Setelah', 'Dicatat Oleh', 'Catatan',
    ];

    /**
     * Unduh mutasi penjualan (order COMPLETED) pada rentang tanggal, lengkap dengan HPP & laba kotor per transaksi.
     */
    public function salesMutation(CarbonInterface $startDate, CarbonInterface $endDate): StreamedResponse
    {
        $start = CarbonImmutable::instance($startDate)->startOfDay();
        $end = CarbonImmutable::instance($endDate)->endOfDay();
        $filename = sprintf('mutasi-penjualan-%s-sd-%s.xlsx', $start->toDateString(), $end->toDateString());

        return $this->download($filename, function (SimpleExcelWriter $writer) use ($start, $end): void {
            $writer->addHeader(self::SALES_HEADERS);

            $cogsSubquery = OrderItem::query()
                ->selectRaw('COALESCE(SUM(unit_hpp * quantity), 0)')
                ->whereColumn('order_items.order_id', 'orders.id');

            $orders = Order::query()
                ->select('orders.*')
                ->selectSub($cogsSubquery, 'cogs_total')
                ->with(['cashier:id,name', 'cateringOrder.customer:id,name'])
                ->where('status', OrderStatus::COMPLETED)
                ->whereBetween('created_at', [$start, $end])
                ->lazyById(200);

            foreach ($orders as $order) {
                $cogs = $this->decimal($order->getAttribute('cogs_total'));
                $grossProfit = (new Number($order->final_amount))->sub(new Number($cogs));

                $writer->addRow([
                    'Tanggal' => $order->created_at?->format('Y-m-d H:i:s') ?? '',
                    'No. Transaksi' => $order->invoice_number,
                    'Tipe Pesanan' => $order->order_type->label(),
                    'Pelanggan' => $order->cateringOrder?->customer->name ?? '-',
                    'Kasir' => $order->cashier->name,
                    'Metode Bayar' => $order->payment_method->label(),
                    'Status Bayar' => $order->payment_status->label(),
                    'Subtotal' => $this->cell($order->subtotal),
                    'Diskon' => $this->cell($order->discount_amount),
                    'Omzet' => $this->cell($order->final_amount),
                    'HPP' => $this->cell($cogs),
                    'Laba Kotor' => $this->cell($grossProfit->round(2)->value),
                ]);
            }
        });
    }

    /**
     * Unduh inventaris bahan baku dapur beserta status stok.
     */
    public function rawMaterialInventory(): StreamedResponse
    {
        $filename = sprintf('inventaris-bahan-%s.xlsx', now()->toDateString());

        return $this->download($filename, function (SimpleExcelWriter $writer): void {
            $writer->addHeader(self::INVENTORY_HEADERS);

            foreach (RawMaterial::query()->orderBy('name')->lazyById(200) as $material) {
                $writer->addRow([
                    'Kode' => $material->code,
                    'Nama Bahan' => $material->name,
                    'Kategori' => $material->category->label(),
                    'Stok Saat Ini' => $this->cell($material->current_stock),
                    'Satuan' => $material->standard_unit,
                    'Stok Minimum' => $this->cell($material->min_stock),
                    'Status Stok' => $material->stockStatusLabel(),
                    'Satuan Beli' => $material->purchase_unit,
                    'Harga Beli Terakhir' => $this->cell($material->current_purchase_price),
                ]);
            }
        });
    }

    /**
     * Unduh seluruh mutasi buku besar piutang (kasbon) pelanggan.
     */
    public function receivablesLedger(): StreamedResponse
    {
        $filename = sprintf('buku-piutang-%s.xlsx', now()->toDateString());

        return $this->download($filename, function (SimpleExcelWriter $writer): void {
            $writer->addHeader(self::LEDGER_HEADERS);

            $entries = ReceivableLedger::query()
                ->with(['customer:id,code,name,company_name', 'recordedBy:id,name'])
                ->lazyById(200);

            foreach ($entries as $entry) {
                $writer->addRow([
                    'Tanggal' => $entry->created_at?->format('Y-m-d H:i:s') ?? '',
                    'Kode Pelanggan' => $entry->customer->code,
                    'Pelanggan' => $entry->customer->name,
                    'Instansi' => $entry->customer->company_name ?? '-',
                    'Jenis' => $entry->transaction_type->label(),
                    'No. Referensi' => $entry->reference_number,
                    'Nominal' => $this->cell($entry->amount),
                    'Saldo Setelah' => $this->cell($entry->balance_after),
                    'Dicatat Oleh' => $entry->recordedBy->name,
                    'Catatan' => $entry->notes ?? '',
                ]);
            }
        });
    }

    /**
     * Tulis berkas ke file sementara (baris dialirkan oleh lazy cursor, memori tetap rendah), lalu alirkan ke klien.
     *
     * @param  Closure(SimpleExcelWriter): void  $fill
     */
    private function download(string $filename, Closure $fill): StreamedResponse
    {
        return response()->streamDownload(function () use ($fill): void {
            $path = tempnam(sys_get_temp_dir(), 'tatakula-xlsx-');

            if ($path === false) {
                abort(500, 'Gagal membuat berkas ekspor sementara.');
            }

            try {
                $writer = SimpleExcelWriter::create($path, 'xlsx');
                $fill($writer);
                $writer->close();

                readfile($path);
            } finally {
                @unlink($path);
            }
        }, $filename, ['Content-Type' => self::XLSX_MIME]);
    }

    /**
     * Normalisasi nilai kolom agregat DB menjadi string numerik.
     *
     * @return numeric-string
     */
    private function decimal(mixed $value): string
    {
        return is_numeric($value) ? (string) $value : '0';
    }

    /**
     * Nilai sel numerik Excel. Satu-satunya titik konversi ke float (batas format xlsx);
     * seluruh kalkulasi sebelumnya memakai BcMath.
     *
     * @param  numeric-string  $value
     */
    private function cell(string $value): float
    {
        return (float) $value;
    }
}
