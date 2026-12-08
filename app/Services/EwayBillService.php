<?php

namespace App\Services;

use App\Models\DeliveryChallan;
use App\Models\Business;
use App\Models\EwayBill;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class EwayBillService
{
    public function configured(?Business $business = null): bool
    {
        return (bool) ($business?->eway_enabled ?? config('eway_bill.enabled'))
            && filled($business?->eway_base_url ?? config('eway_bill.base_url'))
            && filled($business?->eway_generate_path ?? config('eway_bill.generate_path'));
    }

    public function generate(DeliveryChallan|EwayBill $document): array
    {
        $document->loadMissing(['items', 'business', 'branch']);
        $business = $document->business;

        if (! $this->configured($business)) {
            throw new RuntimeException(
                'E-Way Bill API is not configured. Add the authorised GSP/ASP credentials to the environment.'
            );
        }

        $payload = $this->buildPayload($document);
        $this->validatePayload($payload);

        $setting = fn (string $businessField, string $configKey, mixed $fallback = null): mixed =>
            $business?->{$businessField} ?? config('eway_bill.'.$configKey, $fallback);

        try {
            $timeout = (int) $setting('eway_timeout', 'timeout', 30);
            $response = Http::baseUrl(rtrim((string) $setting('eway_base_url', 'base_url'), '/'))
                ->acceptJson()
                ->asJson()
                ->timeout($timeout)
                ->connectTimeout(min(10, $timeout))
                ->withHeaders(array_filter([
                    'X-API-Key' => $setting('eway_api_key', 'api_key'),
                    'client-id' => $setting('eway_client_id', 'client_id'),
                    'client-secret' => $setting('eway_client_secret', 'client_secret'),
                    'gstin' => $setting('eway_gstin', 'gstin') ?: $business?->gstin,
                    'authtoken' => $setting('eway_auth_token', 'auth_token'),
                    'Idempotency-Key' => (string) $document->submission_key,
                ]))
                ->post((string) $setting('eway_generate_path', 'generate_path', '/eway-bills'), $payload);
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
            data_get($body, 'result.ewayBillNo'),
            data_get($body, 'result.ewbNo'),
        ], fn ($value) => filled($value));

        if (! $response->successful() || blank($ewayBillNo)) {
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
                ?? now()->toIso8601String(),
            'valid_until' => data_get($body, 'validUpto')
                ?? data_get($body, 'validUntil')
                ?? data_get($body, 'data.validUpto'),
            // Persist only the non-sensitive receipt fields. Some gateways echo
            // authentication material in their raw response payload.
            'response' => [
                'eway_bill_no' => (string) $ewayBillNo,
                'generated_at' => data_get($body, 'ewayBillDate')
                    ?? data_get($body, 'ewbDate')
                    ?? data_get($body, 'data.ewayBillDate'),
                'valid_until' => data_get($body, 'validUpto')
                    ?? data_get($body, 'validUntil')
                    ?? data_get($body, 'data.validUpto'),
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
        $fromStateCode = (int) ($business?->eway_state_code ?: config('eway_bill.from_state_code') ?: 0);
        $toStateCode = (int) ($isInvoice
            ? ($document->to_state_code ?: $this->stateCodeFromGstin($document->customer_gstin))
            : ($document->to_state_code ?: 0));
        $intraState = $fromStateCode > 0 && $fromStateCode === $toStateCode;
        $taxTotal = (float) $document->tax_total;
        $address = trim((string) ($branch?->address ?: $business?->address_line_1 ?: $business?->address));
        $address2 = trim((string) ($business?->address_line_2 ?: ''));
        $recipientName = $isInvoice ? $document->customer_name : $document->recipient_name;
        $recipientGstin = $isInvoice ? $document->customer_gstin : $document->recipient_gstin;
        $recipientAddress = $isInvoice
            ? ($document->dispatch_address ?: $document->shipping_address ?: $document->billing_address)
            : $document->delivery_address;
        $documentNo = $isInvoice ? $document->document_no : $document->challan_no;
        $documentDate = $isInvoice ? $document->document_date : $document->challan_date;

        return [
            'supplyType' => 'O',
            'subSupplyType' => $isInvoice ? '1' : $this->subSupplyType($document->purpose),
            'subSupplyDesc' => $isInvoice ? '' : $this->subSupplyDescription($document->purpose),
            'docType' => $isInvoice ? 'INV' : 'CHL',
            'docNo' => mb_substr(
                trim((string) preg_replace('/\s+/', ' ', str_replace('-', ' ', (string) $documentNo))),
                0,
                16,
            ),
            'docDate' => $documentDate->format('d/m/Y'),
            'fromGstin' => (string) ($business?->eway_gstin ?: config('eway_bill.gstin') ?: $branch?->gstin ?: $business?->gstin),
            'fromTrdName' => mb_substr((string) $business?->name, 0, 100),
            'fromAddr1' => mb_substr($address ?: 'NA', 0, 120),
            'fromAddr2' => mb_substr($address2, 0, 120),
            'fromPlace' => mb_substr((string) ($branch?->city ?: $business?->city ?: 'NA'), 0, 50),
            'fromPincode' => (int) ($business?->eway_pincode ?: config('eway_bill.from_pincode') ?: $business?->postal_code),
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
            'cgstValue' => $intraState ? round($taxTotal / 2, 2) : 0,
            'sgstValue' => $intraState ? round($taxTotal / 2, 2) : 0,
            'igstValue' => $intraState ? 0 : round($taxTotal, 2),
            'cessValue' => 0,
            'cessNonAdvolValue' => 0,
            'otherValue' => 0,
            'totInvValue' => round((float) ($isInvoice ? $document->invoice_value : $document->grand_total), 2),
            'transporterId' => (string) ($document->transporter_id ?: ''),
            'transporterName' => mb_substr((string) ($document->transporter_name ?: ''), 0, 100),
            'transDocNo' => (string) ($document->transport_document_no ?: ''),
            'transMode' => $this->transportMode($document->transport_mode),
            'transDistance' => (string) ((int) $document->distance_km),
            'transDocDate' => $document->transport_document_date?->format('d/m/Y') ?: '',
            'vehicleNo' => strtoupper((string) ($document->vehicle_no ?: '')),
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
            'BOX', 'BOXES' => 'BOX',
            'SET', 'SETS' => 'SET',
            default => mb_substr($normalised ?: 'NOS', 0, 8),
        };
    }

    protected function validatePayload(array $payload): void
    {
        $errors = [];

        if (! preg_match('/^[0-9A-Z]{15}$/', (string) $payload['fromGstin'])) {
            $errors[] = 'a valid supplier GSTIN';
        }
        if ((int) $payload['fromStateCode'] < 1 || (int) $payload['fromPincode'] < 100000) {
            $errors[] = 'the supplier state code and PIN code';
        }
        if ((int) $payload['toStateCode'] < 1 || (int) $payload['toPincode'] < 100000) {
            $errors[] = 'the recipient state code and PIN code';
        }
        if ((int) $payload['transDistance'] < 1 || (int) $payload['transDistance'] > 4000) {
            $errors[] = 'a transport distance between 1 and 4000 km';
        }
        if ($payload['transMode'] === '1' && blank($payload['vehicleNo']) && blank($payload['transporterId'])) {
            $errors[] = 'a vehicle number or transporter ID for road transport';
        }
        if ($payload['transMode'] !== '1' && blank($payload['transDocNo'])) {
            $errors[] = 'a transport document number for rail, air, or ship transport';
        }
        if (collect($payload['itemList'])->contains(fn (array $item) => empty($item['hsnCode']))) {
            $errors[] = 'an HSN code for every item';
        }

        if ($errors !== []) {
            throw new RuntimeException('E-Way Bill requires '.implode(', ', $errors).'.');
        }
    }
}
