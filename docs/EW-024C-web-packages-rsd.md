# EW-024C — Web Packages Native RSD Pricing

Datum: 13.12.2026. Grana: `codex/EW-024C-web-packages-rsd`.
Osnova: osveženi `origin/main`, `c9bcc6295740dd3fb5e981a4900b091c475d1d50` (merge EW-024/EW-024A/EW-024B). Početno stablo je bilo čisto, bez lokalnih izmena za stash/prenos. Pregledani su prethodni EW-024/A/B izveštaji i projektne instrukcije; AGENTS.md nije pronađen. Prethodni izveštaji ostaju istorijska evidencija tih zadataka, a ovaj dokument opisuje novu RSD politiku.

## Potvrđeni cenovnik

Izvor: izričita komercijalna potvrda vlasnika u zadatku EW-024C. Cene nisu preuzimane iz nacrta niti izvedene iz EUR kursa.

| Paket | Period | Količina meseci | Jedinična cena RSD | Ukupno RSD | Godišnja ušteda RSD |
| --- | --- | ---: | ---: | ---: | ---: |
| Plus | Mesečno | 1 | 4.900 | 4.900 | — |
| Plus | Godišnje | 12 | 3.990 | 47.880 | 10.920 |
| Pro | Mesečno | 1 | 6.990 | 6.990 | — |
| Pro | Godišnje | 12 | 5.790 | 69.480 | 14.400 |
| Napredni | Mesečno | 1 | 10.990 | 10.990 | — |
| Napredni | Godišnje | 12 | 9.290 | 111.480 | 20.400 |

Uštede: Plus `12 × 4.900 − 47.880 = 10.920`; Pro `12 × 6.990 − 69.480 = 14.400`; Napredni `12 × 10.990 − 111.480 = 20.400` RSD.

## Monetarne jedinice i obračun

`config/web_packages.php` je jedini autoritativni izvor novih cena. Čuva samo fiksne mesečne jedinice u **parama** i broj meseci. `1 RSD = 100 para`; postojeći nazivi `unit_price_cents`, `total_cents`, `savings_cents` ostaju radi kompatibilnosti API/JSON šeme, a kod novih RSD dokumenata označavaju pare, ne EUR cente.

Godišnji total izvodi se kao `months × unit_price_cents`, a ušteda kao `months × monthly_unit − total`. Nema duplog definisanja total-a/uštede, EUR konverzije, kursnog prilagođavanja ili procentualnog popusta.

WebPackageController vraća `currency=RSD` bez exchange_rate u katalogu. Backend čita samo identitet paketa, period i validirane podatke kupca; podmetnuti amount/currency/quantity/unit/discount/exchange_rate ne određuju obračun.

Novi snapshot čuva package_code/code/name, period, quantity/months/period_count, month jedinicu, unit_price_cents, amount_minor, savings_cents, currency=RSD, payment_currency=RSD i payment_amount_minor jednak total-u, kao i postojeći poreski tretman, bank_transfer i auto_renew=false. Nema exchange_rate u novom snapshot-u.

## UI, forma, administracija i PDF

- Sačuvani su godišnji podrazumevani izbor, tri kartice, istaknuti Pro, opisi, dugmad, poređenje i postojeći tok. Glavna cena ima prilagođenu responsivnu veličinu fonta da najduži iznos stane i u tri kolone na 768 px.
- Kartice prikazuju cele RSD bez decimala; mesečni ekvivalent i godišnja ušteda takođe su celi dinari.
- Forma, rezultat zahteva, PDF i web-package redovi administracije/dashboarda prikazuju dve decimale. Posebno je eksplicitno podešeno web-package formatiranje jer Intl za RSD inače podrazumeva nula decimala. Ostali proizvodi dobijaju isti raniji formatter bez promene ponašanja.
- Promena perioda u otvorenoj formi čuva kupca, email i napomenu. Nova forma i novi PDF nemaju EUR protivvrednost ni kurs.
- WebPackageDialog je pregledan; to je generički omotač bez monetarnog obračuna pa njegova izmena nije potrebna.
- Poreski tekst, izdavalac, adresa, PIB/MB, poslovni račun i instrukcije za uplatu nisu menjani. Zahtev/izrađeni predračun/konačna faktura i dalje su različiti statusi; konačna faktura i automatska naplata se ne uvode.

