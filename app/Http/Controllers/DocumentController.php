<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\CateringOrder;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Export\PdfReportService;
use Illuminate\Http\Response;

class DocumentController extends Controller
{
    public function __construct(
        protected PdfReportService $pdfReportService,
    ) {}

    /**
     * Unduh / cetak invoice katering A4.
     */
    public function cateringInvoice(CateringOrder $cateringOrder): Response
    {
        return $this->pdfReportService->cateringInvoice($cateringOrder);
    }

    /**
     * Unduh / cetak bukti kuitansi pembayaran A4.
     */
    public function paymentReceipt(Payment $payment): Response
    {
        return $this->pdfReportService->paymentReceipt($payment);
    }

    /**
     * Unduh / cetak nota pesanan A4.
     */
    public function orderNote(Order $order): Response
    {
        return $this->pdfReportService->orderNote($order);
    }
}
