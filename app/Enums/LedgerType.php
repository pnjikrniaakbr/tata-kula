<?php

declare(strict_types=1);

namespace App\Enums;

enum LedgerType: string
{
    /** Menambah piutang pelanggan. */
    case DEBIT = 'DEBIT';

    /** Mengurangi saldo piutang (pelunasan). */
    case CREDIT = 'CREDIT';

    public function label(): string
    {
        return match ($this) {
            self::DEBIT => 'Tagihan',
            self::CREDIT => 'Pembayaran',
        };
    }
}
