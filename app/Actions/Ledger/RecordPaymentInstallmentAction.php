<?php

declare(strict_types=1);

namespace App\Actions\Ledger;

use App\Enums\PaymentMethod;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\User;
use App\Services\Media\Contracts\MediaServiceInterface;
use Illuminate\Http\UploadedFile;

class RecordPaymentInstallmentAction
{
    public function __construct(
        protected RecordPaymentAction $recordPaymentAction,
        protected MediaServiceInterface $mediaService,
    ) {}

    /**
     * Catat angsuran piutang dengan unggah bukti transfer opsional.
     *
     * Bukti diunggah di luar transaksi database per spesifikasi.
     *
     * @param  array{
     *     amount: numeric-string|string,
     *     payment_method?: PaymentMethod|string,
     *     catering_order_id?: int|null,
     *     reference_number?: string|null,
     *     notes?: string|null,
     *     proof_image_url?: string|null,
     * }  $payload
     */
    public function execute(User $user, Customer $customer, array $payload, ?UploadedFile $proof = null): Payment
    {
        $proofUrl = $payload['proof_image_url'] ?? null;

        if ($proof !== null) {
            $proofUrl = $this->mediaService->uploadImage($proof, (string) config('tatakula.cloudinary_folders.payments'));
        }

        $payload['proof_image_url'] = $proofUrl;

        return $this->recordPaymentAction->execute($user, $customer, $payload);
    }
}
