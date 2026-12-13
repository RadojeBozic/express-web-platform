<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\InvoiceRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WebPackageController extends Controller
{
    public function index()
    {
        $catalog = config('web_packages');
        $plans = [];
        foreach ($catalog['plans'] as $code => $plan) {
            $plans[] = array_merge(['code' => $code], $plan);
        }
        return response()->json([
            'currency' => $catalog['currency'],
            'exchange_rate' => $catalog['legacy_eur_rsd_rate'],
            'plans' => $plans,
        ]);
    }

    public function store(Request $request)
    {
        $locale = in_array($request->input('locale'), ['sr', 'en', 'de'], true) ? $request->input('locale') : 'sr';
        $tr = fn ($key) => __('web_packages.'.$key, [], $locale);
        $data = $request->validate([
            'package_code' => 'required|string|max:100',
            'period' => 'required|in:month,year',
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'description' => 'nullable|string|max:1000',
            'locale' => 'sometimes|in:sr,en,de',
        ], [
            'required' => $tr('validation.required'), 'string' => $tr('validation.string'),
            'email' => $tr('validation.email'), 'max.string' => $tr('validation.max'),
            'in' => $tr('validation.choice'),
        ], [
            'package_code' => $tr('package'), 'period' => $tr('period'), 'name' => $tr('buyer'),
            'email' => $tr('email'), 'description' => $tr('note'), 'locale' => $tr('language'),
        ]);
        $plan = config('web_packages.plans')[$data['package_code']] ?? null;
        if (!$plan) {
            throw ValidationException::withMessages(['package_code' => $tr('validation.package')]);
        }
        $tariff = $plan['tariffs'][$data['period']];
        $rate = config('web_packages.legacy_eur_rsd_rate');
        // No browser-provided price, currency, quantity, discount or exchange rate is read.
        $snapshot = [
            'document_type' => 'web_package', 'product' => 'web',
            'package_code' => $data['package_code'], 'code' => $data['package_code'].'-'.$data['period'],
            'plan_key' => $plan['key'], 'name' => __('web_packages.packageName', ['plan' => $tr('names.'.$plan['key'])], $locale),
            'period' => $data['period'], 'period_count' => $tariff['months'], 'months' => $tariff['months'],
            'quantity' => $tariff['months'], 'unit' => 'month',
            'unit_price_cents' => $tariff['unit_price_cents'], 'amount_minor' => $tariff['total_cents'],
            'savings_cents' => $tariff['savings_cents'], 'currency' => config('web_packages.currency'),
            'exchange_rate' => $rate, 'payment_currency' => 'RSD',
            'payment_amount_minor' => (int) round($tariff['total_cents'] * $rate),
            'tax_treatment' => 'not_vat_registered', 'payment_method' => 'bank_transfer',
            'auto_renew' => false, 'locale' => $locale,
        ];
        $invoice = DB::transaction(function () use ($data, $snapshot) {
            $invoice = InvoiceRequest::create([
                'name' => $data['name'], 'email' => $data['email'], 'description' => $data['description'] ?? null,
                'currency' => strtolower($snapshot['currency']), 'amount' => $snapshot['amount_minor'],
                'total_cents' => $snapshot['amount_minor'], 'status' => 'pending',
                'software_snapshot' => $snapshot,
                'items' => [[
                    'name' => $snapshot['name'], 'package_code' => $snapshot['package_code'],
                    'qty' => $snapshot['months'], 'unit_price_cents' => $snapshot['unit_price_cents'],
                    'currency' => $snapshot['currency'], 'period' => $snapshot['period'],
                ]],
            ]);
            $invoice->generatePDF();
            return $invoice;
        });
        return response()->json([
            'message' => $tr('created'), 'request_status' => 'received',
            'document_status' => 'proforma_created', 'final_invoice_status' => 'not_issued',
            'invoice' => $invoice, 'pdf_url' => url('/api/invoice-request/'.$invoice->id.'/pdf'),
        ], 201);
    }
}
