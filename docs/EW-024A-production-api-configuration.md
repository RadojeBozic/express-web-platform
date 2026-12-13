# EW-024A — Production API Configuration and Build Hygiene

Datum: 13.12.2026. Grana: `codex/EW-024-web-packages-invoices`.
Nastavljeno je na postojećoj grani; zatečene EW-024 izmene su sačuvane. Nema commita, pusha, mergea, migracije ili produkcijskog deploya. U repozitorijumu i pregledanim nadređenim direktorijumima nije pronađen AGENTS.md.

## Rezultat i odluka

Tražene API/build korekcije su završene i proverene. Aktuelni produkcijski entry i njegove zavisnosti ne sadrže lokalne aplikacione API URL-ove niti Stripe test konfiguraciju. Predračuni, uplata na račun i postojeći snapshot/PDF tok ostaju sačuvani. Mesečni izbor ne aktivira kartice, automatsku naplatu ili konačnu fakturu.

**NO-GO za produkcijski deploy:** u odvojenoj proveri zatečenog auth koda potvrđeno je da javni `POST /api/register` prihvata `role=superadmin` i vraća korisnika sa tom ulogom. Reprodukcija je bila isključivo u SQLite `:memory:` bazi, rezultat 201/superadmin; token nije prikazan ili sačuvan u izveštaj. Izvor: `app/Http/Controllers/Api/AuthController.php`, validacija role i dodela role u register metodi. Postoji i posebna dodela superadmin uloge prema adresi email-a. To nije posledica EW-024 ili ove izmene. Potrebno je odvojeno ispraviti javnu registraciju tako da server određuje običnu ulogu, proveriti sve registracione tokove i odvojiti administrativno dodeljivanje uloga. EW-024A ne menja politiku uloga.

## Nalazi i postupanje

Svi runtime problemi ispod postojali su u HEAD-u pre EW-024; nisu uvedeni EW-024 izmenama.

