<?php

declare(strict_types=1);

namespace App\Actions\Shared;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class GenerateDocumentNumberAction
{
    /**
     * Buat nomor dokumen berurutan harian: {PREFIX}-{YYYYMMDD}-{XXXX}.
     *
     * Dipanggil di dalam transaksi pemanggil agar kunci advisory (per prefix + tanggal)
     * bertahan hingga baris dokumen tersimpan, sehingga dua kasir tidak mendapat nomor sama.
     *
     * @param  string  $prefix  Contoh: "TRX", "INV-KTR", "PAY".
     * @param  string  $table  Nama tabel yang menyimpan nomor dokumen.
     * @param  string  $column  Kolom nomor dokumen pada tabel tersebut.
     * @param  CarbonInterface|null  $date  Tanggal dokumen (default: hari ini).
     * @param  int  $padding  Lebar nomor urut.
     */
    public function execute(
        string $prefix,
        string $table,
        string $column,
        ?CarbonInterface $date = null,
        int $padding = 4,
    ): string {
        $stamp = ($date ?? now())->format('Ymd');
        $base = "{$prefix}-{$stamp}-";

        return DB::transaction(function () use ($base, $table, $column, $padding): string {
            DB::select('select pg_advisory_xact_lock(hashtext(?))', [$base]);

            $latest = DB::table($table)
                ->where($column, 'like', $base.'%')
                ->orderByDesc($column)
                ->value($column);

            $sequence = is_string($latest)
                ? ((int) substr($latest, strlen($base))) + 1
                : 1;

            return $base.str_pad((string) $sequence, $padding, '0', STR_PAD_LEFT);
        });
    }
}
