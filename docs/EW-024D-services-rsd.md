# EW-024D — Kompletan cenovnik usluga u dinarima

Datum: 13.12.2026. Projekat: `C:/projects/express-web-platform`.
Grana: `codex/EW-024D-services-rsd`. Osnova: osveženi `origin/main`, `3c8f40cf33a227f8587b996ed8f00fc92c273b5c`.

Početno radno stablo bilo je čisto, pa nije bilo rada za stash ili prenos. Polazna revizija komercijalnog pregleda `3c8f40c` jeste aktuelni main: **nema naknadnih razlika kataloga**. Pregledani su README i EW-024/A/B/C dokumenti, rute, svi aktivni izvori cena i ulazi u korpu; AGENTS.md nije pronađen u projektu/nadređenim direktorijumima.

Poslovni izvor je vlasnikova odobrena specifikacija `EW-024D-Codex-implementacija.md` i izričito odobrenje implementacije u razgovoru. Svih 22 iznosa, prevodi po dogovoru, godišnji Blog i jednokratna individualna izrada sa zasebnim hostingom/održavanjem smatraju se potvrđenim; nije tražena ponovna potvrda.

Nema commita, pusha, mergea, deploya, produkcijskih migracija ili upisa na produkciju. Sva finansijska/forma testiranja su lokalna i izolovana. Naknadni korisnički zahtev je posebno obuhvatio čitanje javnih softverskih cenovnika i povratnog URL-a; tim javnim stranicama nije slata forma, upit ili nalog.

## Usvojeni katalog i razlike

Sve brojčane cene imaju značenje **„od“**, ne univerzalne cene za proizvoljan obim. RSD iznosi u sledećoj tabeli su marketinški celi dinari; u kodu su cele pare (`1 RSD = 100 para`).

| Šifra | Usluga | Pre EW-024D (SR prevod) | Nova početna cena RSD | Period/jedinica | Akcija |
| --- | --- | --- | ---: | --- | --- |
| svc-1 | Poslovna prezentacija (Starter) | od 10 € godišnje | 1.190 | godišnje, 12 meseci | Korpa/predračun za osnovnu uslugu; upit za dodatni obim |
| svc-2 | Poslovna prezentacija (Basic) | od 20 € godišnje | 2.390 | godišnje, 12 meseci | Korpa/predračun za osnovnu uslugu; upit za dodatni obim |
| svc-3 | Poslovna prezentacija (Pro) | od 30 € godišnje | 3.490 | godišnje, 12 meseci | Korpa/predračun za osnovnu uslugu; upit za dodatni obim |
| svc-4 | Poslovna prezentacija (Premium) | od 40 € godišnje | 4.690 | godišnje, 12 meseci | Korpa/predračun za osnovnu uslugu; upit za dodatni obim |
| svc-5 | Poslovna prezentacija (Business) | od 50 € godišnje | 5.890 | godišnje, 12 meseci | Korpa/predračun za osnovnu uslugu; upit za dodatni obim |
| svc-6 | Poslovna prezentacija (W3C) | od 190 € godišnje | 22.500 | godišnje, 12 meseci | Korpa/predračun za osnovnu uslugu; upit za dodatni obim |
| svc-7 | Unikatna poslovna prezentacija | od 390 € godišnje | 45.900 | jednokratno | Samo ponuda |
| svc-8 | Blog | od 390 € mesečno | 45.900 | godišnje, 12 meseci | Korpa/predračun za osnovnu uslugu; upit za dodatni obim |
| svc-9 | Jednostavna prodavnica (Shop) | od 490 € godišnje | 57.900 | jednokratno | Samo ponuda |
| svc-10 | Online prodavnica (Shop) | od 590 € godišnje | 69.900 | jednokratno | Samo ponuda |
| svc-11 | Web aplikacija (App) | od 990 € godišnje | 116.900 | jednokratno | Samo ponuda |
| svc-12 | Web platforma (Platform) | od 1990 € godišnje | 234.900 | jednokratno | Samo ponuda |
| svc-13 | Web portal (Portal) | od 2990 € godišnje | 349.900 | jednokratno | Samo ponuda |
| svc-14 | Multi-vendor prodavnica (Shop) | od 890 € godišnje | 104.900 | jednokratno | Samo ponuda |
| svc-15 | Web servis - API osnovno (Service) | od 3990 € godišnje | 469.900 | jednokratno | Samo ponuda |
| svc-16 | Web sistem (System) | od 4990 € godišnje | 586.900 | jednokratno | Samo ponuda |
| svc-17 | Web rešenje (Solution) | od 5990 € godišnje | 704.900 | jednokratno | Samo ponuda |
| svc-18 | Profesionalni logo dizajn | od 10 € | 1.190 | po logotipu | Korpa/predračun za osnovnu uslugu; upit za dodatni obim |
| svc-19 | Tehnička podrška (mesečna) | od 10 € mesečno | 1.190 | mesečno | Korpa/predračun za osnovnu uslugu; upit za dodatni obim |
| svc-20 | Održavanje sajta (po intervenciji) | od 25 €/sat | 2.990 | po satu | Korpa/predračun za osnovnu uslugu; upit za dodatni obim |
| svc-21 | Online prevodi (Translations) | dogovor | po dogovoru | po dogovoru | Samo ponuda |
| svc-22 | SEO optimizacija | od 50 € mesečno | 5.890 | mesečno | Korpa/predračun za osnovnu uslugu; upit za dodatni obim |
| svc-23 | Društvene mreže (Social Media) | od 40 € mesečno | 4.690 | mesečno | Korpa/predračun za osnovnu uslugu; upit za dodatni obim |