| Izvor / nalaz | Namena i izvršavanje | Korekcija ili razlog zadržavanja |
| --- | --- | --- |
| `frontend/src/api/http.js`: hostname fallback na localhost:8000 | Zajednički API i WEB klijent; u javnom index-u runtime `/api` i `/` su već imali prioritet, ali lokalni fallback je bio u produkcijskom JS-u | Uklonjena hostname heuristika; default `/api` i `/`. Runtime i VITE override-i ostaju podržani. |
| `frontend/src/pages/footer/resources/Vulnerability.vue`: localhost:8080/api/report-vulnerability | Aktivna javna forma, bezuslovno pogrešan endpoint | Centralni `api.post('/report-vulnerability', payload)`, bez duplog submit-a i logovanja sadržaja greške. Required/email validacija, 422 prikaz, uspeh/reset, mrežne greške i završetak loading-a provereni. |
| `routes/api.php` + `app/Http/Controllers/VulnerabilityReportController.php` | Aktivni endpoint za prijave, upis u vulnerability_reports | Ruta i kontroler postoje i rade; nije dodat novi backend endpoint niti izmenjena validacija. Nema spoljnog slanja u tom kontroleru. |
| `app/Http/Controllers/Api/VulnerabilityReportController.php` | Zatečeni neispravan duplikat sa funkcijom izvan klase; nije registrovan u rutama | Ne izvršava se u ovom toku; nije menjan niti zamenjen za aktivni kontroler. Nasleđeni tehnički dug. |
| `frontend/src/router.js`: /stripe-test | Ranije javna lazy ruta; test kod se uključivao u produkcijski build | Ruta i njen import postoje samo pod `import.meta.env.DEV`; produkcija dobija postojeću NotFound stranicu. |
| `frontend/src/partials/StripeTestButton.vue` | Test token i test POST, ranije javno dostupan preko test rute | Ostaje lokalna infrastruktura uz DEV zaštitu; ne ulazi u dist. |
| `frontend/src/pages/CheckoutPage.vue` | Aktivno kartično dugme slalo je Stripe test token | Dugme i handler su DEV-only; test token je u novom `utils/stripeTesting.js`, dinamički importovanom samo u DEV. Produkcijski checkout zadržava predračun i uplatu na račun. |
| `frontend/src/partials/PricingDetailed.vue` | Neprikazani StripeCheckout bio je statički importovan/registrovan; nepozivani handler sadržao je test token | Uklonjeni nepozivani handler, komentarisani test prikaz i neupotrebljeni import/registracija; kupovina web usluga nije promenjena. |
| `frontend/src/partials/StripeCheckout.vue` | Javni test publishable ključ i localhost fetch u neaktivnoj komponenti koja je ipak ulazila u bundle | Sačuvana komponenta; DEV-only izvršavanje, publishable ključ iz razvojne env promenljive, centralni API klijent. Ne uvodi live ključ. |
| `app/Http/Controllers/Api/StripeController.php` | Autentifikovana ruta je ranije mogla slati charge prema konfigurisanom Stripe ključu u svim okruženjima | Van local/testing vraća 404 pre validacije/HTTP poziva; lokalno bez test secret konfiguracije ili sa live ključem vraća 503. Postojeći test transport i Payment infrastruktura ostaju. |
| `frontend/vite.config.js`, `frontend/.env.development` | Lokalni backend/proxy origin, dev port 8080, preview port 4173 | Opravdana razvojna konfiguracija, ostaje na serveru Vite; ne kompajlira se u aktivne produkcijske API pozive. |
| Laravel `.env` i config fallback-i: app/newsletter/CORS/Sanctum/cache/queue/database | Lokalni APP_URL, CORS/stateful origins, lokalne baze i servisi | Lokalni/server-side konfiguracioni podaci, nisu frontend API endpointi; nisu menjani. Produkcijske env vrednosti nisu proveravane na serveru. |
| Axios bundle: bare localhost URL origin fallback | Bibliotečki URL parser fallback | Zadržan; nije aplikacioni API endpoint niti stvarni HTTP zahtev. |
| Stari tracked `public/assets/*` | Istorijski produkcijski asseti, uključuju prethodne razvojne stringove/test publishable oznake | Svih 1.604 sačuvano po izričitom zahtevu; nisu referencirani aktuelnim buildom. Mogu ostati dostupni preko starih hash URL-ova; serverska Stripe zabrana važi i za stare klijente. |
| Build bez obavezne kontrole razvojnih stringova | Ranije nije bilo build gate-a | Novi `frontend/scripts/check-production-build.mjs` pokreće se automatski posle `vite build`; neuspeh ako pronađe lokalne API URL-ove, Stripe test rutu/tokene/privatne ključne prefikse, HMR ili sourcemap. Vrednosti ključeva se ne ispisuju. |

Pregledani su `frontend/src`, router, Vite konfiguracija, package.json, relevantne env definicije (samo nazivi/status, bez ispisa sadržaja), Laravel rute/kontroleri, dist i trenutni public import graf. Nisu pronađeni Stripe privatni/restricted ključni obrasci u trenutnim tracked fajlovima. Pretražene dostupne Git revizije za frontend/public/env putanje takođe nisu pokazale privatne Stripe ključne obrasce. Ovo je ciljana provera, ne opšti audit svih vrsta tajni. Raniji hardkodirani ključ bio je javni test publishable ključ; nema potvrđenog privatnog Stripe ključa za rotaciju. Nijedna njegova vrednost nije preneta u dokumentaciju.

## Produkcijska i razvojna konfiguracija

