<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Invoice Katering - {{ $order->invoice_number }}</title>
    <style>
        @page {
            margin: 18mm 15mm 20mm 15mm;
            size: a4 portrait;
        }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 11pt;
            line-height: 1.4;
            color: #1e293b;
        }
        .header-table, .meta-table, .content-table, .summary-table, .signature-table {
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
            color: #d97706; /* amber-600 */
            letter-spacing: -0.5px;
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
        .badge {
            display: inline-block;
            padding: 3px 8px;
            font-size: 8pt;
            font-weight: bold;
            border-radius: 4px;
            text-transform: uppercase;
        }
        .badge-paid { background-color: #dcfce7; color: #15803d; border: 1px solid #86efac; }
        .badge-partial { background-color: #fef3c7; color: #b45309; border: 1px solid #fcd34d; }
        .badge-unpaid { background-color: #fee2e2; color: #b91c1c; border: 1px solid #fca5a5; }

        .divider {
            height: 2px;
            background-color: #e2e8f0;
            margin: 12px 0 16px 0;
        }
        .meta-card {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 10px 12px;
            margin-bottom: 16px;
        }
        .meta-label {
            font-size: 8.5pt;
            color: #64748b;
            text-transform: uppercase;
            font-weight: bold;
        }
        .meta-value {
            font-size: 10pt;
            color: #0f172a;
            font-weight: 600;
        }
        .content-table th {
            background-color: #f1f5f9;
            color: #334155;
            font-size: 9pt;
            font-weight: bold;
            text-transform: uppercase;
            padding: 8px 10px;
            border-top: 1px solid #cbd5e1;
            border-bottom: 1px solid #cbd5e1;
        }
        .content-table td {
            padding: 8px 10px;
            font-size: 9.5pt;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: top;
        }
        .summary-card {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 8px 12px;
        }
        .summary-row td {
            padding: 3px 0;
            font-size: 9.5pt;
        }
        .total-highlight {
            font-size: 11pt;
            font-weight: bold;
            color: #0f172a;
            border-top: 1px solid #cbd5e1;
            padding-top: 6px !important;
        }
        .outstanding-highlight {
            font-size: 12pt;
            font-weight: bold;
            color: #b91c1c; /* rose-700 */
            border-top: 1px dashed #cbd5e1;
            padding-top: 6px !important;
        }
        .bank-box {
            border: 1px dashed #cbd5e1;
            background-color: #fffbeb;
            border-radius: 6px;
            padding: 8px 12px;
            font-size: 8.5pt;
            color: #78350f;
        }
        .footer-note {
            font-size: 8pt;
            color: #94a3b8;
            margin-top: 25px;
            text-align: center;
        }
    </style>
</head>
<body>

    <!-- Header Perusahaan & Judul Dokumen -->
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
                <h2 class="doc-title">INVOICE KATERING</h2>
                <div style="margin-top: 4px;">
                    <span class="font-mono font-bold" style="font-size: 11pt; color: #334155;">{{ $order->invoice_number }}</span>
                </div>
                <div style="margin-top: 4px;">
                    @php
                        $paymentStatusClass = match($order->payment_status->value) {
                            'PAID' => 'badge-paid',
                            'PARTIAL' => 'badge-partial',
                            default => 'badge-unpaid',
                        };
                    @endphp
                    <span class="badge {{ $paymentStatusClass }}">{{ $order->payment_status->value }}</span>
                </div>
            </td>
        </tr>
    </table>

    <div class="divider"></div>

    <!-- Informasi Debitur & Jadwal Acara -->
    <div class="meta-card">
        <table class="meta-table">
            <tr>
                <td style="width: 50%; vertical-align: top; padding-right: 15px;">
                    <div class="meta-label">Ditagihkan Kepada:</div>
                    <div class="meta-value" style="font-size: 11pt;">{{ $customer->name }}</div>
                    @if ($customer->company_name)
                        <div style="font-size: 9.5pt; color: #475569;">{{ $customer->company_name }}</div>
                    @endif
                    <div style="font-size: 9pt; color: #475569;">📞 {{ $customer->phone_whatsapp }}</div>
                    <div style="font-size: 9pt; color: #64748b; margin-top: 4px;">
                        Alamat Pengiriman:<br>
                        <strong>{{ $cateringOrder->delivery_address }}</strong>
                    </div>
                </td>
                <td style="width: 50%; vertical-align: top; padding-left: 15px; border-left: 1px solid #e2e8f0;">
                    <div class="meta-label">Detail Pesanan & Jadwal:</div>
                    <table style="width: 100%; margin-top: 2px;">
                        <tr>
                            <td style="font-size: 9pt; color: #64748b; width: 45%;">Tgl Pesan:</td>
                            <td style="font-size: 9pt; font-weight: 600;" class="text-end">{{ $order->created_at->format('d/m/Y') }}</td>
                        </tr>
                        <tr>
                            <td style="font-size: 9pt; color: #64748b;">Tgl & Jam Acara:</td>
                            <td style="font-size: 9pt; font-weight: bold; color: #d97706;" class="text-end">
                                {{ $cateringOrder->event_date->format('d/m/Y') }} &bull; {{ $cateringOrder->delivery_time }}
                            </td>
                        </tr>
                        <tr>
                            <td style="font-size: 9pt; color: #64748b;">Jumlah Pax:</td>
                            <td style="font-size: 9pt; font-weight: 600;" class="text-end font-mono">{{ (int) $cateringOrder->total_pax }} Porsi</td>
                        </tr>
                        @if ($cateringOrder->due_date)
                            <tr>
                                <td style="font-size: 9pt; color: #64748b;">Jatuh Tempo:</td>
                                <td style="font-size: 9pt; font-weight: bold; color: #b91c1c;" class="text-end">{{ $cateringOrder->due_date->format('d/m/Y') }}</td>
                            </tr>
                        @endif
                    </table>
                </td>
            </tr>
        </table>
    </div>

    <!-- Rincian Item Pesanan -->
    <table class="content-table">
        <thead>
            <tr>
                <th style="width: 5%;" class="text-center">No</th>
                <th style="width: 50%;" class="text-start">Deskripsi Paket / Menu</th>
                <th style="width: 15%;" class="text-center">Qty</th>
                <th style="width: 15%;" class="text-end">Harga (Rp)</th>
                <th style="width: 15%;" class="text-end">Subtotal (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($items as $index => $item)
                <tr>
                    <td class="text-center font-mono">{{ $index + 1 }}</td>
                    <td>
                        <div class="font-bold">{{ $item->menu?->name ?? 'Menu Terhapus' }}</div>
                        @if ($item->notes)
                            <div style="font-size: 8.5pt; color: #64748b; font-style: italic;">Catatan: {{ $item->notes }}</div>
                        @endif
                    </td>
                    <td class="text-center font-mono">{{ (int) $item->quantity }} Porsi</td>
                    <td class="text-end font-mono">{{ number_format((float) $item->unit_price, 0, ',', '.') }}</td>
                    <td class="text-end font-mono font-bold">{{ number_format((float) $item->subtotal_price, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div style="margin-top: 12px;"></div>

    <!-- Rekonsiliasi Tagihan & Pembayaran -->
    <table style="width: 100%;">
        <tr>
            <!-- Kolom Kiri: Instruksi Pembayaran Bank -->
            <td style="width: 55%; vertical-align: top; padding-right: 15px;">
                @if (! empty($bank['name']) || ! empty($bank['account_number']))
                    <div class="bank-box">
                        <strong style="text-transform: uppercase;">Informasi Rekening Pembayaran:</strong><br>
                        Bank: <strong>{{ $bank['name'] ?? 'BCA / Mandiri' }}</strong><br>
                        No. Rekening: <span class="font-mono" style="font-size: 10pt; font-weight: bold;">{{ $bank['account_number'] ?? '-' }}</span><br>
                        Atas Nama: <strong>{{ $bank['account_holder'] ?? ($business['name'] ?? 'Warung Elan Putra') }}</strong><br>
                        <span style="font-size: 8pt; color: #92400e;">Mohon cantumkan nomor invoice saat konfirmasi transfer.</span>
                    </div>
                @endif

                @if ($cateringOrder->notes)
                    <div style="margin-top: 8px; font-size: 8.5pt; color: #475569;">
                        <strong>Catatan Khusus:</strong><br>
                        {{ $cateringOrder->notes }}
                    </div>
                @endif
            </td>

            <!-- Kolom Kanan: Rincian Keuangan & Piutang -->
            <td style="width: 45%; vertical-align: top;">
                <div class="summary-card">
                    <table class="summary-table">
                        <tr class="summary-row">
                            <td class="text-start" style="color: #64748b;">Subtotal Pesanan:</td>
                            <td class="text-end font-mono">Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</td>
                        </tr>
                        @if ((float) $order->discount_amount > 0)
                            <tr class="summary-row">
                                <td class="text-start" style="color: #15803d;">Diskon:</td>
                                <td class="text-end font-mono" style="color: #15803d;">−Rp {{ number_format((float) $order->discount_amount, 0, ',', '.') }}</td>
                            </tr>
                        @endif
                        <tr class="summary-row total-highlight">
                            <td class="text-start">Total Tagihan:</td>
                            <td class="text-end font-mono">Rp {{ number_format((float) $order->final_amount, 0, ',', '.') }}</td>
                        </tr>
                        <tr class="summary-row">
                            <td class="text-start" style="color: #15803d;">Total Telah Dibayar (DP/Cicilan):</td>
                            <td class="text-end font-mono" style="color: #15803d;">−Rp {{ number_format((float) $cateringOrder->paid_amount, 0, ',', '.') }}</td>
                        </tr>
                        <tr class="summary-row outstanding-highlight">
                            <td class="text-start">SISA TAGIHAN:</td>
                            <td class="text-end font-mono">Rp {{ number_format((float) $cateringOrder->remaining_balance, 0, ',', '.') }}</td>
                        </tr>
                    </table>
                </div>
            </td>
        </tr>
    </table>

    <div style="margin-top: 25px;"></div>

    <!-- Tanda Tangan Pengesahan -->
    <table class="signature-table">
        <tr>
            <td style="width: 50%; text-align: center; vertical-align: top;">
                <div style="font-size: 9pt; color: #64748b;">Penerima / Pemesan,</div>
                <div style="height: 55px;"></div>
                <div style="font-size: 9.5pt; font-weight: bold; border-top: 1px dotted #94a3b8; display: inline-block; padding: 2px 20px 0 20px;">
                    {{ $customer->name }}
                </div>
            </td>
            <td style="width: 50%; text-align: center; vertical-align: top;">
                <div style="font-size: 9pt; color: #64748b;">Hormat Kami,</div>
                <div style="height: 55px;"></div>
                <div style="font-size: 9.5pt; font-weight: bold; border-top: 1px dotted #94a3b8; display: inline-block; padding: 2px 20px 0 20px;">
                    {{ $order->cashier?->name ?? 'Kasir / Manajemen' }}
                </div>
            </td>
        </tr>
    </table>

    <div class="footer-note">
        {{ $business['receipt_footer'] ?? 'Terima kasih atas kepercayaan Anda memesan katering di Warung Nasi Elan Putra.' }} &bull; Dicetak otomatis oleh TataKula POS
    </div>

</body>
</html>