U katalogu postoje 23 šifre: **12 osnovnih naplativih usluga**, 10 numeričkih individualnih ponuda i prevodi bez fiksnog iznosa. `svc-21.amount_minor=null`, nikad 0. Projekti `svc-7` i `svc-9`–`svc-17` imaju početni iznos za prikaz, ali server im ne dozvoljava automatski predračun.

### Finansijske posledice

- Ovo nije konverzija ili procentualno povećanje. Novi fiksni RSD iznosi uzeti su direktno iz odobrenja. Prethodni implicitni odnos 117,5 koristi se isključivo u istorijskim dokumentima, nikad za nove stavke.
- Primer prethodnog prikaza: 10 EUR × 117,5 = 1.175 RSD; novi Starter/Logo/Podrška počinju od 1.190 RSD. Stari sat održavanja 25 EUR odgovarao je 2.937,50 RSD; novi sat je 2.990 RSD.
- Blog je ranije prikazan kao 390 EUR mesečno (45.825 RSD za mesečnu jedinicu uz raniji kurs; 549.900 RSD za 12 takvih jedinica). Sada je **45.900 RSD za jednu godišnju jedinicu od 12 meseci**, bez dodatnog množenja sa 12. To je odobrena promena perioda, ne automatski popust.
- Stavke 7 i 9–17 prelaze sa ranije godišnje oznake na jednokratnu izradu. Početna projektna cena više nije automatski naplativa. Hosting/održavanje ugovaraju se zasebno; nema automatske obnove ili dodataka.
- U starom API-ju klijent je birao naziv, cenu i zbir, pa gore navedeni stari prikazi nisu dokaz stvarne cene nekog istorijskog dokumenta. Konkretni stari dokument čuva svoje originalne stavke; ne računa se iz ove poredbene tabele.

### Duplikati i komercijalne granice

- Basic/Pro/Premium (2–4) imaju isti nabrojani osnovni opis; Business (5) dodatno pominje mogućnost dodatnih funkcionalnosti. Nisu izmišljene nove funkcije ili razlike. Preporuka za kasniju komercijalnu dopunu je preciziranje obima svakog nivoa, uz zadržavanje sada odobrenih cena.
- Okvirni domen/hosting uz 2–5 prikazuje se iz istog centralnog metapodatka, oko **7.050 RSD godišnje**, bez automatskog dodavanja u korpu. To nije nova zasebna naplativa šifra.
- `svc-6` je godišnji **W3C šablon** od 22.500 RSD. `/services/w3site` i stari link sa početne odnose se na prilagođenu **W3Schools** izradu. Nisu spojeni po sličnom nazivu; prilagođena stranica vodi na ponudu bez objavljene fiksne cene.
- Predlozi za zasebne ponude W3Schools 23.500, Cruip 42.500 i Original 57.900 RSD ostaju **neodobreni predlozi samo u ovom izveštaju**. Ne nalaze se u aktivnom katalogu ili korisničkom prikazu. Posebno Original stranica nije bez dokaza izjednačena sa `svc-7` od 45.900 RSD.
- Kod `svc-7` sačuvani su izričito navedeni domen *.rs i SSL. Hosting i održavanje se ugovaraju odvojeno. Nazivi 9 i 10 su Jednostavna prodavnica i Online prodavnica; postojeći opis proizvoda/narudžbi/plaćanja nije proširivan novim funkcijama.
- Otkrivena je zasebna `/hosting` ponuda sa starim EUR iznosima 50/100/200 godišnje samo u DE prevodu i nedostajućim SR/EN ključevima. Pošto te tarife nisu deo odobrenih 23 stavke i hosting se ugovara zasebno, aktivni cenovni prikaz sada je **po dogovoru**. SR/EN imaju smislen lokalizovan quote prikaz, bez lažne nulte cene ili izmišljene nove hosting tarife. Ti odvojeni hosting nivoi nisu dodati u korpu.

