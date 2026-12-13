<?php

namespace Tests\Feature;

use App\Models\InvoiceRequest;
use App\Models\User;
use App\Services\ServiceCatalog;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ServiceOrdersTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'database.connections.sqlite.url' => null]);
        Storage::fake(); Mail::fake(); Http::preventStrayRequests();
        foreach (['2025_08_05_220828_create_invoice_requests_table.php', '2025_08_07_223222_add_description_to_invoice_requests_table.php', '2025_08_07_224814_add_items_to_invoice_requests_table.php', '2026_12_11_120000_add_software_snapshot_to_invoice_requests.php'] as $file) (require database_path('migrations/'.$file))->up();
    }

    public static function services(): array
    {
        $amounts = [119000,239000,349000,469000,589000,2250000,4590000,4590000,5790000,6990000,11690000,23490000,34990000,10490000,46990000,58690000,70490000,119000,119000,299000,null,589000,469000];
        $cases = [];
        foreach ($amounts as $index => $amount) {
            $id = $index + 1;
            $cases['svc-'.$id] = ['svc-'.$id, $amount, !in_array($id, [7,9,10,11,12,13,14,15,16,17,21], true)];
        }
        return $cases;
    }

    private function payload(array $items = [['service_code' => 'svc-20', 'qty' => 2], ['service_code' => 'svc-19', 'qty' => 1]], string $locale = 'sr'): array
    {
        return ['name' => 'Local services', 'email' => 'services@example.test', 'locale' => $locale,
            'catalog_revision' => ServiceCatalog::revision(), 'items' => $items];
    }

    private function assertPdfContains(string $pdf, string $text): void
    {
        preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $pdf, $streams);
        $decoded = '';
        foreach ($streams[1] as $stream) $decoded .= (@gzuncompress($stream) ?: $stream)."\n";
        $this->assertTrue(str_contains($decoded, mb_convert_encoding($text, 'UTF-16BE', 'UTF-8')) || str_contains($decoded, $text), 'Missing PDF text: '.$text);
    }

    #[DataProvider('services')]
    public function test_all_23_codes_have_approved_rsd_tariff_and_server_enforced_purchase_mode(string $code, ?int $amount, bool $billable): void
    {
        $catalog = $this->getJson('/api/service-catalog')->assertOk()->assertJsonPath('currency', 'RSD')->assertJsonPath('version', 2)->json();
        $this->assertCount(23, $catalog['services']);
        $this->assertCount(23, array_unique(array_column($catalog['services'], 'code')));
        $service = collect($catalog['services'])->firstWhere('code', $code);
        $this->assertSame($amount, $service['amount_minor']);
        $this->assertSame($billable ? 'base' : 'quote', $service['mode']);
        $this->assertSame($amount === null ? 'negotiated' : 'starting', $service['price_type']);
        $this->assertSame(['sr','en','de'], array_keys($service['names']));
        foreach (['/api/invoice-request', '/api/service-invoice-request'] as $endpoint) {
            $response = $this->postJson($endpoint, $this->payload([['service_code' => $code, 'qty' => 1, 'unit_price_cents' => 1, 'name' => 'forged', 'unit' => 'hour', 'period' => 'month']]) + ['currency' => 'eur', 'amount' => 1, 'software_snapshot' => ['amount_minor' => 1]]);
            if (!$billable) { $response->assertUnprocessable()->assertJsonValidationErrors('items.0.service_code'); continue; }
            $response->assertCreated()->assertJsonPath('invoice.currency', 'rsd')->assertJsonPath('invoice.total_cents', $amount)
                ->assertJsonPath('invoice.pricing_version', 'services-rsd-v2')->assertJsonPath('final_invoice_status', 'not_issued');
            $s = $response->json('invoice.software_snapshot');
            $this->assertSame('RSD', $s['currency']); $this->assertSame($amount, $s['amount_minor']);
            $this->assertSame($service['names']['sr'], $s['items'][0]['name']);
            $this->assertSame($service['period'], $s['items'][0]['period']);
            $this->assertSame($service['unit'], $s['items'][0]['unit']);
            $this->assertSame($amount, $s['items'][0]['unit_price_cents']);
            $this->assertArrayNotHasKey('exchange_rate', $s);
        }
    }

    public function test_multiple_units_locales_snapshot_pdf_and_admin_use_native_rsd_without_conversion(): void
    {
        foreach (['sr','en','de'] as $locale) {
            $response = $this->postJson('/api/invoice-request', $this->payload(locale: $locale))->assertCreated();
            $invoice = InvoiceRequest::findOrFail($response->json('invoice.id'));
            $this->assertSame(717000, $invoice->total_cents);
            $this->assertSame(299000, $invoice->items[0]['unit_price_cents']);
            $this->assertSame(598000, $invoice->items[0]['line_total_minor']);
            $this->assertSame(2, $invoice->items[0]['qty']);
            $this->assertSame(119000, $invoice->items[1]['line_total_minor']);
            $html = view('pdf.service-invoice', compact('invoice'))->render();
            $this->assertStringNotContainsString('EUR', $html);
            $this->assertStringContainsString('7.170,00 RSD', $html);
            $this->assertStringContainsString('lang="'.$locale.'"', $html);
            $pdf = $this->get('/api/invoice-request/'.$invoice->id.'/pdf')->assertOk()->getContent();
            $this->assertPdfContains($pdf, '7.170,00 RSD');
            $this->assertPdfContains($pdf, '2.990,00 RSD');
            $this->assertStringContainsString($invoice->items[0]['name'], $html);
            foreach (preg_split('/[^\p{L}\p{N}]+/u', $invoice->items[0]['name'], -1, PREG_SPLIT_NO_EMPTY) as $word) $this->assertPdfContains($pdf, $word);
            $this->assertPdfContains($pdf, $invoice->items[0]['unit_label']);
            $this->assertFalse($invoice->software_snapshot['auto_renew']);
        }
        $admin = (new User)->forceFill(['id'=>44,'name'=>'Synthetic admin','email'=>'services@example.test','role'=>'admin']);
        $this->actingAs($admin,'sanctum');
        $this->getJson('/api/admin/invoices')->assertOk()->assertJsonPath('0.total_cents',717000)->assertJsonPath('0.pricing_version','services-rsd-v2');
        $this->getJson('/api/my-invoices')->assertOk()->assertJsonPath('0.currency','rsd');
    }

    public function test_blog_is_one_annual_unit_not_twelve_monthly_units(): void
    {
        $response = $this->postJson('/api/invoice-request', $this->payload([['service_code'=>'svc-8','qty'=>1,'period'=>'month','period_count'=>1,'unit_price_cents'=>39000]]))->assertCreated();
        $response->assertJsonPath('invoice.total_cents',4590000)->assertJsonPath('invoice.items.0.period','year')
            ->assertJsonPath('invoice.items.0.period_count',12)->assertJsonPath('invoice.items.0.qty',1);
        $pdf = $this->get($response->json('pdf_url'))->assertOk()->getContent();
        $this->assertPdfContains($pdf,'45.900,00 RSD');
    }

    public function test_quantity_is_an_integer_in_snapshot_and_respects_catalog_specific_limit(): void
    {
        $this->postJson('/api/invoice-request',$this->payload([['service_code'=>'svc-19','qty'=>'1']]))->assertCreated()->assertJsonPath('invoice.items.0.qty',1);
        config(['service_catalog.services.svc-19.max_quantity'=>2]);
        $this->postJson('/api/invoice-request',$this->payload([['service_code'=>'svc-19','qty'=>3]]))->assertUnprocessable()->assertJsonValidationErrors('items.0.qty');
    }

    public function test_stale_revision_unknown_codes_duplicates_quantity_and_total_limits_are_rejected(): void
    {
        $this->postJson('/api/invoice-request', array_replace($this->payload(),['catalog_revision'=>str_repeat('0',64)]))->assertStatus(409)->assertJsonPath('code','catalog_changed');
        foreach ([0,-1,101,1.5,'many',null] as $qty) $this->postJson('/api/invoice-request',$this->payload([['service_code'=>'svc-20','qty'=>$qty]]))->assertUnprocessable();
        foreach (['svc-999','svc-1.foo','web-pro','gbs-basic-month',''] as $code) $this->postJson('/api/invoice-request',$this->payload([['service_code'=>$code,'qty'=>1]]))->assertUnprocessable();
        $this->postJson('/api/invoice-request',$this->payload([['service_code'=>'svc-19','qty'=>1],['service_code'=>'svc-19','qty'=>1]]))->assertUnprocessable();
        config(['service_catalog.max_total_minor'=>100]);
        $this->postJson('/api/invoice-request',$this->payload())->assertUnprocessable()->assertJsonValidationErrors('items');
        $this->assertDatabaseCount('invoice_requests',0);
    }

    public function test_legacy_browser_prices_cannot_bypass_new_catalog_on_any_public_creation_path(): void
    {
        $forged = ['name'=>'Local','email'=>'local@example.test','currency'=>'rsd','items'=>[['name'=>'Project','qty'=>1,'unit_price_cents'=>1]],'amount'=>1];
        foreach (['/api/invoice-request','/api/service-invoice-request'] as $endpoint) $this->postJson($endpoint,$forged)->assertUnprocessable();
        $this->postJson('/api/web-invoice-request',$forged+['package_code'=>'svc-7','period'=>'year'])->assertUnprocessable();
        $this->postJson('/api/software-invoice-request',$forged+['package_code'=>'svc-7'])->assertUnprocessable();
        $this->assertDatabaseCount('invoice_requests',0);
    }

    public function test_issued_service_names_units_prices_and_pdf_survive_catalog_changes_and_reject_financial_mutation(): void
    {
        $invoice = InvoiceRequest::findOrFail($this->postJson('/api/invoice-request',$this->payload())->assertCreated()->json('invoice.id'));
        $snapshot = $invoice->software_snapshot;
        config(['service_catalog.services.svc-20.amount_minor'=>1,'service_catalog.services.svc-20.names.sr'=>'Changed','service_catalog.currency'=>'EUR']);
        $invoice->status='paid';$invoice->save();$invoice->generatePDF(true);
        $this->assertSame($snapshot,$invoice->fresh()->software_snapshot);
        $this->assertPdfContains(Storage::get($invoice->pdfRelativePath()),'7.170,00 RSD');
        foreach (preg_split('/[^\p{L}\p{N}]+/u', $snapshot['items'][0]['name'], -1, PREG_SPLIT_NO_EMPTY) as $word) $this->assertPdfContains(Storage::get($invoice->pdfRelativePath()),$word);
        foreach (['items','currency','total_cents','amount','software_snapshot'] as $field) {
            $copy=$invoice->fresh();$copy->$field = in_array($field,['items','software_snapshot']) ? [] : ($field==='currency'?'eur':1);
            try { $copy->save(); $this->fail('Financial mutation accepted: '.$field); } catch (\LogicException $e) { $this->assertStringContainsString('immutable',$e->getMessage()); }
        }
    }

    public function test_legacy_rsd_label_still_means_eur_cents_and_original_pdf_is_retained_even_when_forced(): void
    {
        foreach (['rsd','eur'] as $currency) {
            $invoice=InvoiceRequest::create(['name'=>'Historical','email'=>'legacy@example.test','currency'=>$currency,'items'=>[['name'=>'Historical service','qty'=>1,'unit_price_cents'=>1000]],'amount'=>1000,'status'=>'pending']);
            $invoice->generatePDF();$original=Storage::get($invoice->pdfRelativePath());$html=view('pdf.invoice',compact('invoice'))->render();
            $this->assertSame('legacy-eur-v1',$invoice->pricing_version);
            $this->assertStringContainsString($currency==='rsd'?'1.175,00':'10,00',$html);
            $this->travel(4)->days();$invoice->generatePDF(true);$this->assertSame($original,Storage::get($invoice->pdfRelativePath()));
            $invoice->deletePDF();$invoice->generatePDF(true);
            $this->assertSame($html,view('pdf.invoice',compact('invoice'))->render());
            $this->assertPdfContains(Storage::get($invoice->pdfRelativePath()),$currency==='rsd'?'1.175,00':'10,00');
            $this->travelBack();
        }
    }

    public function test_coded_inquiry_is_saved_with_canonical_code_and_does_not_create_an_invoice(): void
    {
        Schema::create('messages',function(Blueprint $t){$t->id();$t->string('name');$t->string('email');$t->text('message');$t->boolean('newsletter')->default(false);$t->timestamps();});
        $this->postJson('/api/contact',['name'=>'Local quote','email'=>'quote@example.test','message'=>'Synthetic project scope','service_code'=>'svc-7'])->assertCreated();
        $this->assertDatabaseHas('messages',['message'=>"[Usluga: Unikatna poslovna prezentacija (svc-7)]\n\nSynthetic project scope"]);
        $this->postJson('/api/contact',['name'=>'Local','email'=>'quote@example.test','message'=>'Synthetic','service_code'=>'unknown'])->assertUnprocessable();
        $this->assertDatabaseCount('invoice_requests',0);
    }
}
