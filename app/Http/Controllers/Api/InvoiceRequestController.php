<?php


namespace App\Http\Controllers\Api;


use App\Http\Controllers\Controller;

use Illuminate\Http\Request;

use Illuminate\Support\Facades\Storage;

use App\Models\InvoiceRequest;


class InvoiceRequestController extends Controller

{

    /**

     * POST /api/invoice-request

     * Javno kreiranje osnovnih usluga iz serverskog RSD kataloga.

     */

    public function store(Request $request)
    {
        $locale = in_array($request->input('locale'), ['sr', 'en', 'de'], true) ? $request->input('locale') : 'sr';
        $tr = fn ($key) => __('service_orders.'.$key, [], $locale);
        $data = $request->validate([
            'name' => 'required|string|max:255', 'email' => 'required|email|max:255',
            'description' => 'nullable|string|max:1000', 'locale' => 'sometimes|in:sr,en,de',
            'catalog_revision' => 'required|string|size:64',
            'items' => 'required|array|min:1|max:23',
            'items.*.service_code' => 'required|string|distinct|max:32',
            'items.*.qty' => 'required|integer|min:1|max:100',
        ]);
        if (!hash_equals(\App\Services\ServiceCatalog::revision(), $data['catalog_revision'])) {
            return response()->json(['message' => $tr('review'), 'code' => 'catalog_changed'], 409);
        }
        $items = []; $total = 0;
        foreach ($data['items'] as $index => $input) {
            $service = \App\Services\ServiceCatalog::get($input['service_code']);
            if (!$service || $service['mode'] !== 'base' || !$service['amount_minor']) {
                throw \Illuminate\Validation\ValidationException::withMessages(['items.'.$index.'.service_code' => $tr('quoteOnly')]);
            }
            $quantity = (int) $input['qty'];
            if ($quantity > $service['max_quantity']) {
                throw \Illuminate\Validation\ValidationException::withMessages(['items.'.$index.'.qty' => $tr('limit')]);
            }
            $line = $service['amount_minor'] * $quantity;
            $total += $line;
            if ($total > config('service_catalog.max_total_minor')) {
                throw \Illuminate\Validation\ValidationException::withMessages(['items' => $tr('limit')]);
            }
            $items[] = [
                'service_code' => $service['code'], 'name' => $service['names'][$locale],
                'unit' => $service['unit'], 'unit_label' => __('service_orders.units.'.$service['unit'], [], $locale),
                'period' => $service['period'], 'period_label' => __('service_orders.periods.'.$service['period'], [], $locale),
                'period_count' => $service['period_count'], 'qty' => $quantity,
                'unit_price_cents' => $service['amount_minor'], 'line_total_minor' => $line,
                'currency' => 'RSD', 'price_type' => 'starting',
            ];
        }
        $snapshot = [
            'document_type' => 'service_order', 'pricing_version' => 'services-rsd-v2',
            'catalog_revision' => $data['catalog_revision'], 'currency' => 'RSD',
            'amount_minor' => $total, 'items' => $items, 'locale' => $locale,
            'payment_method' => 'bank_transfer', 'auto_renew' => false,
            'tax_treatment' => 'not_vat_registered',
        ];
        $invoice = \Illuminate\Support\Facades\DB::transaction(function () use ($data, $items, $snapshot, $total) {
            $invoice = InvoiceRequest::create([
                'name' => $data['name'], 'email' => $data['email'], 'description' => $data['description'] ?? null,
                'currency' => 'rsd', 'items' => $items, 'software_snapshot' => $snapshot,
                'amount' => $total, 'total_cents' => $total, 'status' => 'pending',
            ]);
            $invoice->generatePDF();
            return $invoice;
        });
        return response()->json([
            'message' => $tr('created'), 'request_status' => 'received', 'document_status' => 'proforma_created',
            'final_invoice_status' => 'not_issued', 'invoice' => $invoice,
            'pdf_url' => url('/api/invoice-request/'.$invoice->id.'/pdf'),
        ], 201);
    }


    /**

     * GET /api/invoice-request/{id}/pdf

     * Javno — inline prikaz PDF-a u browseru (ne download).

     */

    public function download($id)

    {

        $invoice = InvoiceRequest::findOrFail($id);


        // Kreiraj PDF ako ne postoji (ili uvek svježe, po potrebi)

        $invoice->generatePDF();


        $path = "invoices/invoice-{$invoice->id}.pdf";

        if (!Storage::exists($path)) {

            return response()->json(['error' => 'PDF nije pronađen.'], 404);

        }


        $filename = "profaktura-{$invoice->id}.pdf";

        $content  = Storage::get($path);


        return response($content, 200)

            ->header('Content-Type', 'application/pdf')

            ->header('Content-Disposition', 'inline; filename="'.$filename.'"');

    }


    /**

     * GET /api/my-invoices

     * auth:sanctum — profakture prijavljenog korisnika (po email-u).

     */

    public function userInvoices(Request $request)

    {

        $user = $request->user();

        if (!$user) {

            return response()->json(['error' => 'Unauthenticated'], 401);

        }


        return InvoiceRequest::where('email', $user->email)

            ->latest()

            ->get();

    }


    /**

     * GET /api/admin/invoices

     * auth:sanctum + admin — sve profakture.

     */

    public function allInvoices(Request $request)

    {

        $user = $request->user();

        if (!$user || !in_array($user->role ?? '', ['admin', 'superadmin'], true)) {

            return response()->json(['error' => 'Unauthorized'], 403);

        }


        return InvoiceRequest::latest()->get();

        // Ili: return InvoiceRequest::latest()->paginate(25);

    }


    /**

     * PUT /api/invoice-request/{id}/status

     * auth:sanctum + admin — promena statusa i opcioni regen PDF-a.

     */

    public function updateStatus(Request $request, $id)

    {

        $request->validate([

            'status' => 'required|in:pending,approved,paid,cancelled',

        ]);


        $user = $request->user();

        if (!$user || !in_array($user->role ?? '', ['admin', 'superadmin'], true)) {

            return response()->json(['error' => 'Unauthorized'], 403);

        }


        $invoice = InvoiceRequest::findOrFail($id);

        $invoice->status = $request->status;

        $invoice->save();


        // Po želji osveži PDF sa novim statusom

        $invoice->generatePDF(true);


        return response()->json(['message' => 'Status uspešno ažuriran.']);

    }


    /**

     * DELETE /api/invoice-request/{id}

     * auth:sanctum — brisanje sopstvene profakture ili admin.

     */

    public function destroy(Request $request, $id)

    {

        $invoice = InvoiceRequest::findOrFail($id);


        $user = $request->user();

        $isOwner = $user && $user->email === $invoice->email;

        $isAdmin = $user && in_array($user->role ?? '', ['admin', 'superadmin'], true);


        if (!$isOwner && !$isAdmin) {

            return response()->json(['error' => 'Unauthorized'], 403);

        }


        // Obriši PDF ako postoji

        $file = "invoices/invoice-{$invoice->id}.pdf";

        if (Storage::exists($file)) {

            Storage::delete($file);

        }


        $invoice->delete();


        return response()->json(['message' => 'Zahtev za profakturu je uspešno obrisan.']);

    }

}