## Mapa aktivnih izvora i tokova

| Izvor/prikaz | Ranije | Sada |
| --- | --- | --- |
| `pricing_global.services.1..23` | Nazivi, opis i tekst cene u tri prevoda | Stabilna veza ID↔svc šifra; opisi ostaju lokalizovani, numeričke price vrednosti uklonjene iz prevoda. |
| `config/service_catalog.php`, `App/Services/ServiceCatalog.php` | Nisu postojali | Jedini autoritet: imena SR/EN/DE, RSD pare, starting/negotiated, base/quote, jedinica, period, period_count, granice i revizija. |
| `/pricing`, `/pricing-detailed` i tri sekcije PricingDetailed | getPriceNumber parsirao prevod i slao cenu | Zajednički GET katalog, ServicePrice komponenta, quote/buy akcija po server modu; API greška bez kupovine ili lažne nule. |
| Početna Features04 | PRO od 10 EUR, W3 od 199 EUR | PRO cena iz svc-1; prilagođeni W3Schools po dogovoru. Postojeća navigacija očuvana. |
| PRO prodajna stranica i FAQ | Raspon 10–50 EUR | Raspon iz svc-1..5 i zasebno ugovaranje dodatnog obima. |
| W3Schools/Cruip/Original stranice | Neusaglašene dodatne EUR cene | Ponuda po dogovoru, bez neodobrenih zasebnih RSD tarifa. |
| `/demo`, pet PRO preview šablona | EUR reference, uključujući EN/DE logo doplatu | Starter/range/Logo parametri iz istog kataloga. |
| `/pro-site-form` | Pet EUR cena u option prevodima | Pet cena iz svc-1..5, bez promene sadržaja forme, dostupnosti funkcija ili načina podnošenja zahteva za prezentaciju. |
| Ostale servisne stranice i FAQ | Uglavnom opis i kontakt CTA, bez direktne kupovine | Pregledane i browser proverene; ne uvodi se nova zasebna cena ili invoice putanja. |
| `PricingDetailed → addToCart` | Cena iz teksta, locale variantKey | Samo poznata šifra i količina; ista šifra se ne duplira promenom jezika. |
| `Header` cart wrapper, MiniCart | Zajednički CartService; nema drugog aktivnog izvora cena | Isti store; wrapper ne može zaobići server katalog. `Copy.vue` je neaktivan legacy/commented primer. |
| Pro/Free site request API | Kreira pending prezentaciju, ne račun | Ostaje kreiranje prezentacije bez finansijskog obračuna; ne može izdati uslužni predračun. |
| Checkout/InvoiceModal | EUR centi, izbor valute i ×117,5 | Isključivo pregledani RSD iznosi iz kataloga, server payload code/qty/revision, nepromenljiv rezultat i PDF. |
| `/invoice-request` i `/service-invoice-request` | Stara putanja prihvatala browser cenu | Obe putanje imaju isti bezbedni server handler; nema javnog legacy bypass režima. |
| Web/softverski predračuni | Posebni potvrđeni katalozi | Nisu menjani; svc kodovi na tim putanjama su odbijeni. |

Karijerni iznosi i webPackages prevodni blokovi provereni su prema početnoj reviziji i ostali identični. Blog članci i nepovezani tekstovi nisu menjani.

## Serverski obračun i zaštita

`GET /api/service-catalog` vraća verziju 2, RSD, reviziju i 23 zapisa. Revizija je SHA-256 kanonske konfiguracije, uključujući cene/period/jedinicu/mode/granice, pa promena kataloga ne prolazi kao prethodno pregledana ponuda.

