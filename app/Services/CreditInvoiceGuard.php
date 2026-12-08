<?php

namespace App\Services;

use Illuminate\Http\Request;

class CreditInvoiceGuard
{
    public const MESSAGE = 'Received amount is not entered. Do you want to save this as a credit invoice?';

    public function requiresConfirmation(?string $paymentMode, mixed $receivedAmount): bool
    {
        return strtoupper(trim((string) $paymentMode)) !== 'CREDIT'
            && ($receivedAmount === null || $receivedAmount === '' || (float) $receivedAmount <= 0);
    }

    public function normalize(Request $request): void
    {
        if (! $this->requiresConfirmation($request->input('payment_mode'), $request->input('paid_amount'))) {
            return;
        }

        if (! $request->boolean('confirm_credit_invoice')) {
            return;
        }

        $request->merge([
            'payment_mode' => 'CREDIT',
            'paid_amount' => 0,
        ]);
    }
}
