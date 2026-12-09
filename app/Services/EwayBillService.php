<?php

namespace App\Services;

use App\Models\Business;
use App\Models\DeliveryChallan;
use App\Models\EwayBill;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class EwayBillService
{
    public function configured(?Business $business = null): bool
    {
        return $this->configurationIssues($business) === [];
    }

    /**
     * @return list<string>
     */
    public function configurationIssues(?Business $business = null): array
    {
        $issues = [];
        $enabled = $business
            ? (bool) $business->eway_enabled
            : (bool) config('eway_bill.enabled');
        if (! $enabled) {
            $issues[] = 'Enable the E-Way Bill API integration.';
        }

        $baseUrl = trim((string) $this->setting($business, 'eway_base_url', 'base_url'));
        if ($baseUrl === '' || ! filter_var($baseUrl, FILTER_VALIDATE_URL)) {
            $issues[] = 'Enter a valid gateway base URL.';
        }

        if (blank($this->setting($business, 'eway_generate_path', 'generate_path', '/eway-bills'))) {
            $issues[] = 'Enter the gateway generate path.';
        }

        $gstin = strtoupper(trim((string) (
            $this->setting($business, 'eway_gstin', 'gstin') ?: $business?->gstin
        )));
        if (! preg_match('/^\d{2}[0-9A-Z]{13}$/', $gstin)) {
            $issues[] = 'Enter a valid 15-character supplier GSTIN.';
        }

        $stateCode = (int) (
            $this->setting($business, 'eway_state_code', 'from_state_code')
            ?: $this->stateCodeFromGstin($gstin)
        );
        if ($stateCode < 1 || $stateCode > 99) {
            $issues[] = 'Enter a valid two-digit supplier state code.';
        } elseif (preg_match('/^\d{2}/', $gstin) && (int) substr($gstin, 0, 2) !== $stateCode) {
            $issues[] = 'The supplier state code must match the supplier GSTIN.';
        }

        $pincode = (int) (
            $this->setting($business, 'eway_pincode', 'from_pincode')
            ?: $business?->postal_code
        );
        if ($pincode < 100000 || $pincode > 999999) {
            $issues[] = 'Enter a valid six-digit supplier PIN code.';
        }

        $apiKey = $this->setting($business, 'eway_api_key', 'api_key');
        $clientId = $this->setting($business, 'eway_client_id', 'client_id');
        $clientSecret = $this->setting($business, 'eway_client_secret', 'client_secret');
        $authToken = $this->setting($business, 'eway_auth_token', 'auth_token');
        if (blank($apiKey) && blank($authToken) && (blank($clientId) || blank($clientSecret))) {
            $issues[] = 'Configure an API key, auth token, or client ID and client secret.';
        }
        if (filled($clientId) !== filled($clientSecret)) {
            $issues[] = 'Client ID and client secret must be configured together.';
        }

        return array_values(array_unique($issues));
    }

    /**
     * Safely verifies connectivity without generating an E-Way Bill.
     *
     * @return array{status: int, message: string}
     */
    public function testConnection(?Business $business = null): array
    {
        $issues = $this->configurationIssues($business);
        if ($issues !== []) {
            throw new RuntimeException(implode(' ', $issues));
        }

        try {
            $response = $this->request($business)->send(
                'OPTIONS',
                (string) $this->setting($business, 'eway_generate_path', 'generate_path', '/eway-bills'),
            );
        } catch (ConnectionException $exception) {
            throw new RuntimeException('Could not connect to the E-Way Bill gateway.', 0, $exception);
        }

        $status = $response->status();
        if (in_array($status, [401, 403], true)) {
            throw new RuntimeException("The E-Way Bill gateway rejected the saved credentials (HTTP {$status}).");
        }
        if ($status === 404) {
            throw new RuntimeException('The E-Way Bill generate path was not found on the gateway (HTTP 404).');
        }
        if ($status >= 500) {
            throw new RuntimeException("The E-Way Bill gateway is currently unavailable (HTTP {$status}).");
        }

        return [
            'status' => $status,
            'message' => in_array($status, [400, 405], true)
                ? "Gateway reached successfully (HTTP {$status}; safe OPTIONS check not supported)."
                : "Gateway endpoint reached successfully (HTTP {$status}).",
        ];
    }

    public function generate(DeliveryChallan|EwayBill $document): array
    {
        $document->loadMissing(array_filter([
            'items',
            'business',
            'branch',
            $document instanceof EwayBill ? 'invoice' : null,
        ]));
        $business = $document->business;

        if (! $this->configured($business)) {
            throw new RuntimeException(
                'E-Way Bill API is not configured. Complete the authorised GSP/ASP settings under Company Setup.'
            );
        }

        $payload = $this->buildPayload($document);
        $this->validatePayload($payload);

        try {
            $response = $this->request($business, [
                'Idempotency-Key' => (string) $document->submission_key,
            ])->post(
                (string) $this->setting($business, 'eway_generate_path', 'generate_path', '/eway-bills'),
                $payload,
            );
        } catch (ConnectionException $exception) {
            throw new RuntimeException('Could not connect to the E-Way Bill gateway.', 0, $exception);
        }

        $body = $response->json();
        if (! is_array($body)) {
            $body = ['raw' => $response->body()];
        }

        $ewayBillNo = Arr::first([
            data_get($body, 'ewayBillNo'),
            data_get($body, 'ewbNo'),
            data_get($body, 'data.ewayBillNo'),
            data_get($body, 'data.ewbNo'),
            data_get($body, 'data.eway_bill_no'),
            data_get($body, 'result.ewayBillNo'),
            data_get($body, 'result.ewbNo'),
        ], fn ($value) => filled($value));

        if (! $response->successful() || ! preg_match('/^(?:\d{12}|\d{14})$/', (string) $ewayBillNo)) {
            $message = data_get($body, 'message')
                ?? data_get($body, 'error.message')
                ?? data_get($body, 'error')
                ?? 'The E-Way Bill gateway rejected the request.';

            throw new RuntimeException(is_scalar($message) ? (string) $message : json_encode($message));
        }

        return [
            'eway_bill_no' => (string) $ewayBillNo,
            'generated_at' => data_get($body, 'ewayBillDate')
                ?? data_get($body, 'ewbDate')
                ?? data_get($body, 'data.ewayBillDate')
                ?? data_get($body, 'result.ewayBillDate')
                ?? now()->toIso8601String(),
            'valid_until' => data_get($body, 'validUpto')
                ?? data_get($body, 'validUntil')
                ?? data_get($body, 'data.validUpto')
                ?? data_get($body, 'result.validUpto'),
            // Persist only the non-sensitive receipt fields. Some gateways echo
            // authentication material in their raw response payload.
            'response' => [
                'eway_bill_no' => (string) $ewayBillNo,
                'generated_at' => data_get($body, 'ewayBillDate')
                    ?? data_get($body, 'ewbDate')
                    ?? data_get($body, 'data.ewayBillDate')
                    ?? data_get($body, 'result.ewayBillDate'),
                'valid_until' => data_get($body, 'validUpto')
                    ?? data_get($body, 'validUntil')
                    ?? data_get($body, 'data.validUpto')
                    ?? data_get($body, 'result.validUpto'),
                'http_status' => $response->status(),
            ],
        ];
    }

    public function buildPayload(DeliveryChallan|EwayBill $document): array
    {
        $document->loadMissing(['items', 'business', 'branch']);

        $business = $document->business;
        $branch = $document->branch;
        $isInvoice = $document instanceof EwayBill;
        $supplierGstin = strtoupper((string) (
            $this->setting($business, 'eway_gstin', 'gstin')
            ?: $branch?->gstin
            ?: $business?->gstin
        ));
        $fromStateCode = (int) (
            $this->setting($business, 'eway_state_code', 'from_state_code')
            ?: $this->stateCodeFromGstin($supplierGstin)
        );
        $toStateCode = (int) ($isInvoice
            ? ($document->to_state_code ?: $this->stateCodeFromGstin($document->customer_gstin))
            : ($document->to_state_code ?: 0));
        $intraState = $fromStateCode > 0 && $fromStateCode === $toStateCode;
        $taxTotal = (float) $document->tax_total;
        $cgstValue = $intraState ? round($taxTotal / 2, 2) : 0;
        $sgstValue = $intraState ? round($taxTotal - $cgstValue, 2) : 0;
        $address = trim((string) ($branch?->address ?: $business?->address_line_1 ?: $business?->address));
        $address2 = trim((string) ($business?->address_line_2 ?: ''));
        $recipientName = $isInvoice ? $document->customer_name : $document->recipient_name;
        $recipientGstin = strtoupper(trim((string) (
            $isInvoice ? $document->customer_gstin : $document->recipient_gstin
        ))) ?: null;
        $recipientAddress = $isInvoice
            ? ($document->dispatch_address ?: $document->shipping_address ?: $document->billing_address)
            : $document->delivery_address;
        $documentNo = $isInvoice
            ? ($document->invoice?->document_no ?: $document->document_no)
            : $document->challan_no;
        $documentDate = $isInvoice
            ? ($document->invoice?->document_date ?: $document->document_date)
            : $document->challan_date;

        return [
            'supplyType' => 'O',
            'subSupplyType' => $isInvoice ? '1' : $this->subSupplyType($document->purpose),
            'subSupplyDesc' => $isInvoice ? '' : mb_substr($this->subSupplyDescription($document->purpose), 0, 20),
            'docType' => $isInvoice ? 'INV' : 'CHL',
            'docNo' => mb_substr(
                strtoupper((string) preg_replace('/[^0-9A-Z\/-]/i', '', trim((string) $documentNo))),
                0,
                16,
            ),
            'docDate' => $documentDate->format('d/m/Y'),
            'fromGstin' => $supplierGstin,
            'fromTrdName' => mb_substr((string) $business?->name, 0, 100),
            'fromAddr1' => mb_substr($address ?: 'NA', 0, 120),
            'fromAddr2' => mb_substr($address2, 0, 120),
            'fromPlace' => mb_substr((string) ($branch?->city ?: $business?->city ?: 'NA'), 0, 50),
            'fromPincode' => (int) (
                $this->setting($business, 'eway_pincode', 'from_pincode')
                ?: $business?->postal_code
            ),
            'actFromStateCode' => $fromStateCode,
            'fromStateCode' => $fromStateCode,
            'toGstin' => $recipientGstin ?: 'URP',
            'toTrdName' => mb_substr((string) $recipientName, 0, 100),
            'toAddr1' => mb_substr((string) ($recipientAddress ?: 'NA'), 0, 120),
            'toAddr2' => '',
            'toPlace' => mb_substr((string) ($document->to_place ?: ($isInvoice ? $document->to_state : 'NA')), 0, 50),
            'toPincode' => (int) ($isInvoice ? ($document->to_pincode ?: $this->pincodeFromAddress($recipientAddress)) : $document->to_pincode),
            'actToStateCode' => $toStateCode,
            'toStateCode' => $toStateCode,
            'transactionType' => 1,
            'totalValue' => round((float) $document->subtotal, 2),
            'cgstValue' => $cgstValue,
            'sgstValue' => $sgstValue,
            'igstValue' => $intraState ? 0 : round($taxTotal, 2),
            'cessValue' => 0,
            'cessNonAdvolValue' => 0,
            'otherValue' => round(
                (float) ($isInvoice ? $document->invoice_value : $document->grand_total)
                - (float) $document->subtotal
                - $taxTotal,
                2,
            ),
            'totInvValue' => round((float) ($isInvoice ? $document->invoice_value : $document->grand_total), 2),
            'transporterId' => strtoupper(trim((string) ($document->transporter_id ?: ''))),
            'transporterName' => mb_substr((string) ($document->transporter_name ?: ''), 0, 100),
            'transDocNo' => trim((string) ($document->transport_document_no ?: '')),
            'transMode' => $this->transportMode($document->transport_mode),
            'transDistance' => (string) ((int) $document->distance_km),
            'transDocDate' => $document->transport_document_date?->format('d/m/Y') ?: '',
            'vehicleNo' => strtoupper((string) preg_replace('/[^0-9A-Z]/i', '', (string) ($document->vehicle_no ?: ''))),
            'vehicleType' => $document->vehicle_type === 'odc' ? 'O' : 'R',
            'itemList' => $document->items->map(function ($item) use ($intraState): array {
                $taxRate = (float) $item->tax_percent;

                return [
                    'productName' => mb_substr((string) $item->item_name, 0, 100),
                    'productDesc' => mb_substr((string) ($item->description ?: $item->item_name), 0, 100),
                    'hsnCode' => (int) preg_replace('/\D/', '', (string) $item->hsn_code),
                    'quantity' => (float) $item->qty,
                    'qtyUnit' => $this->quantityUnit((string) $item->unit_name),
                    'cgstRate' => $intraState ? $taxRate / 2 : 0,
                    'sgstRate' => $intraState ? $taxRate / 2 : 0,
                    'igstRate' => $intraState ? 0 : $taxRate,
                    'cessRate' => 0,
                    'cessNonadvol' => 0,
                    'taxableAmount' => round((float) $item->taxable_value, 2),
                ];
            })->values()->all(),
        ];
    }

    protected function request(?Business $business, array $extraHeaders = []): PendingRequest
    {
        $timeout = max(5, min(120, (int) $this->setting($business, 'eway_timeout', 'timeout', 30)));
        $headers = array_merge([
            'X-API-Key' => $this->setting($business, 'eway_api_key', 'api_key'),
            'client-id' => $this->setting($business, 'eway_client_id', 'client_id'),
            'client-secret' => $this->setting($business, 'eway_client_secret', 'client_secret'),
            'gstin' => $this->setting($business, 'eway_gstin', 'gstin') ?: $business?->gstin,
            'authtoken' => $this->setting($business, 'eway_auth_token', 'auth_token'),
        ], $extraHeaders);

        return Http::baseUrl(rtrim((string) $this->setting($business, 'eway_base_url', 'base_url'), '/'))
            ->acceptJson()
            ->asJson()
            ->timeout($timeout)
            ->connectTimeout(min(10, $timeout))
            ->withHeaders(array_filter($headers, fn ($value) => filled($value)));
    }

    protected function setting(
        ?Business $business,
        string $businessField,
        string $configKey,
        mixed $fallback = null,
    ): mixed {
        if ($business) {
            $value = $business->{$businessField};
            if (filled($value) || is_bool($value)) {
                return $value;
            }
        }

        return config('eway_bill.'.$configKey, $fallback);
    }

    protected function stateCodeFromGstin(?string $gstin): int
    {
        return preg_match('/^(\d{2})/', (string) $gstin, $matches) ? (int) $matches[1] : 0;
    }

    protected function pincodeFromAddress(?string $address): int
    {
        return preg_match('/\b([1-9]\d{5})\b/', (string) $address, $matches) ? (int) $matches[1] : 0;
    }

    protected function subSupplyType(string $purpose): string
    {
        return match ($purpose) {
            'job_work' => '4',
            'stock_transfer', 'repair' => '5',
            'sale_or_return' => '7',
            default => '8',
        };
    }

    protected function subSupplyDescription(string $purpose): string
    {
        return $this->subSupplyType($purpose) === '8'
            ? (DeliveryChallan::PURPOSES[$purpose] ?? 'Delivery Challan')
            : '';
    }

    protected function transportMode(string $mode): string
    {
        return match ($mode) {
            'rail' => '2',
            'air' => '3',
            'ship' => '4',
            default => '1',
        };
    }

    protected function quantityUnit(string $unit): string
    {
        $normalised = strtoupper(trim($unit));

        return match ($normalised) {
            'PIECE', 'PIECES', 'PC', 'PCS' => 'PCS',
            'NUMBER', 'NUMBERS', 'NO', 'NOS' => 'NOS',
            'KILOGRAM', 'KILOGRAMS', 'KG', 'KGS' => 'KGS',
            'GRAM', 'GRAMS', 'GM', 'GMS' => 'GMS',
            'LITRE', 'LITRES', 'LITER', 'LITERS', 'LTR' => 'LTR',
            'METER', 'METERS', 'METRE', 'METRES', 'MTR' => 'MTR',
            'BAG', 'BAGS' => 'BAG',
            'BOTTLE', 'BOTTLES', 'BTL' => 'BTL',
            'BOX', 'BOXES' => 'BOX',
            'CARTON', 'CARTONS', 'CTN' => 'CTN',
            'DOZEN', 'DOZENS', 'DOZ' => 'DOZ',
            'PACK', 'PACKS', 'PACKET', 'PACKETS', 'PAC' => 'PAC',
            'PAIR', 'PAIRS', 'PRS' => 'PRS',
            'QUINTAL', 'QUINTALS', 'QTL' => 'QTL',
            'ROLL', 'ROLLS', 'ROL' => 'ROL',
            'SET', 'SETS' => 'SET',
            'SQUARE FEET', 'SQUARE FOOT', 'SQF' => 'SQF',
            'SQUARE METER', 'SQUARE METERS', 'SQUARE METRE', 'SQUARE METRES', 'SQM' => 'SQM',
            'TON', 'TONS', 'TONNE', 'TONNES' => 'TON',
            default => preg_match('/^[A-Z]{3}$/', $normalised) ? $normalised : 'NOS',
        };
    }

    protected function validatePayload(array $payload): void
    {
        $errors = [];

        if (! preg_match('/^[0-9A-Z\/-]{1,16}$/', (string) $payload['docNo'])) {
            $errors[] = 'a valid invoice document number (maximum 16 characters)';
        }
        if (! preg_match('/^\d{2}[0-9A-Z]{13}$/', (string) $payload['fromGstin'])) {
            $errors[] = 'a valid supplier GSTIN';
        }
        if ((int) $payload['fromStateCode'] < 1
            || (int) $payload['fromPincode'] < 100000
            || (int) $payload['fromPincode'] > 999999) {
            $errors[] = 'the supplier state code and PIN code';
        }
        if ((int) $payload['toStateCode'] < 1
            || (int) $payload['toPincode'] < 100000
            || (int) $payload['toPincode'] > 999999) {
            $errors[] = 'the recipient state code and PIN code';
        }
        if ($payload['fromGstin'] !== ''
            && (int) substr((string) $payload['fromGstin'], 0, 2) !== (int) $payload['fromStateCode']) {
            $errors[] = 'a supplier state code matching the supplier GSTIN';
        }
        if ($payload['toGstin'] !== 'URP'
            && (! preg_match('/^\d{2}[0-9A-Z]{13}$/', (string) $payload['toGstin'])
                || (int) substr((string) $payload['toGstin'], 0, 2) !== (int) $payload['toStateCode'])) {
            $errors[] = 'a recipient GSTIN matching the destination state code';
        }
        if ((float) $payload['totalValue'] <= 0 || (float) $payload['totInvValue'] <= 0) {
            $errors[] = 'positive taxable and invoice values';
        }
        try {
            $documentDate = Carbon::createFromFormat('d/m/Y', (string) $payload['docDate'])->startOfDay();
            if ($documentDate->isFuture() || $documentDate->lt(now()->subDays(180)->startOfDay())) {
                $errors[] = 'a document date between today and the previous 180 days';
            }
        } catch (\Throwable) {
            $documentDate = null;
            $errors[] = 'a valid document date';
        }
        if ((int) $payload['transDistance'] < 1 || (int) $payload['transDistance'] > 4000) {
            $errors[] = 'a transport distance between 1 and 4000 km';
        }
        if ($payload['transporterId'] !== '' && ! preg_match('/^\d{2}[0-9A-Z]{13}$/', (string) $payload['transporterId'])) {
            $errors[] = 'a valid 15-character transporter GSTIN/TRANSIN';
        }
        if ($payload['transMode'] === '1' && blank($payload['vehicleNo']) && blank($payload['transporterId'])) {
            $errors[] = 'a vehicle number or transporter ID for road transport';
        }
        if ($payload['vehicleNo'] !== '' && ! preg_match('/^[0-9A-Z]{7,15}$/', (string) $payload['vehicleNo'])) {
            $errors[] = 'a valid vehicle number';
        }
        if ($payload['transMode'] !== '1' && blank($payload['transDocNo'])) {
            $errors[] = 'a transport document number for rail, air, or ship transport';
        }
        if ($payload['transDocNo'] !== '' && ! preg_match('/^[0-9A-Z\/-]{1,15}$/i', (string) $payload['transDocNo'])) {
            $errors[] = 'a valid transport document number of at most 15 characters';
        }
        if ($payload['transMode'] === '2' && ! preg_match('/^[PFL]/i', (string) $payload['transDocNo'])) {
            $errors[] = 'a rail document number starting with P, F, or L';
        }
        if ($payload['transMode'] === '4' && $payload['vehicleType'] !== 'O') {
            $errors[] = 'ODC vehicle type for ship transport';
        }
        if ($payload['transMode'] !== '1' && blank($payload['transDocDate'])) {
            $errors[] = 'a transport document date for rail, air, or ship transport';
        }
        if ($payload['transDocDate'] !== '' && $documentDate) {
            try {
                $transportDocumentDate = Carbon::createFromFormat('d/m/Y', (string) $payload['transDocDate'])->startOfDay();
                if ($transportDocumentDate->lt($documentDate) || $transportDocumentDate->isFuture()) {
                    $errors[] = 'a transport document date from the invoice date through today';
                }
            } catch (\Throwable) {
                $errors[] = 'a valid transport document date';
            }
        }
        if (count($payload['itemList']) < 1 || count($payload['itemList']) > 250) {
            $errors[] = 'between 1 and 250 items';
        }
        if (collect($payload['itemList'])->contains(
            fn (array $item) => ! preg_match('/^\d{4,8}$/', (string) $item['hsnCode'])
                || ! preg_match('/^[A-Z]{3}$/', (string) $item['qtyUnit'])
                || (float) $item['quantity'] <= 0
                || (float) $item['taxableAmount'] <= 0
        )) {
            $errors[] = 'a valid HSN code, quantity unit, quantity, and taxable amount for every item';
        }

        if ($errors !== []) {
            throw new RuntimeException('E-Way Bill requires '.implode(', ', $errors).'.');
        }
    }
}