Klijent za novu narudžbinu šalje identitet kupca, locale, opis, `catalog_revision` i `items: [{service_code, qty}]`. Server uzima naziv, cenu, jedinicu i period iz konfiguracije. Amount/currency/unit/name/discount/snapshot iz browsera nisu merodavni.

Granice: 1–23 stavke, distinct šifre, celobrojna količina 1–100 i max_quantity iz konkretnog kataloga, zbir do 1.000.000.000 para (10.000.000 RSD). Količina se normalizuje u integer; negativne, nepoznate i neispravne vrednosti ili prekoračenja se odbijaju. Promena revizije vraća 409/catalog_changed i zahteva novi pregled.

Quote-only i nepoznate šifre vraćaju 422 na obe javne invoice putanje, čak i uz podmetnutu malu cenu ili mode=base. Web/softverski endpointi ne prihvataju svc šifre kao svoje pakete. Status endpoint menja samo dozvoljeni status i nije alternativni put za cenu.

Novi snapshot koristi postojeću `software_snapshot` JSON kolonu sa `document_type=service_order`, `pricing_version=services-rsd-v2`. Čuva kanonske stavke: kod, naziv, jedinicu i njen naziv, količinu, jediničnu cenu, linijski zbir, valutu, period, period_count i period_label, zatim ukupan RSD iznos, reviziju, locale, bank_transfer, no auto_renew i postojeći poreski tretman.

Modelova postojeća native snapshot grana izlazi pre legacy obračuna. Iznosi nikad ne prolaze kroz ×117,5. Postojeća zabrana menjanja snapshot-a/items/currency/amount/total ostaje i za uslužne dokumente. Administracija i korisnički dashboard prikazuju njihove pojedinačne stavke i dve decimale.

Upit koristi postojeći contact tok, uz validirani `service_code`. Server dodaje kanonski naziv i šifru u sačuvanu poruku, pa identitet usluge ne zavisi od teksta browsera. Upit ne kreira predračun. U testovima nije slata prava poruka klijentu.

## Stare korpe i promena cenovnika

- `express_cart` je verzije 2. Pre prvog prelaska sa v1 čuva se originalni raw sadržaj u `express_cart_v1_backup`; ne prepisuje se prethodno sačuvana kopija.
- Prepoznate v1 šifre i količine ostaju, a važeće RSD cene se učitavaju sa servera. Stari EUR centi i nazivi vidljivi su kao prethodno sačuvani podaci, bez FX preračuna u novi total. Brojčane stavke se ne parsiraju iz prevoda.
- Stare language varijante iste poznate šifre se spajaju uz čuvanje source stavki; promena jezika više ne pravi dve ponude iste usluge.
- Stavke koje sada traže ponudu ostaju vidljive sa upitom, bez uključivanja u zbir. Nepoznate/invalid stavke se ne brišu niti naplaćuju; blokiraju slanje dok ih korisnik ne reši/ukloni. Čuvaju se i dve nepoznate stavke sa istim starim ID-jem, uz pojedinačno uklanjanje.
- Pre slanja je potreban eksplicitan pregled novih RSD cena. Promenjena cena/revizija tokom čuvanja korpe ponovo traži pregled. API greška onemogućava slanje, bez zamene cene nulom.
- Checkout ponovo proverava katalog pre POST-a; server nezavisno proverava reviziju. Posle uspeha uklanjaju se samo kupljene osnovne stavke, dok sadržaj za ponudu ostaje u korpi.

## Istorijski dokumenti i migracija

**Nema migracije.** Novi JSON snapshot i verzija koriste postojeću šemu, bez SQL izmene prethodnih redova. API izlaže izvedenu `pricing_version`: novi `services-rsd-v2`, postojeći web/softverski tip ili `legacy-eur-v1` kada snapshot ne postoji.

Legacy dokument bez snapshot-a ostaje EUR-cent dokument čak i kada je njegova oznaka currency=rsd. Njegov raniji 117,5 obračun i stavke ostaju isti, a novi katalog se ne konsultuje. Postojeći legacy PDF se sada zadržava i kada administrativni status traži force regeneraciju: nema razloga prepisivati već izdati dokument. Ako PDF nedostaje, pravi se iz originalnih stavki i datuma nastanka; legacy template više ne pomera datum izdavanja na današnji dan.