- Produkcija koristi postojeće runtime vrednosti u HTML-u: `window.__API_BASE_URL='/api'`, `window.__WEB_BASE_URL='/'`, kao i iste centralne klijente sa bearer/CSRF/419 mehanizmima. Produkcijski domen nije hardkodiran.
- Zadržan prioritet: runtime override, zatim odgovarajući `VITE_API_URL` / `VITE_WEB_BASE_URL`, zatim relativni default. Ne postavljati lokalne vrednosti u produkcijske VITE/runtime override-e; build gate proverava emitovane fajlove.
- Lokalni Laravel/public radi preko istog origin-a. `npm --prefix frontend run dev` koristi Vite proxy; `VITE_BACKEND_ORIGIN` određuje lokalni backend. Vite preview takođe ima postojeći proxy; to nije produkcijski server.
- Za lokalni Stripe test backend mora imati `APP_ENV=local` (ili testing) i test secret preko serverske env konfiguracije. Ne unositi secret u VITE promenljive. Sa live/missing ključem test naplata je blokirana.
- Sačuvana StripeCheckout komponenta uzima samo razvojni javni test ključ iz `VITE_STRIPE_TEST_PUBLISHABLE_KEY`, po potrebi u ignorisanom `frontend/.env.development.local`. Ne upisivati ključ u praćene fajlove. /stripe-test i test dugme ne zahtevaju live konfiguraciju. U ovim proverama svi Stripe HTTP odgovori su lažni; stvarni Stripe nije pozvan.
- Produkcijsko okruženje mora imati `APP_ENV=production`, `APP_DEBUG=false` i ispravan javni APP_URL. To se proverava u odvojenom odobrenom postupku objavljivanja; nije bilo pristupa produkciji.

## Provere

| Provera | Rezultat |
| --- | --- |
| `php artisan test` | **43 passed, 668 assertions**; prethodnih 38 testova/630 provera je sačuvano. Pet novih testova pokriva vulnerability validaciju/upis, Stripe zabrane/transport i API + WEB/session registraciju/prijavu. SQLite u memoriji, lažni mail/HTTP. |
| `npm --prefix frontend run build` | PASS; Vite 6.4.6, produkcijski build i nova automatska kontrola higijene. Ostaju postojeća upozorenja za veliki glavni chunk i statički/dinamički import PricingDetailed. |
| Produkcijski Edge/Playwright browser | PASS; stvarni public build, Laravel harness sa production env i zasebnom SQLite bazom, bez pravog maila/plaćanja. |
| Vulnerability forma | Required/email validacija bez zahteva za praznu formu; simulirani 422 i mrežna greška; stvarni lokalni 201/upis/reset preko relativne API putanje. |
| Pricing i prevodi | SR/EN/DE na 390 i 1440 px, web i softverski prikaz učitani, bez nedostajućih webPackages prevoda i JS grešaka. |
| Predračuni/PDF/admin | Stvarni novi web i E-KOMPLET predračuni iz browsera, PDF potpis `%PDF-`, pregled zapisa u adminu. Legacy korpa/checkout: promena količine, zahtev i PDF. Laravel testovi dodatno proveravaju Agro BiM/GBS/Beta/annual, iznose, periode, snapshot, manipulaciju cenom i admin statuse. |
| Kontakt i newsletter | Browser forme šalju relativne endpoint-e, sa presretnutim lažnim odgovorima; stvarna backend pravila/poruke pokrivaju postojeći Laravel testovi sa fake mail-om. |
| Registracija/prijava | Browser same-origin zahtevi uz mock odgovore; Laravel test stvarno prolazi API register/login i WEB CSRF/register/logout/login na izolovanoj bazi. |
| Produkcijska mreža | Nema zahteva prema razvojnim portovima 8000/8080/5173 niti Stripe endpointima; spoljni analytics/font/CDN zahtevi blokirani u testu. Test origin je lokalni 8015, nije produkcijska zavisnost. |
| Lokalni razvoj | Vite na 8086 sa proxy-jem na izolovani 8015: katalog 200, vulnerability POST 201; Stripe DEV ruta i mock transport prolaze. |
| Import graf posle čišćenja | 46 JS/CSS/HTML fajlova, 61 statički i 38 dinamičkih importa, 118 referenciranih fajlova; nema nedostajućih/unresolved referenci ili parse grešaka. |
| `git diff --check` | PASS. |

