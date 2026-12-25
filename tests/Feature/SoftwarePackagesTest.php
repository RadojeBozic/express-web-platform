<?php

namespace Tests\Feature;

use App\Models\InvoiceRequest;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SoftwarePackagesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'database.connections.sqlite.url' => null]);
        Storage::fake();
        foreach ([
            '2025_08_05_220828_create_invoice_requests_table.php',
            '2025_08_07_223222_add_description_to_invoice_requests_table.php',
            '2025_08_07_224814_add_items_to_invoice_requests_table.php',
            '2026_12_11_120000_add_software_snapshot_to_invoice_requests.php',
        ] as $file) {
            (require database_path('migrations/'.$file))->up();
        }
    }

    public function test_catalog_codes_are_unique_and_all_fixed_prices_are_rsd(): void
    {
        $plans = $this->getJson('/api/software-packages')->assertOk()->json('packages');
        $this->assertCount(26, $plans);
        $this->assertCount(26, array_unique(array_column($plans, 'code')));
        foreach ($plans as $plan) {
            $this->assertSame('RSD', $plan['currency']);
            $this->assertSame($plan['amount_minor'] !== null && $plan['amount_minor'] > 0, $plan['billable']);
        }
    }

    public function test_agrobim_public_tariffs_and_terms_flow_to_snapshot_pdf_and_admin(): void
    {
        $expected = [
            'agrobim-paket-2-month' => [49000, 'month', 0],
            'agrobim-paket-2-year' => [490000, 'year', 1],
            'agrobim-paket-3-month' => [69000, 'month', 0],
            'agrobim-paket-3-year' => [690000, 'year', 2],
            'agrobim-extra-paket-3-month' => [99000, 'month', 0],
            'agrobim-extra-paket-3-year' => [990000, 'year', 5],
            'agrobim-listing-highlight-15days' => [29000, 'days15', null],
        ];
        foreach ($expected as $code => [$amount, $period, $quota]) {
            $response = $this->postJson('/api/software-invoice-request', [
                'name' => 'Agro Test', 'email' => 'agro@example.test', 'package_code' => $code,
                'amount_minor' => 1, 'currency' => 'eur', 'period' => 'tampered',
            ])->assertCreated();
            $invoice = InvoiceRequest::findOrFail($response->json('invoice.id'));
            $this->assertStringStartsWith('Agro BiM Digital ', $invoice->software_snapshot['name']);
            $this->assertSame($amount, $invoice->total_cents);
            $this->assertSame('rsd', $invoice->currency);
            $this->assertSame($period, $invoice->software_snapshot['period']);
            $this->assertSame($quota, $invoice->software_snapshot['assistance_quota'] ?? null);
            $html = view('pdf.software-invoice', compact('invoice'))->render();
            $this->assertStringContainsString(number_format($amount / 100, 2, ',', '.').' RSD', $html);
            $this->assertStringContainsString($period === 'days15' ? '15 dana / jednokratno' : ($period === 'year' ? '12 meseci / godišnje' : '1 mesec / mesečno'), $html);
            $this->assertStringContainsString($invoice->software_snapshot['conditions'], $html);
            $this->get('/api/invoice-request/'.$invoice->id.'/pdf')->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $snapshot = $invoice->software_snapshot;
            config(['software_packages' => []]);
            $invoice->generatePDF(true);
            $this->assertSame($snapshot, $invoice->fresh()->software_snapshot);
            config(['software_packages' => require config_path('software_packages.php')]);
        }
        $admin = new \App\Models\User;
        $admin->forceFill(['id' => 1, 'name' => 'Admin', 'email' => 'admin@example.test', 'role' => 'admin']);
        $this->actingAs($admin, 'sanctum');
        $this->getJson('/api/admin/invoices')->assertOk()->assertJsonCount(7);
    }

    public function test_free_agrobim_and_expert_quote_never_create_proformas(): void
    {
        foreach (['agrobim-free-month', 'agrobim-free-year', 'agrobim-expert-custom'] as $code) {
            $this->postJson('/api/software-invoice-request', ['name' => 'Test', 'email' => 'test@example.test', 'package_code' => $code])
                ->assertUnprocessable()->assertJsonValidationErrors('package_code');
        }
        $this->assertSame(0, InvoiceRequest::count());
    }

    public function test_both_products_regular_beta_and_annual_flow_to_native_currency_pdf_despite_tampering(): void
    {
        foreach ([
            'ekomplet-start-regular-monthly' => 149900,
            'ekomplet-start-beta-monthly' => 99900,
            'gbs-plus-month' => 399000,
            'gbs-plus-year' => 4070000,
            'gbs-pro-month' => 999000,
            'gbs-pro-year' => 10190000,
            'gbs-enterprise-month' => 1999000,
            'gbs-enterprise-year' => 20390000,
        ] as $code => $amount) {
            $result = $this->postJson('/api/software-invoice-request', [
                'name' => 'Test Company', 'email' => 'test@example.test', 'package_code' => $code,
                'amount_minor' => 1, 'currency' => 'eur', 'period' => 'year', 'qty' => 99,
                'items' => [['name' => 'tampered', 'unit_price_cents' => 1]], 'tax_treatment' => 'tampered',
            ])->assertCreated()->assertJsonPath('document_status', 'proforma_created')->assertJsonPath('final_invoice_status', 'not_issued');
            $invoice = InvoiceRequest::findOrFail($result->json('invoice.id'));
            $this->assertSame($amount, $invoice->total_cents);
            $this->assertSame('rsd', $invoice->currency);
            $this->assertSame($amount, $invoice->software_snapshot['amount_minor']);
            $this->assertSame(1, $invoice->software_snapshot['quantity']);
            $this->assertSame('not_vat_registered', $invoice->software_snapshot['tax_treatment']);
            $this->assertFalse($invoice->software_snapshot['auto_renew']);
            $html = view('pdf.software-invoice', compact('invoice'))->render();
            $this->assertStringContainsString(number_format($amount / 100, 2, ',', '.').' RSD', $html);
            $this->assertStringNotContainsString('117.5', $html);
            $this->assertStringContainsString(str_ends_with($code, '-year') ? '12 meseci' : '1 mesec', $html);
            $pdf = $this->get('/api/invoice-request/'.$invoice->id.'/pdf')->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringStartsWith('%PDF-', $pdf->getContent());
            // Config changes and admin status updates must not change the issued document.
            config(['software_packages' => []]);
            $invoice->status = 'paid'; $invoice->save(); $invoice->generatePDF(true);
            $this->assertSame($amount, $invoice->fresh()->software_snapshot['amount_minor']);
            $this->assertStringContainsString(number_format($amount / 100, 2, ',', '.').' RSD', view('pdf.software-invoice', compact('invoice'))->render());
            config(['software_packages' => require config_path('software_packages.php')]);
        }
    }

    public function test_gbs_capacity_and_free_basic_for_both_periods(): void
    {
        $plans = collect($this->getJson('/api/software-packages')->assertOk()->json('packages'))->keyBy('code');
        foreach (['month', 'year'] as $period) {
            foreach (['Basic' => 1, 'Plus' => 5, 'Pro' => 10, 'Enterprise' => 20] as $name => $capacity) {
                $plan = $plans['gbs-'.strtolower($name).'-'.$period];
                $this->assertSame(['gbs', $name, $capacity, $period], [$plan['product'], $plan['name'], $plan['capacity'], $plan['period']]);
                $this->assertSame($name === 'Basic' ? 'free' : 'regular', $plan['offer']);
            }
            $code = 'gbs-basic-'.$period;
            $this->assertSame(0, $plans[$code]['amount_minor']);
            $this->assertFalse($plans[$code]['billable']);
            $this->postJson('/api/software-invoice-request', [
                'package_code' => $code, 'name' => 'Test', 'email' => 'test@example.test', 'amount_minor' => 399000,
            ])->assertUnprocessable()->assertJsonValidationErrors('package_code');
        }
        $this->assertSame(0, InvoiceRequest::count());
    }

    public function test_unknown_and_custom_offers_cannot_create_documents(): void
    {
        foreach (['unknown', 'ekomplet-custom', 'gbs-custom'] as $code) {
            $this->postJson('/api/software-invoice-request', ['name' => 'Test', 'email' => 'test@example.test', 'package_code' => $code])
                ->assertUnprocessable()->assertJsonValidationErrors('package_code');
        }
        $this->assertSame(0, InvoiceRequest::count());
    }

    public function test_validation_does_not_save_incomplete_requests(): void
    {
        $this->postJson('/api/software-invoice-request', ['package_code' => 'gbs-plus-month'])->assertUnprocessable();
        $this->assertSame(0, InvoiceRequest::count());
    }

    public function test_software_price_snapshot_cannot_be_overwritten(): void
    {
        $id = $this->postJson('/api/software-invoice-request', ['name' => 'Test', 'email' => 'test@example.test', 'package_code' => 'gbs-plus-month'])->assertCreated()->json('invoice.id');
        $invoice = InvoiceRequest::findOrFail($id);
        $invoice->total_cents = 1;
        $this->expectException(\LogicException::class);
        $invoice->save();
    }

    public function test_admin_can_review_and_mark_paid_without_issuing_final_invoice_or_converting_currency(): void
    {
        $id = $this->postJson('/api/software-invoice-request', ['name' => 'Test', 'email' => 'test@example.test', 'package_code' => 'gbs-plus-year'])->assertCreated()->json('invoice.id');
        $admin = new \App\Models\User;
        $admin->forceFill(['id' => 1, 'name' => 'Admin', 'email' => 'admin@example.test', 'role' => 'admin']);
        $this->actingAs($admin, 'sanctum');
        $this->getJson('/api/admin/invoices')->assertOk()->assertJsonPath('0.software_snapshot.amount_minor', 4070000);
        $this->putJson('/api/invoice-request/'.$id.'/status', ['status' => 'paid'])->assertOk();
        $invoice = InvoiceRequest::findOrFail($id);
        $this->assertSame('paid', $invoice->status);
        $this->assertSame(4070000, $invoice->total_cents);
        $this->assertStringContainsString('Konačna faktura nije izdata.', view('pdf.software-invoice', compact('invoice'))->render());
        $this->putJson('/api/invoice-request/'.$id.'/status', ['status' => 'issued'])->assertUnprocessable();
    }

    public function test_non_admin_cannot_change_status(): void
    {
        $id = $this->postJson('/api/software-invoice-request', ['name' => 'Test', 'email' => 'test@example.test', 'package_code' => 'gbs-plus-month'])->assertCreated()->json('invoice.id');
        $user = new \App\Models\User;
        $user->forceFill(['id' => 2, 'name' => 'User', 'email' => 'test@example.test', 'role' => 'user']);
        $this->actingAs($user, 'sanctum');
        $this->putJson('/api/invoice-request/'.$id.'/status', ['status' => 'paid'])->assertForbidden();
        $this->assertSame('pending', InvoiceRequest::findOrFail($id)->status);
    }

    public function test_existing_web_service_request_and_eur_to_rsd_pdf_remain_compatible(): void
    {
        // Legacy creation is no longer public; seed the historical fixture explicitly.
        $invoice = InvoiceRequest::create([
            'name' => 'Web Test', 'email' => 'web@example.test', 'currency' => 'rsd',
            'items' => [['name' => 'Starter', 'qty' => 1, 'unit_price_cents' => 1000]],
            'amount' => 1000, 'total_cents' => 1000, 'status' => 'pending',
        ]);
        $id = $invoice->id;
        $this->assertNull($invoice->software_snapshot);
        $this->assertSame(1000, $invoice->total_cents);
        $this->assertStringContainsString('1.175,00', view('pdf.invoice', compact('invoice'))->render());
        $this->get('/api/invoice-request/'.$id.'/pdf')->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }
}