Novi PDF je zaseban `pdf.service-invoice`: dve decimale, RSD bez deviznog kursa, sa količinom/jedinicom i sačuvanim periodom. Izdavalac, poreski tekst i poslovni račun preuzeti su iz postojećeg potvrđenog predračuna, bez promene poslovnih podataka.

Raniji SoftwarePackagesTest koji je javnim API-jem pravio proizvoljnu EUR-cent narudžbinu sada seje **istorijski fixture** i zadržava sve provere starog obračuna/PDF-a. Javna legacy kupovina je namerno zabranjena novim testom, ne ostavljena kao bezbednosni izuzetak radi starog testa.

## Dodatni zahtev: softverski linkovi i poređenje javnih cenovnika

Detaljan pregled je u [EW-024D-software-links-review.md](EW-024D-software-links-review.md). Softverske cene nisu menjane.

Uz E-Komplet stoji „Paketi i besplatna proba“, a uz Agro BiM i GBS „Paketi i cene“, u SR/EN/DE. Sva tri zasebna cenovnika su objavljena i otvorena u browseru, pa fallback „Otvori projekat“ nije potreban. Postojeći predračun flow sačuvan je i lokalno proveren za sva tri proizvoda.

Agro BiM ima povratni link na Express Web /pricing bez sidra; E-Komplet vodi na Express Web /services; GBS nema link nazad na Express cenovnik. Predlog za te repozitorijume je zajednički URL `https://www.express-web.express/pricing#softverski-paketi`. Sam URL i naslov sekcije potvrđeni su javnim read-only otvaranjem, a lokalna verzija je proverena kroz početnu, direktni URL i sve četiri širine. Spoljni projekti nisu menjani i ne tvrdimo da su svi njihovi povratni linkovi već popravljeni.

## Testiranje i build

- **`php artisan test`: 104 passed, 1.738 assertions.** Prethodna osnova je 73/1.055; dodato je 31 servisno test-scenario izvršavanje uz zadržanu istorijsku regresiju. Pokriveni su svi 23 koda na obe invoice putanje, nominalne cene, mode blokade, godišnji Blog, više jedinica, locale, PDF, arhiva, admin, manipulacija cenom, revizije i granice.
- **`node --test frontend/tests/cart.test.mjs`: 6 passed.** Testira stvarni CartService i ServiceCatalog kod, Vite bundlovan u memoriji sa lažnim HTTP-om; nema novih npm zavisnosti ili lock promena.
- Browser matrica SR/EN/DE × 390/768/1280/1440: **12 kompletnih scenarija** sa sva 23 prikaza/akcije, softverskim linkovima/sidrom, 2 sata održavanja + 1 mesec podrške i stvarnim PDF-om 7.170,00 RSD.
- Još **60 povezanih prikaza** na tri jezika (početna, servisne stranice, hosting, demo, proform, pricing-detailed), migrirana korpa/upit, API failure/retry i mešoviti admin/dashboard.
- **30 PRO template prikaza**: svih pet šablona na tri jezika, 390/1440, sa sintetičkim lokalnim API podacima; nema čitanja stvarnih klijentskih prezentacija.
- Finalni public smoke: klik početna→/pricing#softverski-paketi i očuvani E-Komplet 1.499 RSD, GBS Basic 3.990 RSD, Agro Paket 2 490 RSD predračuni/PDF-ovi; Web Plus godišnji ostaje 47.880 RSD.
- Renderovani servisni PDF je vizuelno pregledan; ukupno 7.170,00 RSD, jedinice i obe cene su čitljivi. Nema JS grešaka ili nedostajućih asseta u završenim browser proverama.
- Svi finansijski browser/API testovi koristili su lokalni production-build harness na loopback-u, zasebnu SQLite bazu/storage i fake mail; nema stvarne naplate, automatske obnove ili izdavanja konačne fakture.
- Postojeća PHP 8.4 vendor/Sanctum deprecation upozorenja nisu menjana. U izolovanom HTTP harness-u display_errors je isključen, uz zadržane logove, da upozorenje ne postane deo JSON tela; Laravel testovi prolaze.

`npm --prefix frontend run build` i ugrađeni `check-production-build.mjs`: PASS. Aktuelni entry je `/assets/index-fseF9gEl.js`, CSS `/assets/index-CPFd_qCD.css`. Svih **176 dist fajlova** identično je public kopijama. AST provera potvrđuje 61 statički i **38 dinamičkih importa**, bez missing/unresolved/parse grešaka. Aktivni build nema lokalni razvojni API, Stripe test rutu/tokene, HMR ili sourcemap.

