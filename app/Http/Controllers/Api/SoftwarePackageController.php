<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\InvoiceRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SoftwarePackageController extends Controller
{
    public function index()
    {
        return response()->json(['packages' => config('software_packages')]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'package_code' => 'required|string|max:100',
            'description' => 'nullable|string|max:1000',
        ]);
        $plan = collect(config('software_packages'))->firstWhere('code', $data['package_code']);
        if (!$plan || !$plan['billable'] || $plan['amount_minor'] === null || $plan['amount_minor'] <= 0) {
            throw ValidationException::withMessages(['package_code' => 'Package requires an individual offer.']);
        }
        // Never accept browser prices, currency, tax, quantity or period.
        $snapshot = array_merge($plan, [
            'name' => (['agrobim' => 'Agro BiM Digital ', 'ekomplet' => 'E-KOMPLET ', 'gbs' => 'GBS Platform / GBS Construction '][$plan['product']]).$plan['name'].($plan['offer'] === 'beta' ? ' Beta' : ''),
            'quantity' => 1,
            'period_count' => $plan['period'] === 'year' ? 12 : ($plan['period'] === 'days15' ? 15 : 1),
            'payment_method' => 'bank_transfer',
            'auto_renew' => false,
            'tax_note' => 'Izdavalac nije evidentiran kao obveznik PDV-a. PDV nije obračunat.',
        ]);
        $invoice = DB::transaction(function () use ($data, $snapshot) {
            $invoice = InvoiceRequest::create([
                'name' => $data['name'], 'email' => $data['email'],
                'description' => $data['description'] ?? null,
                'currency' => strtolower($snapshot['currency']),
                'amount' => $snapshot['amount_minor'], 'total_cents' => $snapshot['amount_minor'],
                'items' => [], 'software_snapshot' => $snapshot, 'status' => 'pending',
            ]);
            $invoice->generatePDF();
            return $invoice;
        });
        return response()->json([
            'request_status' => 'received', 'document_status' => 'proforma_created',
            'final_invoice_status' => 'not_issued', 'invoice' => $invoice,
            'pdf_url' => url('/api/invoice-request/'.$invoice->id.'/pdf'),
        ], 201);
    }
}