## Istorijski EUR dokumenti

InvoiceRequest već ima snapshot put koji upisuje nativnu valutu/amount_minor i izlazi pre legacy obračuna. Nije bilo potrebe menjati model. To sprečava množenje novih RSD iznosa sa 117,5, uključujući slučaj kada klijent pošalje EUR ili lažni kurs.

PDF koristi valutu iz snapshot-a, a ne iz aktuelnog kataloga. Samo istorijski EUR snapshot-i prikazuju svoju sačuvanu RSD protivvrednost i kurs. Backend `lang/*/web_packages.php` EUR/rate tekst ostaje zbog istorijskih dokumenata; uklonjen je samo nekorišćeni equivalence tekst iz frontend webPackages prevoda.

Postojeće PDF datoteke se ne regenerišu zbog promene cenovnika i preuzimaju se identične. Ako se dokument opravdano regeneriše postojećom admin/status radnjom, iznosi, valuta, ušteda i kurs ostaju iz originalnog snapshot-a. Testovi proveravaju obe situacije za svih šest starih EUR tarifa, kao i zabranu menjanja finansijskih polja starog dokumenta.

**Nema nove migracije niti konverzije istorijskih redova.** Ne pokretati SQL masovnu konverziju, promenu EUR currency polja ili batch regenerisanje starih PDF-ova.

## Obim promena

| Fajl | Promena |
| --- | --- |
| `config/web_packages.php` | RSD jedinice; izvedeni total-i/uštede bez kursa. |
| `app/Http/Controllers/Api/WebPackageController.php` | RSD katalog i snapshot/payment amount bez konverzije. |
| `frontend/src/partials/PricingTable.vue` | RSD, cele cene na karticama, dve decimale u formi, uklonjen kurs, responsivna glavna cena. |
| `frontend/src/i18n/locales/{sr,en,de}.json` | Uklonjen nekorišćeni web-package rsdEquivalent tekst. |
| `frontend/src/partials/admin/AdminInvoices.vue`, `frontend/src/pages/Dashboard.vue` | Dve decimale samo za web-package finansijske redove, uz istovremeni EUR/RSD prikaz. |
| `resources/views/pdf/web-package.blade.php` | Snapshot valuta i uslovna istorijska EUR protivvrednost. |
| `tests/Feature/WebPackagesTest.php` | RSD tarife i dodatne istorijske/mixed regresije. |
| `public/index.html`, novi hashed asseti | Poslednji uspešni produkcijski build. |
| `docs/EW-024C-web-packages-rsd.md` | Ovaj izveštaj. |

Nisu menjani softverski katalog/kontroler/PDF, Agro BiM/E-KOMPLET/GBS cene, pojedinačne web usluge, korpa/checkout, registracija, User/Gate politika EW-024B ili Stripe konfiguracija. Snapshot pregled svih početnih fajlova potvrđuje ograničen skup izmena.

## Laravel, browser i PDF provere

**`php artisan test`: 73 passed, 1.055 assertions.** Prethodna osnova 66/935 je očuvana; postojeći web testovi ažurirani su na nove potvrđene tarife, a dodato je šest istorijskih EUR slučajeva i jedan test mešovite admin/korisničke liste.

Pokriveno: svih šest RSD tarifa, tri godišnje uštede, valuta kataloga/snapshot-a/zapisa, broj meseci i jedinica, PDF tekst, nepostojanje exchange_rate/EUR u novim dokumentima, nepromenljivost izdatih cena, podmetanje browser iznosa/valute/kursa, nepostojanje duple konverzije, sva tri PDF jezika, admin statusi i istovremene stare EUR/nove RSD liste. Preostali suite nastavlja da proverava softver/legacy predračune, kontakt/newsletter i EW-024A/B zaštite.

Browser: stvarni poslednji public produkcijski build u Edge/Playwright-u, samo lokalni loopback server sa izolovanom SQLite bazom i storage-om, fake mail i zabranjenim spoljnim HTTP. Sintetička admin autentikacija postoji isključivo u harness-u van repozitorijuma; nije deo aplikacije ili builda.

**72 kompletna toka = 3 jezika × 4 širine × 6 tarifa**, za SR/EN/DE i 390/768/1280/1440 px. Svaki slučaj proverava:

