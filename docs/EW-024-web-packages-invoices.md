# EW-024 — Web paketi, detaljni opisi i predračuni

Status: lokalno spremno za pregled, 13.12.2026. Bez commita, pusha, mergea ili produkcijskog deploya.

## Git i projektne instrukcije

Projekat: `C:\projects\express-web-platform`.
Grana: `codex/EW-024-web-packages-invoices`.
Osnova: osveženi `origin/main`, `a7460ecd9db41ead7eb5f50fb490872a3931c826` (`chore(deploy): publish redesigned pricing frontend build`).

Početno radno stablo na main-u bilo je čisto, pa nije bilo korisničkih izmena za stash ili prenos. Proverene su i skrivene putanje; AGENTS.md nije pronađen u projektu niti u nadređenim direktorijumima. Pregledani su traženi Vue/PHP/PDF fajlovi, katalog softvera, arhitektura postojećeg predračuna, README, CONTRIBUTING, prethodni pricing izveštaj i deploy dokumentacija/historija.

## Implementirano rešenje

Sekcija Web paketi ima tri kartice, sa Plus, Pro i Napredni ponudom. Pro je i dalje vizuelno istaknut ljubičastom ivicom i pozadinom. Podrazumevani prikaz je godišnji.

Prikaz sada koristi ceo godišnji iznos kao glavni broj. Ispod su mesečna jedinična cena pri godišnjem plaćanju, tačna ušteda i jasna napomena da se svih 12 meseci plaća odjednom. Oznaka „-20%“ je uklonjena; nema novog procentualnog obračuna.

Uvod je zamenjen potvrđenim tekstom: „Izaberite web paket koji odgovara vašem poslovanju. Plaćajte mesečno ili ostvarite uštedu godišnjim plaćanjem.“ Postoje SR/EN/DE varijante.

Svaka kartica ima dve akcije: Opis paketa i Zatraži predračun. Nema više navigacije iz kartica na `/services/saas` ili `/services/onlineshop`.

Opis se otvara u jednom pristupačnom modalu. Sadrži kratak opis, ciljnu grupu, uključene funkcionalnosti i doplate, period, obračun i akciju za predračun. Sadržaj je usklađen sa ranijom tabelom: Plus do pet HTML stranica i osnovna/ograničena Bootstrap stilizacija; Pro dodaje naprednu stilizaciju, podržane frontend tehnologije prema potrebama projekta, efekte i logo; Napredni dodaje napredni JavaScript, obradu fotografija, hosting, domen i održavanje. Nisu dodati rokovi, broj proizvoda, platne integracije, SLA ili druge nove obaveze.

Tabela poređenja ima svih 11 postojećih funkcionalnosti. Na telefonu se prikazuje u četiri fiksne kolone sa prelamanjem teksta, bez horizontalnog skrolovanja cele stranice. Oba prikaza i detaljni opis koriste istu matricu funkcionalnosti iz kataloga.

## Jedan autoritativni katalog cena

`config/web_packages.php` je jedini poslovni izvor svih šest cena, broja meseci, ušteda i matrice funkcionalnosti. Cene su celobrojni EUR centi, prema izričitoj potvrdi vlasnika u EW-024 zahtevu. Frontend nema svoj duplirani cenovnik.

| Šifra | Period | Jedinična cena EUR/mesec | Meseci | Ukupno EUR | Godišnja ušteda EUR |
|---|---|---:|---:|---:|---:|
| web-plus | month | 41,00 | 1 | 41,00 | — |
| web-plus | year | 34,00 | 12 | 408,00 | 84,00 |
| web-pro | month | 59,00 | 1 | 59,00 | — |
| web-pro | year | 49,00 | 12 | 588,00 | 120,00 |
| web-napredni | month | 95,00 | 1 | 95,00 | — |
| web-napredni | year | 79,00 | 12 | 948,00 | 192,00 |

Godišnje tarife su fiksne vrednosti; nije primenjen dodatni popust. Svaka godišnja stavka ima 12 mesečnih jedinica po odgovarajućoj godišnjoj jediničnoj ceni. Mesečna stavka ima jednu jedinicu.

## Tok zahteva

Sa kartice se otvara forma direktno. Iz Opisa paketa ista forma se otvara u istom modalnom okviru. Obe akcije pozivaju isti endpoint i isti obračun.

Forma automatski prikazuje odabrani paket, period, broj meseci, mesečnu jediničnu cenu, godišnju uštedu kada važi, ukupan EUR iznos i RSD protivvrednost. Period može da se promeni bez gubitka firme/naručioca, email-a i napomene. Izbor perioda ostaje usklađen sa karticama.

