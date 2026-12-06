<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Export\ExcelExportService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function __construct(
        protected ExcelExportService $excelExportService,
    ) {}

    /**
     * Unduh laporan mutasi penjualan (.xlsx).
     */
    public function salesMutation(Request $request): StreamedResponse
    {
        $validated = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        $start = isset($validated['start_date'])
            ? CarbonImmutable::parse((string) $validated['start_date'])
            : CarbonImmutable::now()->startOfMonth();

        $end = isset($validated['end_date'])
            ? CarbonImmutable::parse((string) $validated['end_date'])
            : CarbonImmutable::now()->endOfDay();

        return $this->excelExportService->salesMutation($start, $end);
    }

    /**
     * Unduh laporan inventaris bahan baku dapur (.xlsx).
     */
    public function rawMaterialInventory(): StreamedResponse
    {
        return $this->excelExportService->rawMaterialInventory();
    }

    /**
     * Unduh buku besar piutang pelanggan (.xlsx).
     */
    public function receivablesLedger(): StreamedResponse
    {
        return $this->excelExportService->receivablesLedger();
    }
}
