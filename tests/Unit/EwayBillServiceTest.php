<?php

namespace Tests\Unit;

use App\Models\Branch;
use App\Models\Business;
use App\Models\EwayBill;
use App\Models\EwayBillItem;
use App\Models\Invoice;
use App\Services\EwayBillService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class EwayBillServiceTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_complete_configuration_is_detected_and_can_be_checked_without_generating_a_bill(): void
    {
        $business = $this->configuredBusiness();
        Http::fake([
            'https://gsp.example.test/api/eway-bills' => Http::response('', 405),
        ]);

        $service = app(EwayBillService::class);

        $this->assertSame([], $service->configurationIssues($business));
        $this->assertTrue($service->configured($business));
        $this->assertSame(405, $service->testConnection($business)['status']);

        Http::assertSent(function ($request): bool {
            return $request->method() === 'OPTIONS'
                && $request->url() === 'https://gsp.example.test/api/eway-bills'
                && $request->hasHeader('X-API-Key', 'test-api-key')
                && $request->hasHeader('gstin', '33ABCDE1234F1Z5');
        });
    }

    public function test_configuration_reports_missing_operational_fields(): void
    {
        $business = new Business([
            'eway_enabled' => true,
            'eway_base_url' => 'not-a-url',
            'eway_generate_path' => '',
            'eway_gstin' => 'INVALID',
            'eway_state_code' => '',
            'eway_pincode' => '123',
        ]);

        $issues = app(EwayBillService::class)->configurationIssues($business);

        $this->assertNotEmpty($issues);
        $this->assertStringContainsString('gateway base URL', implode(' ', $issues));
        $this->assertStringContainsString('supplier GSTIN', implode(' ', $issues));
        $this->assertStringContainsString('API key', implode(' ', $issues));
    }

    public function test_configuration_rejects_a_supplier_state_that_does_not_match_the_gstin(): void
    {
        $business = $this->configuredBusiness();
        $business->eway_state_code = '29';

        $issues = app(EwayBillService::class)->configurationIssues($business);

        $this->assertStringContainsString('must match the supplier GSTIN', implode(' ', $issues));
        $this->assertFalse(app(EwayBillService::class)->configured($business));
    }

    public function test_gateway_authentication_failure_is_reported_safely(): void
    {
        $business = $this->configuredBusiness();
        Http::fake([
            'https://gsp.example.test/api/eway-bills' => Http::response(['message' => 'denied'], 401),
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('rejected the saved credentials');

        app(EwayBillService::class)->testConnection($business);
    }

    public function test_payload_preserves_document_hyphens_and_generation_parses_nested_receipt(): void
    {
        Carbon::setTestNow('2026-12-09 12:00:00');
        $business = $this->configuredBusiness();
        $bill = new EwayBill([
            'document_no' => 'EWB-2026-0001',
            'document_date' => Carbon::parse('2026-12-09'),
            'customer_name' => 'Test Customer',
            'customer_gstin' => '29ABCDE1234F1Z5',
            'shipping_address' => 'Bengaluru 560001',
            'to_place' => 'Bengaluru',
            'to_state' => 'Karnataka',
            'to_state_code' => '29',
            'to_pincode' => '560001',
            'transport_mode' => 'road',
            'vehicle_no' => 'KA01AB1234',
            'vehicle_type' => 'regular',
            'distance_km' => 350,
            'subtotal' => 1000,
            'tax_total' => 180,
            'invoice_value' => 1180,
            'submission_key' => 'ed019970-e7af-46c3-bec2-79d5145b42ef',
        ]);
        $bill->setRelation('business', $business);
        $bill->setRelation('branch', new Branch([
            'city' => 'Chennai',
            'address' => 'Chennai 600001',
            'gstin' => '33ABCDE1234F1Z5',
        ]));
        $bill->setRelation('invoice', new Invoice([
            'document_no' => 'INV-2026-0001',
            'document_date' => Carbon::parse('2026-12-08'),
        ]));
        $bill->setRelation('items', collect([
            new EwayBillItem([
                'item_name' => 'Laptop',
                'description' => 'Laptop computer',
                'hsn_code' => '8471',
                'qty' => 1,
                'unit_name' => 'NOS',
                'taxable_value' => 1000,
                'tax_percent' => 18,
            ]),
        ]));

        Http::fake([
            'https://gsp.example.test/api/eway-bills' => Http::response([
                'data' => [
                    'ewayBillNo' => '12345678901234',
                    'ewayBillDate' => '09/12/2026 10:30:00 AM',
                    'validUpto' => '10/12/2026 11:59:00 PM',
                ],
            ]),
        ]);

        $service = app(EwayBillService::class);
        $payload = $service->buildPayload($bill);
        $result = $service->generate($bill);

        $this->assertSame('INV-2026-0001', $payload['docNo']);
        $this->assertSame('08/12/2026', $payload['docDate']);
        $this->assertSame(33, $payload['fromStateCode']);
        $this->assertSame('12345678901234', $result['eway_bill_no']);
        $this->assertSame(200, $result['response']['http_status']);
    }

    public function test_quantity_units_are_normalised_to_three_character_gst_codes(): void
    {
        $service = new class extends EwayBillService
        {
            public function unitForTest(string $unit): string
            {
                return $this->quantityUnit($unit);
            }
        };

        $this->assertSame('BTL', $service->unitForTest('Bottle'));
        $this->assertSame('SQM', $service->unitForTest('Square Metres'));
        $this->assertSame('NOS', $service->unitForTest('Custom Unit'));
    }

    private function configuredBusiness(): Business
    {
        return new Business([
            'name' => 'Test Business',
            'gstin' => '33ABCDE1234F1Z5',
            'postal_code' => '600001',
            'city' => 'Chennai',
            'address_line_1' => 'Chennai 600001',
            'eway_enabled' => true,
            'eway_base_url' => 'https://gsp.example.test/api',
            'eway_generate_path' => '/eway-bills',
            'eway_api_key' => 'test-api-key',
            'eway_gstin' => '33ABCDE1234F1Z5',
            'eway_state_code' => '33',
            'eway_pincode' => '600001',
            'eway_timeout' => 30,
        ]);
    }
}
