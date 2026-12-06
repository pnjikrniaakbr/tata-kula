<?php

declare(strict_types=1);

use App\Actions\Inventory\SaveRawMaterialAction;
use App\Actions\Inventory\UpdateRawMaterialPriceAction;
use App\Enums\RawMaterialCategory;
use App\Models\RawMaterial;
use App\Models\RawMaterialPriceLog;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->kitchen()->create();
    $this->material = RawMaterial::factory()->create(['current_purchase_price' => '38000.00']);
});

describe('update price action', function () {
    it('writes one log and updates the price when the price changes', function () {
        $log = app(UpdateRawMaterialPriceAction::class)
            ->execute($this->material, '41500.00', $this->user, 'Pasar Induk Cibitung');

        expect($log)->toBeInstanceOf(RawMaterialPriceLog::class)
            ->and($log->old_price)->toBe('38000.00')
            ->and($log->new_price)->toBe('41500.00')
            ->and($log->source_note)->toBe('Pasar Induk Cibitung')
            ->and($log->recorded_by_user_id)->toBe($this->user->id)
            ->and(RawMaterialPriceLog::count())->toBe(1)
            ->and($this->material->current_purchase_price)->toBe('41500.00')
            ->and($this->material->fresh()->current_purchase_price)->toBe('41500.00');
    });

    it('writes no log when the price is the same', function () {
        $log = app(UpdateRawMaterialPriceAction::class)
            ->execute($this->material, '38000', $this->user);

        expect($log)->toBeNull()
            ->and(RawMaterialPriceLog::count())->toBe(0)
            ->and($this->material->fresh()->current_purchase_price)->toBe('38000.00');
    });

    it('chains old and new prices across successive changes', function () {
        $action = app(UpdateRawMaterialPriceAction::class);

        $action->execute($this->material, '40000.00', $this->user);
        $action->execute($this->material, '39000.00', $this->user);

        $logs = RawMaterialPriceLog::orderBy('id')->get();

        expect($logs)->toHaveCount(2)
            ->and($logs[0]->old_price)->toBe('38000.00')
            ->and($logs[0]->new_price)->toBe('40000.00')
            ->and($logs[1]->old_price)->toBe('40000.00')
            ->and($logs[1]->new_price)->toBe('39000.00');
    });

    it('uses the stored price as old price even when the passed model is stale', function () {
        $stale = RawMaterial::findOrFail($this->material->id);
        RawMaterial::whereKey($this->material->id)->update(['current_purchase_price' => '45000.00']);

        $log = app(UpdateRawMaterialPriceAction::class)->execute($stale, '47000.00', $this->user);

        expect($log?->old_price)->toBe('45000.00');
    });

    it('rejects an invalid price and leaves data untouched', function (string $price) {
        expect(fn () => app(UpdateRawMaterialPriceAction::class)->execute($this->material, $price, $this->user))
            ->toThrow(InvalidArgumentException::class);

        expect(RawMaterialPriceLog::count())->toBe(0)
            ->and($this->material->fresh()->current_purchase_price)->toBe('38000.00');
    })->with(['negative' => ['-1'], 'text' => ['abc'], 'empty' => ['']]);
});

describe('save raw material action', function () {
    /**
     * @return array<string, mixed>
     */
    function rawMaterialPayload(array $overrides = []): array
    {
        return [
            'code' => 'MAT-GRM-01',
            'name' => 'Garam Halus',
            'category' => RawMaterialCategory::BUMBU,
            'standard_unit' => 'gram',
            'purchase_unit' => 'kg',
            'conversion_factor' => '1000.0000',
            'min_stock' => '500.00',
            'current_purchase_price' => '12000.00',
            ...$overrides,
        ];
    }

    it('creates a material without a price log', function () {
        $material = app(SaveRawMaterialAction::class)->execute($this->user, rawMaterialPayload());

        expect($material->exists)->toBeTrue()
            ->and($material->code)->toBe('MAT-GRM-01')
            ->and($material->category)->toBe(RawMaterialCategory::BUMBU)
            ->and($material->fresh()->current_stock)->toBe('0.00')
            ->and($material->fresh()->current_purchase_price)->toBe('12000.00')
            ->and(RawMaterialPriceLog::count())->toBe(0);
    });

    it('updates master fields and keeps stock untouched', function () {
        $this->material->update(['current_stock' => '1234.00']);

        app(SaveRawMaterialAction::class)->execute(
            $this->user,
            rawMaterialPayload([
                'code' => $this->material->code,
                'name' => 'Nama Baru',
                'current_purchase_price' => '38000.00',
            ]),
            $this->material,
        );

        $fresh = $this->material->fresh();

        expect($fresh->name)->toBe('Nama Baru')
            ->and($fresh->current_stock)->toBe('1234.00')
            ->and(RawMaterialPriceLog::count())->toBe(0);
    });

    it('logs the price change when an update changes the price', function () {
        app(SaveRawMaterialAction::class)->execute(
            $this->user,
            rawMaterialPayload([
                'code' => $this->material->code,
                'current_purchase_price' => '42000.00',
                'source_note' => 'Toko Sumber Rejeki',
            ]),
            $this->material,
        );

        $log = RawMaterialPriceLog::firstOrFail();

        expect($this->material->fresh()->current_purchase_price)->toBe('42000.00')
            ->and($log->old_price)->toBe('38000.00')
            ->and($log->new_price)->toBe('42000.00')
            ->and($log->source_note)->toBe('Toko Sumber Rejeki')
            ->and($log->recorded_by_user_id)->toBe($this->user->id);
    });

    it('rolls back master changes when the price update fails', function () {
        $originalName = $this->material->name;

        expect(fn () => app(SaveRawMaterialAction::class)->execute(
            $this->user,
            rawMaterialPayload([
                'code' => $this->material->code,
                'name' => 'Tidak Boleh Tersimpan',
                'current_purchase_price' => 'bukan-angka',
            ]),
            $this->material,
        ))->toThrow(InvalidArgumentException::class);

        expect($this->material->fresh()->name)->toBe($originalName)
            ->and(RawMaterialPriceLog::count())->toBe(0);
    });
});
