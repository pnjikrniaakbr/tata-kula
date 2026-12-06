<?php

declare(strict_types=1);

namespace App\Enums;

use BcMath\Number;

enum MarginStatus: string
{
    case SAFE = 'safe';
    case WARNING = 'warning_margin_thin';
    case DANGER = 'danger_margin_eroded';

    /**
     * Tentukan status kesehatan margin.
     *
     * @param  numeric-string  $margin  Margin laba kotor dalam persen (mis. "34.99").
     * @param  numeric-string  $target  Target margin dalam persen (mis. "35.00").
     * @param  numeric-string  $dangerBelow  Batas bawah margin berbahaya dalam persen.
     */
    public static function fromMargin(string $margin, string $target, string $dangerBelow = '20.00'): self
    {
        $margin = new Number($margin);

        return match (true) {
            $margin >= new Number($target) => self::SAFE,
            $margin >= new Number($dangerBelow) => self::WARNING,
            default => self::DANGER,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::SAFE => 'Sehat',
            self::WARNING => 'Waspada',
            self::DANGER => 'Bahaya',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::SAFE => 'bg-emerald-500/15 text-emerald-300',
            self::WARNING => 'bg-amber-500/15 text-amber-300',
            self::DANGER => 'bg-rose-500/15 text-rose-300',
        };
    }
}
