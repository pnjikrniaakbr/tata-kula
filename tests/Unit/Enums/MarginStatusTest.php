<?php

declare(strict_types=1);

use App\Enums\MarginStatus;
use App\Enums\PaymentMethod;

it('menentukan status margin berdasarkan target dan batas bahaya', function (string $margin, MarginStatus $expected): void {
    expect(MarginStatus::fromMargin($margin, '35.00'))->toBe($expected);
})->with([
    'tepat di target' => ['35.00', MarginStatus::SAFE],
    'di atas target' => ['52.40', MarginStatus::SAFE],
    'sedikit di bawah target' => ['34.99', MarginStatus::WARNING],
    'tepat di batas bahaya' => ['20.00', MarginStatus::WARNING],
    'sedikit di bawah batas bahaya' => ['19.99', MarginStatus::DANGER],
    'margin nol' => ['0.00', MarginStatus::DANGER],
    'margin negatif' => ['-5.50', MarginStatus::DANGER],
]);

it('memakai batas bahaya kustom bila diberikan', function (): void {
    expect(MarginStatus::fromMargin('24.00', '35.00', '25.00'))->toBe(MarginStatus::DANGER)
        ->and(MarginStatus::fromMargin('25.00', '35.00', '25.00'))->toBe(MarginStatus::WARNING);
});

it('memetakan badge Tailwind sesuai token desain', function (): void {
    expect(MarginStatus::SAFE->badgeClasses())->toBe('bg-emerald-500/15 text-emerald-300')
        ->and(MarginStatus::WARNING->badgeClasses())->toBe('bg-amber-500/15 text-amber-300')
        ->and(MarginStatus::DANGER->badgeClasses())->toBe('bg-rose-500/15 text-rose-300');
});

it('memutar metode pembayaran CASH ke QRIS ke TRANSFER lalu kembali', function (): void {
    expect(PaymentMethod::CASH->next())->toBe(PaymentMethod::QRIS)
        ->and(PaymentMethod::QRIS->next())->toBe(PaymentMethod::TRANSFER)
        ->and(PaymentMethod::TRANSFER->next())->toBe(PaymentMethod::CASH);
});