Sačuvano je svih **1.686 ranije tracked asseta**, kao i ostali tracked public resursi osim namerno novog index.html, uključujući index.php i .htaccess. U public je kopiran samo poslednji build, assets pre index-a. Postoji **40 novih potrebnih asseta**, bez nepotrebnih untracked međubuildova. Nije bilo brisanja asseta ili opšteg čišćenja.

`git diff --check`: PASS. Lokalna evidencija je van repozitorijuma u `C:/Users/Dell/OneDrive/Documents/Express-web-platform - codex project/ew024d-evidence` i pratećim `ew024d-*-audit/manifest` JSON fajlovima. Harness/sintetička autentikacija nisu aplikacioni kod i ne objavljuju se.

## Preostale odluke i konkretni predlozi

1. Po potrebi potvrditi zasebnost/obim W3Schools, Cruip i Original ponuda i tek onda razmatrati predložene zasebne tarife. Sada su po dogovoru, bez novih iznosa.
2. Precizirati poslovne razlike 2–4 i dodatne funkcije nivoa 5. Odobrene početne cene nisu blokirane niti se ponovo traži njihova potvrda.
3. Ako su potrebni zasebni hosting nivoi, potvrditi njihovu jedinstvenu RSD ponudu i prevode u posebnom komercijalnom zadatku. Trenutno je izričito zasebno ugovaranje/upit.
4. U odgovarajućim projektima uskladiti povratne linkove na tačno sidro, kao i javni E-Komplet status Beta/PDV tek u skladu sa njihovom poslovnom objavom. Ovde je sačuvana ranija vlasnikova potvrda i jasno označena razlika, bez prećutne promene softverskih cena.

## Spremnost i postupak objavljivanja

**GO za zajednički tehnički/poslovni pregled**, zatim kontrolisani koordinisani release tek uz odobrenje vlasnika. Lokalna implementacija i tražene provere su završene; neodobrene dodatne tarife nisu objavljene. Nema nove migracije.

1. Pregledati i kasnije zajedno uključiti novi katalog/ServiceCatalog, kontroler i rute, model/PDF/lang, sve povezane Vue/store/prevode, testove i public build. Ne objavljivati samo frontend ili samo PHP.
2. Napraviti propisani backup baze i arhive PDF-ova. Ne konvertovati istorijske EUR-cent redove niti menjati njihove snapshot-e/valute. Ne uklanjati postojeće assete za rollback.
3. Pratiti postojeći Git/Cloudways postupak, Composer autoload i kontrolisani config/route/view/OPcache postupak. Config cache mora obuhvatiti novi service_catalog; frontend i backend ugovor treba prebaciti zajedno. Ranije pending migracije proveriti odvojeno, ne pokretati ih naslepo.
4. Proveriti /service-catalog, sva tri režima (base/project/negotiated), jedan RSD predračun i jedan istorijski PDF. Proveriti stari express_cart v1 pre slanja, sačuvanu kopiju i obavezan pregled. Stari keširani frontend bez šifre/revizije dobija 422 umesto pogrešnog računa; uputiti na osvežavanje aplikacije.
5. Zadržati EW-024A Stripe izolaciju i EW-024B autorizaciju. Njihovi izvori i web/softverski katalozi provereni su hash-evima i ostali identični. Ovaj zadatak ne menja postojeću politiku javnog preuzimanja PDF-a po ID-u.
6. Rollback mora zadržati bezbedno serversko određivanje cena ili privremeno ograničiti ugroženi legacy invoice ulaz; ne vraćati prihvatanje proizvoljne browser cene. Sačuvati već izdate services-rsd-v2 dokumente i njihov PDF renderer.

## Završni Git status