Duplo slanje tokom obrade sprečeno je sinhronom sending proverom i onemogućenim dugmetom. Period i zatvaranje modala su tokom slanja onemogućeni. Posle uspeha prikazuje se stvarni sačuvani obračun sa PDF vezom; fokus prelazi na PDF akciju. Nema automatske naplate, obnove pretplate ili kartične naplate u novom toku.

Modal podržava Escape, povratak fokusa na pokretačko dugme, kruženje Tab/Shift+Tab, unutrašnji skrol i vraćanje prethodnog body overflow stanja. Podaci ostaju u formi posle greške. Nova validacija i poruke postoje u SR/EN/DE.

## API

- `GET /api/web-packages`: javni katalog sa `currency`, postojećim `exchange_rate` i tri plana. Svaki plan ima stabilnu šifru, ključ prevoda, dve tarife i funkcionalnosti.
- `POST /api/web-invoice-request`: javni zahtev sa postojećim API limiterom i dodatnim `throttle:10,1`.

Primer ulaza:

```json
{
  "package_code": "web-pro",
  "period": "year",
  "name": "Primer firme",
  "email": "primer@example.test",
  "description": "Napomena",
  "locale": "sr"
}
```

`package_code` i `period` su obavezni, dozvoljeni periodi su `month` i `year`. Ime je do 255 znakova, email validan i do 255 znakova, napomena opciona i do 1000 znakova. Locale je opciono sr/en/de, sa podrazumevanim SR. Neispravan unos vraća 422 sa lokalizovanim porukama. Šifra se traži doslovno u katalogu; tačke u nepostojećoj šifri ne otvaraju proizvoljnu config putanju.

Cena, valuta, kurs, količina, popust i broj meseci iz browsera se ignorišu. Backend koristi samo svoju tarifu. HTTP 201 vraća sačuvani `invoice`, PDF URL i tri odvojena statusa:

```json
{
  "request_status": "received",
  "document_status": "proforma_created",
  "final_invoice_status": "not_issued"
}
```

## Zapis i kompatibilnost

Koristi se postojeći `InvoiceRequest`, tabela `invoice_requests`, PDF skladište, ruta za preuzimanje i admin obrada. Nije potrebna nova migracija.

Postojeći nullable `software_snapshot` sada za ove dokumente sadrži marker `document_type=web_package`. To omogućava ponovnu upotrebu već nepromenljivog obračuna bez nove tabele ili promene starih zapisa. Snapshot čuva šifru, lokalizovani naziv iz trenutka izrade, ključ plana, period, broj meseci, količinu, mesečnu jediničnu cenu, ukupan EUR iznos, uštedu, valutu, postojeći kurs, RSD protivvrednost, poreski tretman, jezik i bankovni način uplate bez obnove. `items` sadrži jednu stavku sa količinom 1 ili 12 i mesečnom jediničnom cenom.

`amount` i `total_cents` za nove web pakete ostaju EUR centi; katalogom vođeni snapshot označava stvarnu valutu dokumenta. Postojeći softver i dalje koristi svoje izvorne RSD iznose, a stare web usluge svoj postojeći EUR-cent/RSD-display format.

Model blokira kasniju promenu sačuvanih obračunskih podataka. Promena admin statusa je dozvoljena. Promena kataloga ili kursa ne menja raniji zapis ni regenerisan PDF.

## EUR/RSD pravilo

Zatečeni stari web tok koristi fiksni kurs 117,5 u korpi, modalu, admin prikazu i PDF-u. Ne preuzima aktuelni NBS kurs. Ovo pravilo nije promenjeno.

Novi katalog vraća istih 117,5 za pregled. Backend sačuva taj kurs i zaokruženu RSD protivvrednost u trenutku izrade. Na novom predračunu glavni obračun je u EUR, a protivvrednost za poslovni RSD račun prikazana je odvojeno. Primer: Pro godišnje 588,00 EUR → 69.090,00 RSD. Nova PDF napomena taj broj tačno opisuje kao postojeći fiksni kurs obračuna; ne tvrdi da je preuzet trenutni NBS kurs.

Stari obračuni i konverzije nisu prepisivani. Na serveru se ne prihvata kurs koji pošalje klijent.

## PDF i administracija

`InvoiceRequest::generatePDF` bira `pdf.web-package` samo za novi marker. Ostali softverski dokumenti zadržavaju `pdf.software-invoice`, a stari web dokumenti `pdf.invoice`.

Novi PDF prikazuje paket, period, broj meseci, jediničnu cenu, ukupan EUR iznos, godišnju uštedu, RSD protivvrednost i sačuvani kurs. Sadrži iste podatke izdavaoca, račun `105000000331557669`, poziv na broj, postojeći rok za uplatu +3 dana i napomenu da konačna faktura nije izdata. Datum izrade je sačuvani created_at; regeneracija ne pomera datum. Blade oznake i poruke imaju Laravel SR/EN/DE prevode.

