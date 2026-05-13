<?php

namespace App\Services;

use App\Models\Business;
use App\Models\Invoice;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Arr;
use RuntimeException;

class Fast2SmsWhatsappService
{
    public function __construct(protected HttpFactory $http)
    {
    }

    public function sendInvoiceReadyMessage(Business $business, Invoice $invoice, string $phoneNumber, string $downloadUrl): array
    {
        $apiKey = trim((string) $business->whatsapp_api_key);
        $phoneNumberId = trim((string) $business->whatsapp_phone_number_id);
        $messageId = trim((string) $business->whatsapp_message_id);

        if (!$business->whatsapp_enabled || $apiKey === '' || $phoneNumberId === '' || $messageId === '') {
            throw new RuntimeException('WhatsApp configuration is incomplete in business profile.');
        }

        $normalizedNumber = $this->normalizePhoneNumber($phoneNumber);
        if ($normalizedNumber === '') {
            throw new RuntimeException('Customer phone number is invalid.');
        }

        $variables = [
            $invoice->customer_name ?: 'Customer',
            $business->name ?: config('app.name'),
            $invoice->document_no ?: 'Invoice',
            number_format((float) ($invoice->grand_total ?? 0), 2, '.', ''),
            $downloadUrl,
        ];

        $response = $this->http->asForm()->get('https://www.fast2sms.com/dev/whatsapp', [
            'authorization' => $apiKey,
            'message_id' => $messageId,
            'phone_number_id' => $phoneNumberId,
            'numbers' => $normalizedNumber,
            'variables_values' => implode('|', $variables),
        ]);

        if ($response->failed()) {
            throw new RuntimeException('Fast2SMS request failed: ' . $response->body());
        }

        $payload = $response->json();

        if (is_array($payload)) {
            $status = strtolower((string) (Arr::get($payload, 'status') ?? Arr::get($payload, 'return') ?? 'success'));
            if ($status === 'false' || $status === 'error') {
                throw new RuntimeException((string) (Arr::get($payload, 'message') ?? $response->body()));
            }
        }

        return is_array($payload) ? $payload : ['response' => $response->body()];
    }

    protected function normalizePhoneNumber(string $phoneNumber): string
    {
        $digits = preg_replace('/\D+/', '', $phoneNumber);
        if (!$digits) {
            return '';
        }

        if (strlen($digits) === 10) {
            return '91' . $digits;
        }

        return $digits;
    }
}
