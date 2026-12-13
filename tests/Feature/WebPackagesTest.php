<?php

namespace Tests\Feature;

use App\Models\InvoiceRequest;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class WebPackagesTest extends TestCase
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

    public static function tariffs(): array
    {
        return [
            'Plus monthly' => ['web-plus', 'month', 490000, 490000, 1, 0],
            'Plus annual' => ['web-plus', 'year', 4788000, 399000, 12, 1092000],
            'Pro monthly' => ['web-pro', 'month', 699000, 699000, 1, 0],
            'Pro annual' => ['web-pro', 'year', 6948000, 579000, 12, 1440000],
            'Napredni monthly' => ['web-napredni', 'month', 1099000, 1099000, 1, 0],
            'Napredni annual' => ['web-napredni', 'year', 11148000, 929000, 12, 2040000],
        ];
    }

    private function payload(string $code = 'web-pro', string $period = 'year'): array
    {
        return ['package_code' => $code, 'period' => $period, 'name' => 'Local Web Test', 'email' => 'web@example.test', 'description' => 'Local only', 'locale' => 'sr'];
    }

    // Dompdf's DejaVu CID text is UTF-16BE in Flate-compressed page content streams.
    // Inspect the generated PDF itself, independently of the HTML assertions.
    private function assertPdfContains(string $pdf, string $text): void
    {
        preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $pdf, $streams);
        $decoded = '';
        foreach ($streams[1] as $stream) {
            $decoded .= (@gzuncompress($stream) ?: $stream)."\n";
        }
        $this->assertTrue(str_contains($decoded, mb_convert_encoding($text, 'UTF-16BE', 'UTF-8')) || str_contains($decoded, $text), 'PDF text missing: '.$text);
    }

    public function test_catalog_is_the_price_and_feature_source(): void
    {
        $catalog = $this->getJson('/api/web-packages')->assertOk()->assertJsonPath('currency', 'RSD')->assertJsonMissingPath('exchange_rate')->json();
        $this->assertCount(3, $catalog['plans']);
        foreach (self::tariffs() as [$code, $period, $total, $unit, $months, $saving]) {
            $plan = collect($catalog['plans'])->firstWhere('code', $code);
            $this->assertSame(['months' => $months, 'unit_price_cents' => $unit, 'total_cents' => $total, 'savings_cents' => $saving], $plan['tariffs'][$period]);
            $this->assertSame($total, $unit * $months);
        }
        $this->assertSame('extra', $catalog['plans'][0]['features']['hosting']);
        $this->assertSame('included', $catalog['plans'][2]['features']['maintenance']);
    }

    #[DataProvider('tariffs')]
    public function test_confirmed_tariff_is_saved_and_rendered_despite_browser_tampering(string $code, string $period, int $total, int $unit, int $months, int $saving): void
    {
        $response = $this->postJson('/api/web-invoice-request', $this->payload($code, $period) + [
            'amount' => 1, 'total_cents' => 1, 'unit_price_cents' => 1, 'months' => 99,
            'currency' => 'eur', 'exchange_rate' => 1, 'discount' => 90,
        ])->assertCreated()->assertJsonPath('document_status', 'proforma_created')->assertJsonPath('final_invoice_status', 'not_issued');
        $invoice = InvoiceRequest::findOrFail($response->json('invoice.id'));
        $s = $invoice->software_snapshot;
        $this->assertSame('web_package', $s['document_type']);
        $this->assertSame($code, $s['package_code']); $this->assertSame($period, $s['period']);
        $this->assertSame($total, $invoice->total_cents); $this->assertSame('rsd', $invoice->currency);
        $this->assertSame($unit, $s['unit_price_cents']); $this->assertSame($months, $s['months']);
        $this->assertSame($saving, $s['savings_cents']); $this->assertFalse($s['auto_renew']);
        $this->assertSame($months, $invoice->items[0]['qty']);
        $this->assertSame($total, $s['payment_amount_minor']);
        $this->assertSame('RSD', $s['currency']);
        $this->assertArrayNotHasKey('exchange_rate', $s);
        $this->assertSame($months, $s['quantity']);
        $html = view('pdf.web-package', compact('invoice'))->render();
        $amountText = number_format($total / 100, 2, ',', '.').' RSD';
        $this->assertStringContainsString($amountText, $html);
        $this->assertStringNotContainsString('EUR', $html);
        $this->assertStringNotContainsString(__('web_packages.rate', [], 'sr'), $html);
        $this->assertSame($total, $invoice->fresh()->total_cents);
        if ($period === 'year') $this->assertPdfContains(Storage::get($invoice->pdfRelativePath()), number_format($saving / 100, 2, ',', '.').' RSD');
        $this->assertStringContainsString($months.' × '.number_format($unit / 100, 2, ',', '.').' RSD', $html);
        $pdf = $this->get('/api/invoice-request/'.$invoice->id.'/pdf')->assertOk()->assertHeader('Content-Type', 'application/pdf')->getContent();
        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertPdfContains($pdf, $amountText);
        $this->assertPdfContains($pdf, number_format($unit / 100, 2, ',', '.').' RSD');
        Storage::assertExists($invoice->pdfRelativePath());
    }

    public function test_unknown_codes_dotted_paths_and_invalid_periods_are_rejected(): void
    {
        foreach (['unknown', 'web-pro.tariffs', 'ekomplet-start-regular-monthly'] as $code) {
            $this->postJson('/api/web-invoice-request', $this->payload($code))->assertUnprocessable()->assertJsonValidationErrors('package_code');
        }
        foreach (['weekly', '', null] as $period) {
            $this->postJson('/api/web-invoice-request', array_replace($this->payload(), ['period' => $period]))->assertUnprocessable()->assertJsonValidationErrors('period');
        }
        $this->assertSame(0, InvoiceRequest::count());
    }

    public function test_customer_email_note_and_language_validation_is_localized(): void
    {
        foreach (['sr', 'en', 'de'] as $locale) {
            $response = $this->postJson('/api/web-invoice-request', array_replace($this->payload(), ['name' => ' ', 'email' => 'bad', 'description' => str_repeat('x', 1001), 'locale' => $locale]))
                ->assertUnprocessable()->assertJsonValidationErrors(['name', 'email', 'description']);
            $this->assertSame(__('web_packages.validation.email', [], $locale), $response->json('errors.email.0'));
        }
        $this->postJson('/api/web-invoice-request', array_replace($this->payload(), ['locale' => 'xx']))->assertUnprocessable()->assertJsonValidationErrors('locale');
        $this->assertSame(0, InvoiceRequest::count());
    }

    public function test_rsd_snapshot_and_pdf_ignore_new_catalog_prices_and_rates(): void
    {
        $id = $this->postJson('/api/web-invoice-request', $this->payload('web-pro', 'year'))->assertCreated()->json('invoice.id');
        $invoice = InvoiceRequest::findOrFail($id);
        $original = $invoice->software_snapshot;
        config(['web_packages.plans.web-pro.tariffs.year.total_cents' => 1, 'web_packages.legacy_eur_rsd_rate' => 1]);
        $invoice->status = 'paid'; $invoice->save(); $invoice->generatePDF(true);
        $this->assertSame($original, $invoice->fresh()->software_snapshot);
        $this->assertPdfContains(Storage::get($invoice->pdfRelativePath()), '69.480,00 RSD');
        $this->assertPdfContains(Storage::get($invoice->pdfRelativePath()), '5.790,00 RSD');
        $invoice->software_snapshot = array_replace($original, ['amount_minor' => 1]);
        $this->expectException(\LogicException::class); $invoice->save();
    }

    public function test_existing_admin_lists_months_and_can_approve_without_issuing_invoice(): void
    {
        $id = $this->postJson('/api/web-invoice-request', $this->payload('web-napredni', 'year'))->assertCreated()->json('invoice.id');
        $admin = new User;
        $admin->forceFill(['id' => 1, 'name' => 'Admin', 'email' => 'admin@example.test', 'role' => 'admin']);
        $this->actingAs($admin, 'sanctum');
        $this->getJson('/api/admin/invoices')->assertOk()->assertJsonPath('0.total_cents', 11148000)->assertJsonPath('0.software_snapshot.months', 12)->assertJsonPath('0.software_snapshot.unit_price_cents', 929000);
        $this->putJson('/api/invoice-request/'.$id.'/status', ['status' => 'approved'])->assertOk();
        $this->assertSame(11148000, InvoiceRequest::findOrFail($id)->total_cents);
        $this->putJson('/api/invoice-request/'.$id.'/status', ['status' => 'issued'])->assertUnprocessable();
    }

    public function test_all_pdf_locales_render_and_catalog_currency_remains_rsd(): void
    {
        foreach (['sr', 'en', 'de'] as $locale) {
            $id = $this->postJson('/api/web-invoice-request', array_replace($this->payload('web-plus', 'year'), ['locale' => $locale]))->assertCreated()->json('invoice.id');
            $invoice = InvoiceRequest::findOrFail($id);
            $this->assertStringContainsString('lang="'.$locale.'"', view('pdf.web-package', compact('invoice'))->render());
            $this->assertSame(__('web_packages.packageName', ['plan' => 'Plus'], $locale), $invoice->software_snapshot['name']);
            $this->assertPdfContains(Storage::get($invoice->pdfRelativePath()), '47.880,00 RSD');
        }
    }

    public static function historicalTariffs(): array
    {
        return [
            'EUR Plus monthly' => ['web-plus', 'month', 4100, 4100, 1, 0],
            'EUR Plus annual' => ['web-plus', 'year', 40800, 3400, 12, 8400],
            'EUR Pro monthly' => ['web-pro', 'month', 5900, 5900, 1, 0],
            'EUR Pro annual' => ['web-pro', 'year', 58800, 4900, 12, 12000],
            'EUR Napredni monthly' => ['web-napredni', 'month', 9500, 9500, 1, 0],
            'EUR Napredni annual' => ['web-napredni', 'year', 94800, 7900, 12, 19200],
        ];
    }

    private function historicalInvoice(string $code = 'web-pro', string $period = 'year', int $total = 58800, int $unit = 4900, int $months = 12, int $saving = 12000): InvoiceRequest
    {
        // Fixed issued EUR snapshot, independent of the current RSD catalog.
        $snapshot = [
            'document_type' => 'web_package', 'product' => 'web', 'package_code' => $code,
            'code' => $code.'-'.$period, 'plan_key' => substr($code, 4), 'name' => 'Historical EUR '.substr($code, 4),
            'period' => $period, 'period_count' => $months, 'months' => $months, 'quantity' => $months,
            'unit' => 'month', 'unit_price_cents' => $unit, 'amount_minor' => $total, 'savings_cents' => $saving,
            'currency' => 'EUR', 'exchange_rate' => 117.5, 'payment_currency' => 'RSD',
            'payment_amount_minor' => (int) round($total * 117.5), 'tax_treatment' => 'not_vat_registered',
            'payment_method' => 'bank_transfer', 'auto_renew' => false, 'locale' => 'sr',
        ];
        $invoice = InvoiceRequest::create([
            'name' => 'Historical EUR buyer', 'email' => 'web@example.test', 'currency' => 'eur',
            'amount' => $total, 'total_cents' => $total, 'status' => 'pending', 'software_snapshot' => $snapshot,
            'items' => [['name' => $snapshot['name'], 'qty' => $months, 'unit_price_cents' => $unit]],
        ]);
        $invoice->generatePDF();
        return $invoice;
    }

    #[DataProvider('historicalTariffs')]
    public function test_historical_eur_documents_keep_original_prices_rate_pdf_and_immutability(string $code, string $period, int $total, int $unit, int $months, int $saving): void
    {
        $invoice = $this->historicalInvoice($code, $period, $total, $unit, $months, $saving);
        $original = $invoice->software_snapshot;
        $pdf = Storage::get($invoice->pdfRelativePath());
        config(['web_packages.currency' => 'RSD', 'web_packages.plans' => [], 'web_packages.legacy_eur_rsd_rate' => 1]);
        $download = $this->get('/api/invoice-request/'.$invoice->id.'/pdf')->assertOk()->getContent();
        $this->assertSame($pdf, $download);
        $invoice->status = 'approved'; $invoice->save(); $invoice->generatePDF(true);
        $this->assertSame($original, $invoice->fresh()->software_snapshot);
        $this->assertSame('eur', $invoice->fresh()->currency);
        $this->assertSame($total, $invoice->fresh()->total_cents);
        $regenerated = Storage::get($invoice->pdfRelativePath());
        $this->assertPdfContains($regenerated, number_format($total / 100, 2, ',', '.').' EUR');
        $this->assertPdfContains($regenerated, number_format($unit / 100, 2, ',', '.').' EUR');
        $this->assertPdfContains($regenerated, number_format($original['payment_amount_minor'] / 100, 2, ',', '.').' RSD');
        $this->assertPdfContains($regenerated, '1 EUR = 117,50 RSD');
        $invoice->total_cents = 1;
        $this->expectException(\LogicException::class); $invoice->save();
    }

    public function test_admin_and_user_lists_mix_native_rsd_and_historical_eur_without_conversion(): void
    {
        $old = $this->historicalInvoice();
        $new = $this->postJson('/api/web-invoice-request', $this->payload())->assertCreated()->json('invoice.id');
        $admin = (new User)->forceFill(['id' => 3, 'name' => 'Admin', 'email' => 'web@example.test', 'role' => 'admin']);
        $this->actingAs($admin, 'sanctum');
        foreach (['/api/admin/invoices', '/api/my-invoices'] as $endpoint) {
            $rows = collect($this->getJson($endpoint)->assertOk()->json())->keyBy('id');
            $this->assertSame('eur', $rows[$old->id]['currency']);
            $this->assertSame(58800, $rows[$old->id]['total_cents']);
            $this->assertSame(4900, $rows[$old->id]['software_snapshot']['unit_price_cents']);
            $this->assertSame(117.5, $rows[$old->id]['software_snapshot']['exchange_rate']);
            $this->assertSame('rsd', $rows[$new]['currency']);
            $this->assertSame(6948000, $rows[$new]['total_cents']);
            $this->assertSame(579000, $rows[$new]['software_snapshot']['unit_price_cents']);
            $this->assertArrayNotHasKey('exchange_rate', $rows[$new]['software_snapshot']);
        }
        $this->get('/api/invoice-request/'.$old->id.'/pdf')->assertOk();
        $this->get('/api/invoice-request/'.$new.'/pdf')->assertOk();
    }
}