```text
 M app/Http/Controllers/Api/InvoiceRequestController.php
 M app/Http/Controllers/ContactController.php
 M app/Models/InvoiceRequest.php
 M frontend/src/i18n/locales/de.json
 M frontend/src/i18n/locales/en.json
 M frontend/src/i18n/locales/sr.json
 M frontend/src/pages/CheckoutPage.vue
 M frontend/src/pages/Dashboard.vue
 M frontend/src/pages/DemoPreviews.vue
 M frontend/src/partials/Features04.vue
 M frontend/src/partials/HostingPage.vue
 M frontend/src/partials/InvoiceModal.vue
 M frontend/src/partials/PricingDetailed.vue
 M frontend/src/partials/RequestOfferModal.vue
 M frontend/src/partials/SoftwarePackages.vue
 M frontend/src/partials/admin/AdminInvoices.vue
 M frontend/src/services/ProSiteForm.vue
 M frontend/src/services/ServiceCruipSite.vue
 M frontend/src/services/ServiceOriginalSite.vue
 M frontend/src/services/ServiceProSite.vue
 M frontend/src/services/ServiceW3Site.vue
 M frontend/src/templates/BusinessPreviewPro.vue
 M frontend/src/templates/ClassicPreviewPro.vue
 M frontend/src/templates/DarkPreviewPro.vue
 M frontend/src/templates/GalleryPreviewPro.vue
 M frontend/src/templates/ModernPreviewPro.vue
 M frontend/src/utils/CartService.js
 M public/index.html
 M resources/views/pdf/invoice.blade.php
 M routes/api.php
 M tests/Feature/SoftwarePackagesTest.php
?? app/Services/ServiceCatalog.php
?? config/service_catalog.php
?? docs/EW-024D-services-rsd.md
?? docs/EW-024D-software-links-review.md
?? frontend/src/partials/ServiceOrderLines.vue
?? frontend/src/partials/ServicePrice.vue
?? frontend/src/utils/ServiceCatalog.js
?? frontend/tests/
?? lang/de/service_orders.php
?? lang/en/service_orders.php
?? lang/sr/service_orders.php
?? public/assets/About-B_fXBlgI.js
?? public/assets/ArticleCta-3k2ApvWt.js
?? public/assets/ArticleImage-CzJUTsuo.js
?? public/assets/Brandkit-B4nnl65G.js
?? public/assets/Careers-8Ra3BInL.js
?? public/assets/Changelog-DJeDLSK3.js
?? public/assets/CheckoutPage-nPDu_nHN.js
?? public/assets/Community-DUe6DNdg.js
?? public/assets/CookiePolicy-BB6Umve_.js
?? public/assets/DemoPreviews-DYwUBL-r.js
?? public/assets/Diversity-kngZYw-w.js
?? public/assets/EditSite-DEDUUG-8.js
?? public/assets/Features-D28IASfB.js
?? public/assets/Finance-BiZXp5F1.js
?? public/assets/Integrations-CYsQj4iB.js
?? public/assets/Integrations-IxeeKo-i.js
?? public/assets/IntegrationsSingle-p1p6_wX6.js
?? public/assets/KadaJePotrebnaPoslovnaAplikacija-DUrLxuvU.js
?? public/assets/KadaPokrenutiInternetProdavnicu-oGQvlvVu.js
?? public/assets/KakoAiMozePomociMalomPreduzecu-C5cH5kiH.js
?? public/assets/KakoIzabratiPoslovniSajt-DP6u3vVF.js
?? public/assets/KakoNastajeUspesanDigitalniProjekat-CDcdXubo.js
?? public/assets/KakoNastajeUspesnaWebPrezentacija-9Us4AFIn.js
?? public/assets/KakoPovecatiProdajuUInternetProdavnici-C1rR0Niz.js
?? public/assets/KojePoslovneProceseDigitalizovati-CPLBb-PR.js
?? public/assets/Method-BBABRqIe.js
?? public/assets/NajcesceGreskePriIzradiPoslovnogSajta-DEd06OMC.js
?? public/assets/NotFound-BckdoGcK.js
?? public/assets/Privacy-lw0jm1ps.js
?? public/assets/Products-DVqS_YDi.js
?? public/assets/Refund-CU5Ucyld.js
?? public/assets/SedamAiAlataZaPoslovanje-Dje5B-zb.js
?? public/assets/SeoIliPlacenoOglasavanje-CeUHvob0.js
?? public/assets/Terms-B5TM9Sgo.js
?? public/assets/Terms-CYW6MWOX.js
?? public/assets/Vulnerability-fWIrGZWJ.js
?? public/assets/ZastoGoogleBusinessProfilNijeDovoljan-DAdFpMWK.js
?? public/assets/index-CPFd_qCD.css
?? public/assets/index-fseF9gEl.js
?? public/assets/index.es-B_YtB8A8.js
?? resources/views/pdf/service-invoice.blade.php
?? tests/Feature/ServiceOrdersTest.php
```