Admin i korisnički pregled ostaju na postojećim rutama. Dodati su broj meseci i mesečna jedinična cena za nove dokumente. Finansijski iznos je prikazan u odgovarajućoj EUR valuti bez dodatne konverzije. Admin odobrenje ili evidencija plaćanja ne izdaju konačnu fakturu.

## Laravel testovi

Završni `php artisan test`: **38 testova / 630 provera, sve prolazi**. Novi `WebPackagesTest` ima 12 test slučajeva / 222 provere.

Pokriveno je:

- Svih šest potvrđenih kombinacija i tačni iznosi 4100, 40800, 5900, 58800, 9500, 94800 centi.
- Cena, valuta, kurs, meseci i popust podmetnuti iz browsera.
- Nepostojeća šifra, config-putanja sa tačkama, šifra drugog proizvoda i neispravan period.
- Neispravni/izostavljeni podaci naručioca, email, predugačka napomena i jezik; lokalizacija poruka.
- Stvarno generisanje i HTTP preuzimanje PDF-a. Iznosi se proveravaju i u samim dekompresovanim PDF tekstualnim tokovima, ne samo u Blade HTML-u.
- Admin prikaz, odobrenje bez izdavanja konačne fakture, nepromenljivost ranijeg obračuna i RSD iznosa posle promene kataloga/kursa.
- SR/EN/DE PDF prikaz.

Postojeći testovi za Agro BiM, E-KOMPLET, GBS, web usluge, kontakt i newsletter takođe prolaze. Svi novi testovi koriste in-memory SQLite i fake storage; aplikaciona baza nije dirana.

## Stvarna browser provera

Testiran je pripremljeni **public build**, ne samo Vite source ili dist koji nije prenet u public. Lokalni test server na 127.0.0.1:8014 koristi poseban SQLite, array mail i sintetičkog administratora iz harness-a izvan repozitorijuma.

SR/EN/DE prikaz testiran je na 390, 768, 1280 i 1440 px. Nema horizontalnog preliva kartica, poređenja ili cele pricing stranice. Godišnji i mesečni prikaz daju potvrđene iznose. Podrazumevani godišnji prikaz potvrđen je ponovnim otvaranjem stranice.

Obe akcije su kliknute. Pro godišnji zahtev je napravljen iz Opisa paketa, a ostali preko direktne akcije sa kartice. Testirani su svi detaljni opisi, zatvaranje klikom i Escape-om, Tab/Shift+Tab zamka fokusa, povrat fokusa, unutrašnji skrol i body scroll vraćanje. Promena perioda u formi zadržava firmu, email i napomenu. Tokom stvarnog slanja provereno je da su dugme i izbor perioda disabled.

Lokalno su browserom napravljeni:

| ID | Paket / period | Meseci × jedinična cena | Ukupno | Jezik |
|---:|---|---|---:|---|
| 1 | Pro godišnje | 12 × 49 EUR | 588 EUR | SR |
| 2 | Napredni godišnje | 12 × 79 EUR | 948 EUR | DE |
| 3 | Napredni mesečno | 1 × 95 EUR | 95 EUR | DE |
| 4 | Plus mesečno | 1 × 41 EUR | 41 EUR | EN |
| 5 | Plus godišnje | 12 × 34 EUR | 408 EUR | EN |
| 6 | Pro mesečno | 1 × 59 EUR | 59 EUR | EN |

Svi zapisi i iznosi provereni su u bazi, a svih šest stavki i u stvarnoj admin tabeli. Sve PDF veze su preuzete. SR godišnji Pro, DE godišnji Napredni i EN mesečni Plus renderovani su Poppler-om i vizuelno pregledani: ispravna slova i brojevi, tabela i instrukcije staju na stranicu, bez odsečenih iznosa.

Regresiona browser provera stare web usluge: Starter → korpa → checkout → stari modal → PDF #7. Zapis ostaje 1000 EUR centi sa RSD prikazom, a prikaz 1.175 RSD po starom kursu. Prethodni softverski proizvodi, svih pet pricing sidara i godišnji podrazumevani izbor ostaju prisutni. Nisu slati mailovi niti vršene stvarne uplate.

Lokalna evidencija: `C:\Users\Dell\OneDrive\Documents\Express-web-platform - codex project\ew024-evidence` (sedam zapisa, PDF-ovi i renderovane stranice). Harness i sintetička autentikacija nisu u projektnoj grani i ne objavljuju se.

## Produkcijski build i problem starog prikaza