- celu cenu/valutu na kartici i odsustvo horizontalnog izlaska cene/sekcije;
- očuvanje Pro isticanja i podrazumevanog godišnjeg prikaza;
- promenu perioda napred/nazad bez gubitka kupca/email-a/napomene;
- dve decimale i odgovarajući iznos/jedinicu u formi, bez EUR/kursa;
- stvarni POST, zapisani total/unit/months/quantity/saving/currency;
- backend ignoriše podmetnute amount=1, unit=1, currency=EUR, quantity=99, exchange_rate=117.5 i discount=90;
- preuzimanje stvarnog PDF-a i tekst total-a/jedinice/uštede sa dve decimale.

Završna browser provera potvrđuje istovremeni EUR i RSD prikaz u adminu i korisničkom dashboardu, kao i istorijski Pro PDF: 588,00 EUR, 69.090,00 RSD i 1 EUR = 117,50 RSD. Nema JS grešaka, nedostajućih asseta, zahteva prema lokalnim razvojnim portovima ili Stripe naplate. Najduži iznos 111.480 RSD i renderovani Napredni PDF dodatno su vizuelno pregledani.

Lokalna evidencija (van Git-a): `C:/Users/Dell/OneDrive/Documents/Express-web-platform - codex project/ew024c-evidence` sadrži browser rezultate, screenshot-e i 72 završna PDF-a. Lokalni manifesti su `ew024c-before.json`, `ew024c-final-audit.json`, `ew024c-imports.json`; backup uklonjenih međubuildova je `ew024c-obsolete-build-assets.zip`.

## Produkcijski build

`npm --prefix frontend run build`: PASS, uključujući automatski EW-024A production hygiene gate. Ostaju ranija Vite upozorenja o veličini glavnog chunk-a i statičkom/dinamičkom importu PricingDetailed; nema novih zavisnosti ili lock promena.

- Finalni entry `/assets/index-BYSAnm2D.js`, CSS `/assets/index-BQZEV0jP.css`.
- Svih **176 dist fajlova** identično je public kopijama; index.html je identičan.
- AST provera: 46 JS/CSS/HTML fajlova, 61 statički i **38 dinamičkih importa**, 118 dostupnih referenciranih fajlova; nema missing/unresolved/parse grešaka.
- Aktivni build nema lokalne aplikacione API konfiguracije, Stripe test rutu/tokene, HMR ili sourcemap fajlove. Opravdani bibliotečki fallback stringovi nisu tretirani kao aplikacioni endpointi.
- Svih **1.646 prethodno tracked asseta** i svi drugi tracked public resursi osim namerno ažuriranog index.html ostali su identični, uključujući index.php i .htaccess.
- **40 novih asseta** pripada poslednjem buildu. Između prve i završne verzije uklonjeno je **39** potvrđenih nepotrebnih untracked međubuild fajlova. Provereni su pripadnost prvom buildu, hash, Git tracked status, granica public/assets, odsustvo iz novog dist-a i reference iz aktuelnog/tracked koda. Napravljena je ZIP kopija, zatim pojedinačno native PowerShell brisanje. Tracked asseti nisu brisani.
- Nema preostalih nepotrebnih untracked asseta. Nije bilo brisanja celog public/assets direktorijuma.

`git diff --check`: PASS. Izmene ostaju lokalno, unstaged.

## Preporučena procedura deploya i odluka

**GO za kontrolisani deploy EW-024C nakon pregleda lokalnih izmena.** Nema otvorene komercijalne odluke ili nove migracije u ovom zadatku. Produkcija nije kontaktirana niti menjana.

1. U kasnijem ovlašćenom release-u obuhvatiti web katalog/kontroler, PDF, Vue/prevode, testove i pripremljeni public build zajedno. Ne objaviti samo Vue source ili samo novi index.
2. Po postojećoj Git/Cloudways proceduri pripremiti backup; posebno sačuvati bazu i postojeće PDF datoteke. Ne menjati stare EUR redove ili snapshot-e.
3. Primeniti propisani Composer/cache/OPcache postupak. Posebno očistiti/obnoviti config cache zbog novog PHP cenovnika, kao i korišćene view/route cache-e, tako da API i frontend budu usklađeni. Nema EW-024C migracije; ranije pending migracije proveriti odvojeno.
4. Po odobrenju proveriti GET web-packages: RSD, svih šest potvrđenih tarifa, bez exchange_rate. Proveriti kartice i kontrolisani novi Pro/godišnji predračun 69.480,00 RSD, kao i jedan stari EUR predračun sa originalnom protivvrednošću/kursom.
5. Potvrditi zadržavanje EW-024B autorizacije i EW-024A Stripe zabrane. Ranije preporučena ovlašćena provera postojećih privilegovanih naloga ostaje zasebna operativna obaveza; ovaj zadatak ne proverava stanje produkcijske baze niti širi opšti bezbednosni audit.
6. Pri eventualnom rollback-u vraćati usklađen source/config/build i čuvati već izdate snapshot-e/PDF-ove. Ne vraćati ranjivu auth politiku niti preračunavati dokumente prema katalogu druge verzije.