Browser harness, SQLite baze, screenshot-i, PDF-ovi, manifesti i backup ZIP su lokalna evidencija izvan repozitorijuma: `C:/Users/Dell/OneDrive/Documents/Express-web-platform - codex project/ew024a-evidence`, `ew024a-final-audit.json`, `ew024a-imports.json`, `ew024a-obsolete-build-assets.zip`.

## Pripremljeni public build

- `public/index.html` identičan `frontend/dist/index.html`.
- Entry: `/assets/index-CAkKRVMU.js`; stylesheet: `/assets/index-4J6sQb6Q.css`.
- Svih 176 dist fajlova ima identičnu public kopiju; svi importi su dostupni.
- Sačuvana su 42 potrebna nova untracked asseta; uklonjen je 41 prethodni EW-024 untracked artefakt, odsutan iz novog dist-a i bez referenci iz aktuelnog ili tracked build koda. Dva prethodna untracked dependency asseta koriste se i dalje i zadržana su.
- Kandidati su provereni prema početnom Git manifestu, hash-u, apsolutnoj granici public/assets i import grafu, arhivirani u ZIP pa pojedinačno uklonjeni native PowerShell komandom. Nije bilo rekurzivnog brisanja public direktorijuma.
- Svih 1.604 tracked produkcijskih asseta i ukupno 1.672 tracked javna resursa (sve osim namerno ažuriranog index.html), uključujući index.php i .htaccess, provereno je SHA-256 hash-evima i ostalo neizmenjeno. Nema preostalih zastarelih untracked public asseta.

## Preporučena procedura budućih buildova

1. Sačuvati Git status i hash manifest tracked public resursa i trenutno novih untracked asseta. Sačuvati postojeće lokalne izmene.
2. Koristiti lock-file (`npm ci --prefix frontend` kada je potrebno), zatim `npm --prefix frontend run build`. Build mora proći novu kontrolu higijene pre prenosa u public. Ne menjati ceo public direktorijum.
3. Preneti `frontend/dist/assets` u public/assets, pa tek onda dist/index.html u public/index.html. Ostale resurse prenositi samo ako su stvarno promenjeni i bez gaženja korisničkih/backend fajlova.
4. Proveriti dist/public SHA-256, stvarni statički/dinamički import graf, runtime API konfiguraciju i browser mrežu. Prethodni tracked asseti ostaju radi kompatibilnosti i rollback-a.
5. Brisati samo konkretne početno evidentirane untracked build fajlove koji nisu u novom dist-u i nisu referencirani; proveriti Git status, apsolutnu putanju i hash, napraviti backup. Ne koristiti `git clean`, glob/rekurzivno brisanje public/assets ili stare hash prefikse kao jedini kriterijum.
6. Pokrenuti Laravel testove, `git diff --check` i pregledati završni Git status. Obuhvatiti frontend source, novi build, backend i dokumentaciju zajedno u kasnijem odobrenom release-u.
7. Pre objavljivanja rešiti gore potvrđenu registracionu eskalaciju privilegija. Dodatni nasleđeni rizik je javna PDF ruta po numeričkom ID-u; politika pristupa dokumentima nije menjana u EW-024A.

## Završni Git status

Sve izmene ostaju lokalno, unstaged, za pregled; ispod je `git status --short` u trenutku završne dokumentacije.

