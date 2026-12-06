<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kuitansi Pembayaran - {{ $payment->payment_number }}</title>
    <style>
        @page {
            margin: 20mm 15mm 20mm 15mm;
            size: a4 portrait;
        }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 11pt;
            line-height: 1.5;
            color: #1e293b;
        }
        .header-table, .receipt-table, .signature-table {
            width: 100%;
            border-collapse: collapse;
        }
        .text-start { text-align: left; }
        .text-end { text-align: right; }
        .text-center { text-align: center; }
        .font-bold { font-weight: bold; }
        .font-mono {
            font-family: 'Courier New', Courier, monospace;
        }
        .brand-title {
            font-size: 18pt;
            font-weight: bold;
            color: #059669; /* emerald-600 */
            margin: 0;
        }
        .brand-sub {
            font-size: 9pt;
            color: #64748b;
            margin-top: 2px;
        }
        .doc-title {
            font-size: 16pt;
            font-weight: bold;
            color: #0f172a;
            margin: 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .divider {
            height: 2px;
            background-color: #059669;
            margin: 12px 0 20px 0;
        }
        .receipt-card {
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            padding: 16px 20px;
            background-color: #fafafa;
            margin-bottom: 20px;
        }
        .receipt-row {
            padding: 8px 0;
            border-bottom: 1px dashed #cbd5e1;
        }
        .receipt-label {
            font-size: 10pt;
            color: #64748b;
            width: 25%;
            vertical-align: top;
            padding: 6px 0;
        }
        .receipt-colon {
            width: 3%;
            vertical-align: top;
            padding: 6px 0;
        }
        .receipt-value {
            font-size: 10.5pt;
            color: #0f172a;
            vertical-align: top;
            padding: 6px 0;
        }
        .amount-highlight-box {
            background-color: #ecfdf5; /* emerald-50 */
            border: 1px solid #a7f3d0;
            border-radius: 6px;
            padding: 12px 16px;
            margin: 15px 0;
        }
        .footer-note {
            font-size: 8pt;
            color: #94a3b8;
            margin-top: 35px;
            text-align: center;
        }
    </style>
</head>
<body>

    <!-- Header Perusahaan & Judul Kuitansi -->
    <table class="header-table">
        <tr>
            <td style="width: 55%; vertical-align: top;">
                <h1 class="brand-title">{{ $business['name'] ?? 'Warung Nasi & Katering Elan Putra' }}</h1>
                <div class="brand-sub">
                    @if (! empty($business['address']))
                        {{ $business['address'] }}<br>
                    @endif
                    @if (! empty($business['phone']))
                        Telepon/WhatsApp: {{ $business['phone'] }}
                    @endif
                </div>
            </td>
            <td style="width: 45%; vertical-align: top;" class="text-end">
                <h2 class="doc-title">BUKTI KUITANSI PEMBAYARAN</h2>
                <div style="margin-top: 4px;">
                    <span class="font-mono font-bold" style="font-size: 12pt; color: #059669;">{{ $payment->payment_number }}</span>
                </div>
                <div style="font-size: 9pt; color: #64748b; margin-top: 2px;">
                    Tanggal: <span class="font-mono">{{ $payment->created_at->format('d/m/Y H:i') }} WIB</span>
                </div>
            </td>
        </tr>
    </table>

    <div class="divider"></div>

    <!-- Badan Kuitansi Resmi -->
    <div class="receipt-card">
        <table class="receipt-table">
            <tr>
                <td class="receipt-label">Telah Diterima Dari</td>
                <td class="receipt-colon">:</td>
                <td class="receipt-value font-bold" style="font-size: 11.5pt;">
                    {{ $customer->name }}
                    @if ($customer->company_name)
                        <span style="font-weight: normal; color: #475569;">({{ $customer->company_name }})</span>
                    @endif
                </td>
            </tr>
            <tr>
                <td class="receipt-label">Nomor Pelanggan</td>
                <td class="receipt-colon">:</td>
                <td class="receipt-value font-mono">{{ $customer->code }}</td>
            </tr>
            <tr>
                <td class="receipt-label">Untuk Pembayaran</td>
                <td class="receipt-colon">:</td>
                <td class="receipt-value">
                    @if ($order)
                        Pembayaran / Angsuran Faktur Katering <span class="font-mono font-bold">{{ $order->invoice_number }}</span>
                    @else
                        Pelunasan / Angsuran Piutang Saldo Kasbon Terbuka
                    @endif
                    @if ($payment->notes)
                        <br><span style="font-size: 9pt; color: #64748b; font-style: italic;">Catatan: {{ $payment->notes }}</span>
                    @endif
                </td>
            </tr>
            <tr>
                <td class="receipt-label">Metode Pembayaran</td>
                <td class="receipt-colon">:</td>
                <td class="receipt-value font-bold">{{ $payment->payment_method->value }}</td>
            </tr>
        </table>

        <!-- Kotak Jumlah Nominal Angka -->
        <div class="amount-highlight-box">
            <table style="width: 100%;">
                <tr>
                    <td style="width: 30%; font-size: 10pt; color: #065f46; font-weight: bold; vertical-align: middle;">
                        JUMLAH DITERIMA:
                    </td>
                    <td style="width: 70%; text-align: right; vertical-align: middle;">
                        <span class="font-mono font-bold" style="font-size: 16pt; color: #047857;">
                            Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}
                        </span>
                    </td>
                </tr>
            </table>
        </div>

        <!-- Rekapitulasi Saldo Kasbon Berjalan Pelanggan -->
        <table class="receipt-table" style="margin-top: 10px;">
            <tr>
                <td class="receipt-label">Sisa Saldo Kasbon Saat Ini</td>
                <td class="receipt-colon">:</td>
                <td class="receipt-value font-mono font-bold" style="color: {{ (float) $customer->current_balance > 0 ? '#b91c1c' : '#059669' }};">
                    Rp {{ number_format((float) $customer->current_balance, 0, ',', '.') }}
                    @if ((float) $customer->current_balance == 0)
                        <span style="font-size: 8.5pt; color: #059669; font-weight: normal;">(Lunas Sepenuhnya)</span>
                    @endif
                </td>
            </tr>
        </table>
    </div>

    <!-- Tanda Tangan Kasir dan Penyetor -->
    <table class="signature-table" style="margin-top: 30px;">
        <tr>
            <td style="width: 50%; text-align: center; vertical-align: top;">
                <div style="font-size: 9pt; color: #64748b;">Penyetor / Pembayar,</div>
                <div style="height: 60px;"></div>
                <div style="font-size: 9.5pt; font-weight: bold; border-top: 1px dotted #94a3b8; display: inline-block; padding: 2px 25px 0 25px;">
                    {{ $customer->name }}
                </div>
            </td>
            <td style="width: 50%; text-align: center; vertical-align: top;">
                <div style="font-size: 9pt; color: #64748b;">Kasir Penerima,</div>
                <div style="height: 60px;"></div>
                <div style="font-size: 9.5pt; font-weight: bold; border-top: 1px dotted #94a3b8; display: inline-block; padding: 2px 25px 0 25px;">
                    {{ $recordedBy?->name ?? 'Kasir / Petugas Keuangan' }}
                </div>
            </td>
        </tr>
    </table>

    <div class="footer-note">
        Kuitansi ini merupakan bukti pembayaran resmi yang sah yang diterbitkan oleh sistem TataKula Warung Nasi Elan Putra.
    </div>

</body>
</html>
