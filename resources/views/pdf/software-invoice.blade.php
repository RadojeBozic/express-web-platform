<!DOCTYPE html>
<html lang="sr"><head><meta charset="UTF-8"><style>
body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #172033; line-height: 1.5; }
h1 { font-size: 23px; } section { margin: 22px 0; } table { width: 100%; border-collapse: collapse; table-layout: fixed; }
td, th { padding: 12px; border: 1px solid #ccd2dc; text-align: left; word-wrap: break-word; } th:first-child { width: 44%; } th:nth-child(2) { width: 32%; } th:last-child { width: 24%; } .total { text-align: right; font-size: 17px; font-weight: bold; }
</style></head><body>
@php
 $s = $invoice->software_snapshot;
 $amount = number_format($s['amount_minor'] / 100, 2, ',', '.').' '.$s['currency'];
 $period = match ($s['period']) { 'year' => '12 meseci / godišnje', 'days15' => '15 dana / jednokratno', default => '1 mesec / mesečno' };
 $unit = match ($s['unit']) { 'business' => 'po poslovnom subjektu', 'package' => 'po izabranom paketu', 'listing' => 'po oglasu', default => 'po kompaniji' };
@endphp
<h1>Predračun #{{ $invoice->id }}</h1>
<p>Zahtev je primljen. Predračun je izrađen. Konačna faktura nije izdata.</p>
<p>Datum: {{ $invoice->created_at->format('d.m.Y.') }}<br>Rok za uplatu: {{ $invoice->created_at->copy()->addDays(3)->format('d.m.Y.') }}</p>
<section><strong>Izdavalac</strong><br>Radoje Božić pr Računarsko programiranje EXPRESS WEB Beograd-Palilula<br>
VITEZOVA KARAĐORĐEVE ZVEZDE 50, 11050 Beograd<br>MB: 68170168 | PIB: 115191597</section>
<section><strong>Kupac:</strong> {{ $invoice->name }}<br>{{ $invoice->email }}</section>
<table><tr><th>Paket / šifra</th><th>Period i jedinica</th><th>Iznos</th></tr>
<tr><td>{{ $s['name'] }}<br>{{ $s['code'] }}</td><td>{{ $period }}<br>{{ $unit }}<br>Količina: 1</td><td>{{ $amount }}</td></tr></table>
<p class="total">Za uplatu: {{ $amount }}</p>
<p>{{ $s['tax_note'] }}</p>
@if ($s['offer'] === 'beta')<p>Beta ponuda odobrena za jedan izabrani mesečni period. Ne podrazumeva automatsko produženje niti aktivaciju javnog Beta programa.</p>@endif
@if (!empty($s['conditions']))<p>{{ $s['conditions'] }}</p>@endif
@if ($s['capacity'])<p>Broj aktivnih gradilišta: {{ $s['capacity'] }}.</p>@endif
@if ($invoice->description)<section>{{ $invoice->description }}</section>@endif
<section>Uplata na poslovni račun: <strong>105000000331557669</strong><br>Poziv na broj: {{ $invoice->id }}<br>
Predračun obuhvata jedan izabrani obračunski period. Datum početka korišćenja dogovara se pri aktivaciji. Nema automatske naplate ni automatskog izdavanja konačne fakture.</section>
<p>Izvor cene: {{ $s['source'] }}<br>Provera / poslovna potvrda: {{ $s['verified_at'] }}</p>
</body></html>