```text
 M app/Http/Controllers/Api/StripeController.php
 M app/Models/InvoiceRequest.php
 M frontend/package.json
 M frontend/src/api/http.js
 M frontend/src/i18n/locales/de.json
 M frontend/src/i18n/locales/en.json
 M frontend/src/i18n/locales/sr.json
 M frontend/src/pages/CheckoutPage.vue
 M frontend/src/pages/Dashboard.vue
 M frontend/src/pages/footer/resources/Vulnerability.vue
 M frontend/src/partials/PricingDetailed.vue
 M frontend/src/partials/PricingTable.vue
 M frontend/src/partials/StripeCheckout.vue
 M frontend/src/partials/StripeTestButton.vue
 M frontend/src/partials/admin/AdminInvoices.vue
 M frontend/src/router.js
 M public/index.html
 M routes/api.php
?? app/Http/Controllers/Api/WebPackageController.php
?? config/web_packages.php
?? docs/EW-024-web-packages-invoices.md
?? docs/EW-024A-production-api-configuration.md
?? frontend/scripts/
?? frontend/src/partials/WebPackageDialog.vue
?? frontend/src/utils/stripeTesting.js
?? lang/de/web_packages.php
?? lang/en/web_packages.php
?? lang/sr/web_packages.php
?? public/assets/About-D2NRlPt6.js
?? public/assets/ArticleCta-CbZNlTFA.js
?? public/assets/ArticleImage-L5XLheqT.js
?? public/assets/Brandkit-CNhwqErm.js
?? public/assets/Careers-ToUFXkfq.js
?? public/assets/Changelog-CzltdSBX.js
?? public/assets/CheckoutPage-ewx6ZVoa.js
?? public/assets/Community-Bv4rGJgi.js
?? public/assets/CookiePolicy-G_x-4-oG.js
?? public/assets/DemoPreviews-CNGeDmCL.js
?? public/assets/Diversity-BDdcltqV.js
?? public/assets/EditSite-Cmu0LZvm.js
?? public/assets/Features-BQ5MjFPa.js
?? public/assets/Finance-COPlkRJz.js
?? public/assets/Integrations-BjSWvWq1.js
?? public/assets/Integrations-Cq1VnBcF.js
?? public/assets/IntegrationsSingle-jLUsJm2f.js
?? public/assets/KadaJePotrebnaPoslovnaAplikacija-DTmKbQ-Q.js
?? public/assets/KadaPokrenutiInternetProdavnicu-DUk9yZU7.js
?? public/assets/KakoAiMozePomociMalomPreduzecu-C3snHIo4.js
?? public/assets/KakoIzabratiPoslovniSajt-cl-HTSpp.js
?? public/assets/KakoNastajeUspesanDigitalniProjekat-BacVZaQg.js
?? public/assets/KakoNastajeUspesnaWebPrezentacija-CHqVZRt9.js
?? public/assets/KakoPovecatiProdajuUInternetProdavnici-C3zJC0Ex.js
?? public/assets/KojePoslovneProceseDigitalizovati-D8KF-pI0.js
?? public/assets/Method-CWJamYaj.js
?? public/assets/NajcesceGreskePriIzradiPoslovnogSajta-DO3I8PFg.js
?? public/assets/NotFound-DXAhTfJ3.js
?? public/assets/Privacy-DuJRs5mE.js
?? public/assets/Products-1Uwk_YIc.js
?? public/assets/Refund-vCr9OLjW.js
?? public/assets/SedamAiAlataZaPoslovanje-D5SivnND.js
?? public/assets/SeoIliPlacenoOglasavanje-DWX1yCwi.js
?? public/assets/Terms-C6pcuioi.js
?? public/assets/Terms-Tl5vqk0s.js
?? public/assets/Vulnerability-2WPdUirL.js
?? public/assets/ZastoGoogleBusinessProfilNijeDovoljan-96oAA6wP.js
?? public/assets/html2canvas.esm-QH1iLAAe.js
?? public/assets/index-4J6sQb6Q.css
?? public/assets/index-CAkKRVMU.js
?? public/assets/index.es-D5UiHP7Y.js
?? public/assets/purify.es-C5sFdLyp.js
?? resources/views/pdf/web-package.blade.php
?? tests/Feature/ProductionApiConfigurationTest.php
?? tests/Feature/WebPackagesTest.php
```