Nasleđeni javni PDF pristup po numeričkom ID-u i postojeći legacy kurs za druge web usluge ostaju van obima; nisu promenjeni ili prošireni ovim zadatkom.

## Završni Git status

```text
 M app/Http/Controllers/Api/WebPackageController.php
 M config/web_packages.php
 M frontend/src/i18n/locales/de.json
 M frontend/src/i18n/locales/en.json
 M frontend/src/i18n/locales/sr.json
 M frontend/src/pages/Dashboard.vue
 M frontend/src/partials/PricingTable.vue
 M frontend/src/partials/admin/AdminInvoices.vue
 M public/index.html
 M resources/views/pdf/web-package.blade.php
 M tests/Feature/WebPackagesTest.php
?? docs/EW-024C-web-packages-rsd.md
?? public/assets/About-CHBWlXSu.js
?? public/assets/ArticleCta-Cs7NhEkv.js
?? public/assets/ArticleImage-B8jc4S7V.js
?? public/assets/Brandkit-UJg_DRkp.js
?? public/assets/Careers-YfVx4gi-.js
?? public/assets/Changelog-WOu1YxH7.js
?? public/assets/CheckoutPage-7STOMfPB.js
?? public/assets/Community-C8ZNEqDh.js
?? public/assets/CookiePolicy-CLQLw1ov.js
?? public/assets/DemoPreviews-D3qdqZ9E.js
?? public/assets/Diversity-CwzO9V8E.js
?? public/assets/EditSite-BI5yZrTN.js
?? public/assets/Features-D7Z4cX-l.js
?? public/assets/Finance-fEk649YO.js
?? public/assets/Integrations-BkdMz_Wy.js
?? public/assets/Integrations-BweuBnnq.js
?? public/assets/IntegrationsSingle-BgFrwtNO.js
?? public/assets/KadaJePotrebnaPoslovnaAplikacija-CdjPs6r3.js
?? public/assets/KadaPokrenutiInternetProdavnicu-CYLiUxvG.js
?? public/assets/KakoAiMozePomociMalomPreduzecu-DBo14XPI.js
?? public/assets/KakoIzabratiPoslovniSajt-eoq4yMnQ.js
?? public/assets/KakoNastajeUspesanDigitalniProjekat-IGWETiNA.js
?? public/assets/KakoNastajeUspesnaWebPrezentacija-DuXngSzE.js
?? public/assets/KakoPovecatiProdajuUInternetProdavnici-DyM1Os9F.js
?? public/assets/KojePoslovneProceseDigitalizovati-BezU42Sz.js
?? public/assets/Method-B8CChvda.js
?? public/assets/NajcesceGreskePriIzradiPoslovnogSajta-CPDk9ogG.js
?? public/assets/NotFound-DtaE5tND.js
?? public/assets/Privacy-BGr5HJjv.js
?? public/assets/Products-CpPZ4psO.js
?? public/assets/Refund-B9Y4xCRH.js
?? public/assets/SedamAiAlataZaPoslovanje-iunNcSqN.js
?? public/assets/SeoIliPlacenoOglasavanje-l28SOfFi.js
?? public/assets/Terms-B6r0pflS.js
?? public/assets/Terms-BiU9wn0-.js
?? public/assets/Vulnerability-DtanmcGE.js
?? public/assets/ZastoGoogleBusinessProfilNijeDovoljan-DuQmQtbm.js
?? public/assets/index-BQZEV0jP.css
?? public/assets/index-BYSAnm2D.js
?? public/assets/index.es-z4ruzNUP.js
```