Pregledan je prethodni commit `a7460ec`: nakon source merge-a redizajna odvojeno je objavljen `public/index.html` i novi `public/assets/*`. Razlog ranijeg starog prikaza je jasan: `frontend/dist` je ignorisan i source promene same po sebi ne osvežavaju build koji Laravel/public server isporučuje.

Za EW-024 izvršeno je:

```powershell
npm --prefix frontend run build
Copy-Item -LiteralPath frontend/dist/assets -Destination public -Recurse -Force
Copy-Item -LiteralPath frontend/dist/index.html -Destination public/index.html -Force
```

Asseti su kopirani pre novog index-a. Nije bilo brisanja starih asseta, korisničkih fajlova ili backend resursa. Provereni su SHA-256 hash-evi svih dist asseta prema public kopijama i identičnost index.html. Hash-evi `public/index.php` i `public/.htaccess` ostali su isti; Git ih ne prikazuje kao promenjene.

Završni produkcijski build prolazi. Ostaju postojeća Vite upozorenja o velikom glavnom chunk-u i statičkom/dinamičkom importu PricingDetailed. Nema novih npm/Composer zavisnosti niti izmene lock fajlova. `git diff --check` prolazi.

## Koraci posle odobrenja za objavljivanje

1. Pregledati i zajedno uključiti backend, konfiguraciju, lang/Blade fajlove, Vue source, testove i pripremljene `public/index.html` / hashed assete u odobrenu Git izmenu. Sada ništa nije commitovano ni poslato.
2. Pratiti postojeći Git-only/Cloudways postupak; pripremiti postojeće rezervne kopije. Ne raditi ručne source izmene na produkciji i ne objavljivati samo Vue source.
3. Ako se build ponavlja, iz lock-a izvršiti `npm ci --prefix frontend`, zatim build i isti bezbedni prenos asseta pre index-a. Sačuvati stare assete za rollback. Ne koristiti brisanje celog public direktorijuma.
4. Objaviti PHP kontroler, katalog, prevode i PDF zajedno sa novim frontend-om. Po postojećoj proceduri obnoviti Composer autoload i očistiti/zagrejati korišćene config/route/view cache-e (`php artisan optimize:clear`, zatim postojeće cache komande). To je bitno da novi endpoint i katalog ne ostanu skriveni starim cache-om.
5. **Nema nove migracije u EW-024.** Nova izmena koristi ranije uvedenu software_snapshot kolonu. Ako prethodna migracija još nije primenjena na nekom okruženju, proveriti je odvojeno; ne izvršavati naslepo sve pending migracije.
6. Posle odobrenog deploya proveriti da public index učitava aktuelne hash-eve, GET `/api/web-packages` vraća šest potvrđenih tarifa i /pricing prikazuje Opis paketa + Zatraži predračun. Proveriti kontrolisani predračun i PDF na produkciji prema dogovoru. Browser/CDN cache osvežiti samo ako je potrebno po postojećoj proceduri.

Ovi koraci su dokumentacija za kasnije odobrenje; produkcija nije kontaktirana za deploy.

## Promenjeni fajlovi

- Katalog/API: `config/web_packages.php`, `app/Http/Controllers/Api/WebPackageController.php`, `routes/api.php`.
- Zapis/PDF: `app/Models/InvoiceRequest.php`, `resources/views/pdf/web-package.blade.php`, `lang/sr/web_packages.php`, `lang/en/web_packages.php`, `lang/de/web_packages.php`.
- UI: `frontend/src/partials/PricingTable.vue`, novi `WebPackageDialog.vue`, postojeći `AdminInvoices.vue`, `frontend/src/pages/Dashboard.vue` i tri postojeća frontend locale JSON-a.
- Provere: `tests/Feature/WebPackagesTest.php`.
- Release priprema: `public/index.html` i novi hashed `public/assets/*`; stari objavljeni asseti su zadržani.
- Dokumentacija: ovaj fajl.

## Otvorene odluke i ograničenja

Nema otvorenih komercijalnih odluka koje blokiraju traženi tok: sve tarife su izričito potvrđene u zahtevu. Obim ostaje predračun i uplata na račun, bez automatske naplate/obnove ili konačne fakture.

Zatečeni fiksni kurs 117,5 ostaje poslovno pravilo; prelazak na drugi ili tekući kurs zahteva poseban zadatak. Postojeća javna PDF ruta po numeričkom ID-u zadržana je radi kompatibilnosti; politika pristupa dokumentima nije menjana ovim zadatkom.

Završni Git status: radna grana iznad, lokalne unstaged izmene i novi fajlovi, bez commita, pusha, mergea ili produkcijskog deploya.
