<?php

declare(strict_types=1);

namespace App\Services\Export;

use App\Models\CateringOrder;
use App\Models\Order;
use App\Models\Payment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

class PdfReportService
{
    /**
     * Cetak dokumen resmi Invoice Katering ukuran A4.
     */
    public function cateringInvoice(CateringOrder $cateringOrder): Response
    {
        $cateringOrder->loadMissing([
            'order.items.menu',
            'order.cashier',
            'customer',
            'payments.recordedBy',
        ]);

        $pdf = Pdf::loadView('pdf.catering-invoice', [
            'cateringOrder' => $cateringOrder,
            'order' => $cateringOrder->order,
            'customer' => $cateringOrder->customer,
            'items' => $cateringOrder->order->items,
            'payments' => $cateringOrder->payments,
            'business' => config('tatakula.business'),
            'bank' => config('tatakula.bank'),
        ])->setPaper('a4', 'portrait');

        $filename = 'invoice-'.$cateringOrder->order->invoice_number.'.pdf';

        return $pdf->stream($filename);
    }

    /**
     * Cetak dokumen resmi Kuitansi Pembayaran / Angsuran Kasbon ukuran A4.
     */
    public function paymentReceipt(Payment $payment): Response
    {
        $payment->loadMissing([
            'customer',
            'receivableLedger.cateringOrder.order',
            'recordedBy',
        ]);

        $cateringOrder = $payment->cateringOrder();

        $pdf = Pdf::loadView('pdf.payment-receipt', [
            'payment' => $payment,
            'customer' => $payment->customer,
            'cateringOrder' => $cateringOrder,
            'order' => $cateringOrder?->order,
            'recordedBy' => $payment->recordedBy,
            'business' => config('tatakula.business'),
            'bank' => config('tatakula.bank'),
        ])->setPaper('a4', 'portrait');

        $filename = 'kuitansi-'.$payment->payment_number.'.pdf';

        return $pdf->stream($filename);
    }

    /**
     * Cetak dokumen Nota / Surat Pesanan ukuran A4.
     */
    public function orderNote(Order $order): Response
    {
        $order->loadMissing([
            'items.menu',
            'cashier',
            'cateringOrder.customer',
        ]);

        $pdf = Pdf::loadView('pdf.order-note', [
            'order' => $order,
            'items' => $order->items,
            'cashier' => $order->cashier,
            'customer' => $order->cateringOrder?->customer,
            'business' => config('tatakula.business'),
            'bank' => config('tatakula.bank'),
        ])->setPaper('a4', 'portrait');

        $filename = 'nota-'.$order->invoice_number.'.pdf';

        return $pdf->stream($filename);
    }
}
