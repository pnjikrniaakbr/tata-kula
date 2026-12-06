<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Nota Pesanan - {{ $order->invoice_number }}</title>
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
        }
        .divider {
            height: 2px;
            background-color: #e2e8f0;
            margin: 12px 0 16px 0;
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
        .footer-note {
            font-size: 8pt;
            color: #94a3b8;
            margin-top: 25px;
            text-align: center;
        }
    </style>
</head>
<body>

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
                <h2 class="doc-title">NOTA PESANAN</h2>
                <div style="margin-top: 4px;">
                    <span class="font-mono font-bold" style="font-size: 11pt; color: #334155;">{{ $order->invoice_number }}</span>
                </div>
                <div style="font-size: 9pt; color: #64748b; margin-top: 2px;">
                    Tanggal: {{ $order->created_at->format('d/m/Y H:i') }} WIB<br>
                    Kasir: {{ $cashier?->name ?? 'Kasir' }} &bull; Tipe: {{ $order->order_type->value }}
                </div>
            </td>
        </tr>
    </table>

    <div class="divider"></div>

    @if ($customer)
        <div style="margin-bottom: 12px; font-size: 9.5pt;">
            Pelanggan: <strong>{{ $customer->name }}</strong>
            @if ($customer->company_name)
                ({{ $customer->company_name }})
            @endif
        </div>
    @endif

    <table class="content-table">
        <thead>
            <tr>
                <th style="width: 5%;" class="text-center">No</th>
                <th style="width: 50%;" class="text-start">Menu</th>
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
                        <div class="font-bold">{{ $item->menu?->name ?? 'Menu' }}</div>
                        @if ($item->notes)
                            <div style="font-size: 8.5pt; color: #64748b; font-style: italic;">Catatan: {{ $item->notes }}</div>
                        @endif
                    </td>
                    <td class="text-center font-mono">{{ (int) $item->quantity }}</td>
                    <td class="text-end font-mono">{{ number_format((float) $item->unit_price, 0, ',', '.') }}</td>
                    <td class="text-end font-mono font-bold">{{ number_format((float) $item->subtotal_price, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div style="margin-top: 15px;"></div>

    <table style="width: 100%;">
        <tr>
            <td style="width: 55%; vertical-align: top;">
                @if ($order->notes)
                    <div style="font-size: 8.5pt; color: #475569;">
                        <strong>Catatan:</strong><br>
                        {{ $order->notes }}
                    </div>
                @endif
            </td>
            <td style="width: 45%; vertical-align: top;">
                <div class="summary-card">
                    <table class="summary-table">
                        <tr class="summary-row">
                            <td class="text-start" style="color: #64748b;">Subtotal:</td>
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
                        @if ((float) $order->amount_paid > 0)
                            <tr class="summary-row">
                                <td class="text-start" style="color: #64748b;">Jumlah Bayar:</td>
                                <td class="text-end font-mono">Rp {{ number_format((float) $order->amount_paid, 0, ',', '.') }}</td>
                            </tr>
                            <tr class="summary-row">
                                <td class="text-start" style="color: #64748b;">Kembalian:</td>
                                <td class="text-end font-mono">Rp {{ number_format((float) $order->change_amount, 0, ',', '.') }}</td>
                            </tr>
                        @endif
                    </table>
                </div>
            </td>
        </tr>
    </table>

    <div class="footer-note">
        {{ $business['receipt_footer'] ?? 'Terima kasih atas kunjungan Anda.' }}
    </div>

</body>
</html>
