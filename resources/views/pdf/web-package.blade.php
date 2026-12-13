@php
 $s = $invoice->software_snapshot;
 $locale = $s['locale'];
 $tr = fn ($key, $args = []) => __('web_packages.'.$key, $args, $locale);
 $money = fn ($cents, $currency = null) => number_format($cents / 100, 2, ',', '.').' '.($currency ?? $s['currency']);
@endphp
<!DOCTYPE html><html lang="{{ $locale }}"><head><meta charset="UTF-8"><style>
body { font-family: DejaVu Sans, sans-serif; font-size: 11px; line-height: 1.5; color: #172033; }
h1 { font-size: 23px; } .box { margin: 18px 0; } table { width: 100%; border-collapse: collapse; table-layout: fixed; }
td,th { border: 1px solid #cbd5e1; padding: 9px; text-align: left; word-wrap: break-word; }
th { background: #f1f5f9; } .total { font-size: 17px; font-weight: bold; text-align: right; }
</style></head><body>
<h1>{{ $tr('proforma') }} #{{ $invoice->id }}</h1>
<p>{{ $tr('created') }}</p>
<p>{{ $tr('date') }}: {{ $invoice->created_at->format('d.m.Y.') }}<br>{{ $tr('due') }}: {{ $invoice->created_at->copy()->addDays(3)->format('d.m.Y.') }}</p>
<div class="box"><strong>{{ $tr('issuer') }}</strong><br>
Radoje Božić pr Računarsko programiranje EXPRESS WEB Beograd-Palilula<br>
VITEZOVA KARAĐORĐEVE ZVEZDE 50, 11050 Beograd<br>MB: 68170168 | PIB: 115191597</div>
<div class="box"><strong>{{ $tr('buyer') }}:</strong> {{ $invoice->name }}<br>{{ $invoice->email }}</div>
<p><strong>{{ $s['name'] }}</strong> · {{ $tr('periods.'.$s['period']) }}<br>{{ $s['code'] }}</p>
<table><tr><th style="width:34%">{{ $tr('package') }}</th><th style="width:16%">{{ $tr('months') }}</th><th style="width:25%">{{ $tr('unitPrice') }}</th><th style="width:25%">{{ $tr('total') }}</th></tr>
<tr><td>{{ $s['name'] }}<br>{{ $tr('periods.'.$s['period']) }}</td><td>{{ $s['months'] }}</td><td>{{ $money($s['unit_price_cents']) }}</td><td>{{ $money($s['amount_minor']) }}</td></tr></table>
<p>{{ $s['months'] }} × {{ $money($s['unit_price_cents']) }} = {{ $money($s['amount_minor']) }}</p>
@if ($s['period'] === 'year')<p>{{ $tr('annualPayment') }}<br>{{ $tr('savings') }}: {{ $money($s['savings_cents']) }}</p>@endif
<p class="total">{{ $tr('total') }}: {{ $money($s['amount_minor']) }}</p>
@if ($s['currency'] === 'EUR')
<p>{{ $tr('rsdEquivalent') }}: <strong>{{ $money($s['payment_amount_minor'], 'RSD') }}</strong><br>
{{ $tr('rate') }}: 1 EUR = {{ number_format($s['exchange_rate'], 2, ',', '.') }} RSD</p>
@endif
<p>{{ $tr('tax') }}</p>
@if ($invoice->description)<div class="box">{{ $tr('note') }}: {{ $invoice->description }}</div>@endif
<div class="box">{{ $tr('bank') }}: <strong>105000000331557669</strong><br>{{ $tr('reference') }}: {{ $invoice->id }}<br>{{ $tr('payment') }}</div>
</body></html>
