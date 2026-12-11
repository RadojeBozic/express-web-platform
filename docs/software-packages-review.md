# Softverski paketi: analiza i lokalna implementacija

Datum provere i poslovnih potvrda: 11.12.2026. Grana: `codex/software-packages`, osnova `origin/main` / `70f2abfce5e22f53ced4a8e286bdf302e951b95f`.

## Git i projektne instrukcije

Rad u `C:\projects\express-web-platform`. Početni `git status --short` bio je prazan: nije bilo lokalnih izmena za stash ili prenos. `git fetch origin main` uspešan, zatim zasebna grana sa origin/main. Nisu pronađene AGENTS.md instrukcije u projektu ni na putanji C:\ / C:\projects. Nema commita, pusha, mergea ni deploya.

## Izvori cena i dostupnost

Sva tri izvora su uspešno pročitana direktnim HTTPS zahtevom. Web pretraživač nije mogao da ih otvori; direktan pristup sa mrežnim dozvolama radi. Express Web je SPA: nazivi i cene svih 23 usluge u lokalnom SR prevodu poklapaju se sa objavljenim bundle-om `/assets/index-LM1YBFNF.js`. Postojeće cene nisu menjane.

### E-KOMPLET

Izvor: https://efaktura.express-web.express/cenovnik

| Paket | Redovno RSD | Beta RSD | Period i jedinica | Dodatna mesta |
|---|---:|---:|---|---:|
| Start | 1.499,00 | 999,00 | mesečno po poslovnom subjektu | 1 |
| Poslovni | 2.999,00 | 1.999,00 | mesečno po poslovnom subjektu | 3 |
| Profesionalni | 4.499,00 | 2.999,00 | mesečno po poslovnom subjektu | 5 |
| Po dogovoru | po ponudi | — | mesečno po ponudi | po ponudi |

Svaki paket uključuje svih šest proizvoda i jednog potvrđenog vlasnika izvan limita mesta. Proba je 30 dana od aktivacije, nakon odobrenja pristupa, bez automatske naplate. Dostupne su interne evidencije e-Fakture, e-Otpremnice, e-Magacina, e-Fiskalne kase, e-Arhive i e-Karneta; SEF slanje, fiskalizacija i knjigovodstvene integracije nisu povezani.

Javni izvor Beta cene označava kao najavljene i još neaktivne; planiranih 90 dana Bete nema potvrđen početak i kraj. Izvor navodi i pravila nastavka cene posle Bete; ova implementacija ne automatizuje ta prava. PDV tretman u izvoru čeka poslovnu potvrdu.

**Poslovna potvrda u ovom chatu:** korisnik je izričito odobrio redovne cene i tretman „izdavalac nije u sistemu PDV-a; PDV nije obračunat“. Zatim je izričito odobrio Beta cene za jedan izabrani mesečni period već sada. Zato su ovde obe ponude dostupne za predračun; UI i PDF jasno razdvajaju lokalno odobrenu ponudu od aktivacije javnog Beta programa. Nema automatske obnove, prelaska na redovnu cenu ili obećanja budućih Beta popusta.

### GBS Platform / GBS Construction

Izvor: https://gbsplatform.net/pricing

| Paket | RSD mesečno | RSD godišnje (12 meseci) | Jedinica / kapacitet |
|---|---:|---:|---|
| Basic | 3.990,00 | 40.700,00 | kompanija / 1 aktivno gradilište |
| Plus | 9.990,00 | 101.900,00 | kompanija / 5 aktivnih gradilišta |
| Pro | 19.990,00 | 203.900,00 | kompanija / 10 aktivnih gradilišta |
| Enterprise | 39.990,00 | 407.900,00 | kompanija / 20 aktivnih gradilišta |
| Individualna ponuda | po ponudi | po ponudi | više od 20; cena, kapacitet i period po ponudi |

Objavljene domaće cene, bez obračunatog PDV-a: izdavalac trenutno nije evidentiran kao obveznik PDV-a. Izvor napominje potvrdu formulacije od računovođe i promenu u slučaju promene statusa. Sve trenutno dostupne funkcije i neograničeni članovi uključeni su u svaki paket. Aktivni i suspendovani, nearhivirani operativni objekti troše kapacitet. Besplatna proba traje 30 kalendarskih dana i dozvoljava do 10 aktivnih gradilišta. Godišnji iznosi su fiksni objavljeni iznosi, ne izračunavaju se iz mesečne cene.

### Postojeći Express Web cenovnik

Izvor: https://www.express-web.express/pricing. Sledeće su oglašene cene „od“, a ne potvrđene individualne ponude. Podrazumevana jedinica je odabrana web usluga; izuzetak je eksplicitno naveden sat intervencije. Nema posebno navedene probe ili Beta cene.

| Usluga | Objavljena cena | Period / jedinica |
|---|---|---|
| Poslovna prezentacija  (Starter) | od 10 € godišnje | godišnje / usluga |
| Poslovna prezentacija (Basic) | od 20 € godišnje | godišnje / usluga |
| Poslovna prezentacija (Pro) | od 30 € godišnje | godišnje / usluga |
| Poslovna prezentacija (Premium) | od 40 € godišnje | godišnje / usluga |
| Poslovna prezentacija (Business) | od 50 € godišnje | godišnje / usluga |
| Poslovna prezentacija (W3C) | od 190 € godišnje | godišnje / usluga |
| Biznis unikatne prezentacija (Business) | od 390 € godišnje | godišnje / usluga |
| Blog (Blog) | od 390 € mesečno | mesečno / usluga |
| Jednostavna prodavnica (Shop) | od 490 € godišnje | godišnje / usluga |
| Online prodavnica (Shop) | od 590 € godišnje | godišnje / usluga |
| Web aplikacija (App) | od 990 € godišnje | godišnje / usluga |
| Web platforma (Platform) | od 1990 € godišnje | godišnje / usluga |
| Web portal (Portal) | od 2990 € godišnje | godišnje / usluga |
| Multi-vendor prodavnica (Shop) | od 890 € godišnje | godišnje / usluga |
| Web servis - API osnovno (Service) | od 3990 € godišnje | godišnje / usluga |
| Web sistem (System) | od 4990 € godišnje | godišnje / usluga |
| Web rešenje (Solution) | od 5990 € godišnje | godišnje / usluga |
| Profesionalni logo dizajn | od 10 € | period nije naveden |
| Tehnička podrška (mesečna) | od 10 € mesečno | mesečno / usluga |
| Održavanje sajta (po intervenciji) | od 25 €/sat | sat intervencije |
| Online prevodi (Translations) | dogovor | po dogovoru |
| SEO optimizacija | od 50 € mesečno | mesečno / usluga |
| Društvene mreže (Social Media) | od 40 € mesečno | mesečno / usluga |

Poresku napomenu Express Web trenutno uzima iz PDF šablona: „Preduzetnik nije u sistemu PDV-a“. Nema obračuna PDV-a u kontroleru. Javna stranica ne pruža pojedinačne poreske stavke uz cene. Pošto postoje „od“ cene i ponude po dogovoru, ne treba smatrati da je prvi broj iz teksta potvrđena konačna ponuda za web usluge; taj zatečeni tok ovim zadatkom nije menjan.

## Zatečeni tok naplate i konverzije

1. `PricingDetailed.vue` uzima naziv i cenu iz prevoda (`pricing_global.services`). Prvi broj iz teksta pretvara u EUR cente; usluge „dogovor“ tako daju 0. Korpa u `CartService` čuva cenu iz browsera.
2. `CheckoutPage.vue` i `InvoiceModal.vue` prikazuju EUR cente ili njihov RSD prikaz po fiksnom kursu 117,5. Modal na `/api/invoice-request` šalje naziv, količinu i cenu iz browsera.
3. `InvoiceRequestController::store` prihvata cenu iz zahteva, sabira `qty × unit_price_cents`, upisuje `amount` i `total_cents`, valuta označava samo valutu prikaza. Model ponavlja obračun iz stavki.
4. `InvoiceRequest::generatePDF` generiše postojeći `pdf.invoice` i snima PDF. U PDF stvarno ulazi EUR iznos iz browsera; za RSD se množi sa 117,5. PDF taj fiksni broj naziva „NBS srednji kurs“, bez preuzimanja NBS kursa. Datumi starog PDF-a se pri regeneraciji uzimaju iz trenutnog datuma.
5. Admin vidi zahteve i može postaviti `pending`, `approved`, `paid`, `cancelled`; promena regeneriše PDF. Korisnik vidi svoje predračune po email adresi. Postojeća PDF ruta je javna po numeričkom ID-u. Ovaj zadatak ne menja postojeću politiku pristupa.
6. Postoje Stripe test tok i PayPal dugme „uskoro“, ali novi softverski tok ih ne koristi. Nije nađena implementacija izdavanja konačne fakture.

## Novi tok

- Autoritativni katalog: `config/software_packages.php` (16 šifara: 14 ponuda sa cenom + 2 individualne ponude). Nema dupliranih iznosa u frontend kodu.
- `GET /api/software-packages` daje katalog prikazu. `POST /api/software-invoice-request` prihvata kontakt i `package_code`; server ignoriše iz browsera poslate cenu, valutu, porez, količinu i period.
- Svaki zahtev je za jedan poslovni subjekt/kompaniju i jedan izabrani period. GBS godišnje je tačno 12 meseci. Nema pretplate ni zakazanog naplaćivanja. Datum početka korišćenja dogovara se pri aktivaciji, nije izmišljen datum pokrića.
- Postojeća tabela `invoice_requests` dobija nullable JSON `software_snapshot`. Snapshot čuva šifru i pun naziv, iznos u parama, RSD, period, broj meseci, jedinicu, kapacitet, redovnu/Beta ponudu, poreski tretman i tekst napomene, izvor, datum provere, količinu 1 i bankovni transfer bez obnove. `amount` i `total_cents` kod ovih dokumenata su stvarne RSD pare, nikad EUR ekvivalent. Marker snapshot-a jasno razdvaja dva formata.
- Model blokira izmenu sačuvanog obračuna softverskog dokumenta. Admin promena statusa je dopuštena. Regeneracija PDF-a koristi snapshot, datum kreiranja i rok +3 dana, a ne aktuelni katalog i današnji datum.
- Poseban `pdf.software-invoice` prikazuje jednu stavku, tačnu valutu i period; nema valutne konverzije. Admin i korisnički pregled za software preskaču zatečeni EUR→RSD multiplikator.
- Izbor je direktan sa `/pricing`, preko novog modala, zatim koristi postojeći model, PDF rutu i admin obradu. Nema mešanja RSD softvera i EUR web korpe. Ponude po dogovoru otvaraju postojeći `RequestOfferModal` → `/api/contact`, nikad predračun sa cenom 0.
- Akcije, periodi, jedinice, napomene i rezultati imaju SR/EN/DE prevode. Nazivi proizvoda i planova ostaju zvanični. Nova forma ima fokus, povrat fokusa, Tab ograničenje i Escape zatvaranje.
- Jasno su odvojeni `request_status=received`, `document_status=proforma_created` i `final_invoice_status=not_issued`. Zapis može biti administrativno na čekanju/odobren/plaćen/otkazan, što nije status izdavanja fakture. UI i novi PDF to eksplicitno navode.

## Šta je moguće fakturisati i šta nedostaje

Za svih 14 softverskih ponuda sa cenom može se sada napraviti tačan zahtev, zapis i PDF **predračuna**. Ponude po dogovoru su samo upiti. Ovim kodom se ne izdaje konačna faktura; čak ni admin status `paid` to ne radi.

Da paket postane stavka konačne fakture nedostaje zaseban dokument ili integracija za konačnu fakturu: potvrđeni poslovni podaci kupca (naziv/adresa/PIB i ostalo prema procesu), numeracija i datum izdavanja/prometa, stvarni period pružanja usluge, prenos sačuvane stavke i poreskog tretmana iz predračuna, veza sa uplatom, idempotentna admin akcija izdavanja i čuvanje konačnog PDF-a, uz odgovarajuće knjiženje/SEF ili druge obaveze kada su primenljive. Potrebno je izabrati konkretan sistem izdavanja i potvrditi pravila sa računovođom; nijedna postojeća integracija nije predstavljena kao završena.

## Migracija i lokalni pregled

Nova migracija: `2026_12_11_120000_add_software_snapshot_to_invoice_requests.php`. Nije izvršavana nad bazom iz `.env`; testovi koriste isključivo izolovanu SQLite bazu. Za normalan lokalni rad prvo primeniti migraciju na izabranu lokalnu bazu. Ako je uključen config/route cache, osvežiti ga pri budućem puštanju u rad. Ni migracija produkcije ni deploy nisu rađeni.

## Provera Laravel toka

`php artisan test`: svih 24 testa prolazi (285 provera); od toga 8 novih testova pokriva softverske pakete. Nova `SoftwarePackagesTest` proverava stvaran upis, generisanje i preuzimanje PDF-a, redovni/Beta E-KOMPLET i mesečni/godišnji GBS; odbijanje nepoznate šifre i custom ponude; neizmenljivost snapshot-a; admin pregled i status plaćanja bez izdavanja fakture; zabranu promene statusa ne-adminu; zatečeni EUR→RSD web predračun.

## Provera frontend builda

`npm --prefix frontend run build` uspešan. Postoje upozorenja o velikom glavnom chunk-u i statičkom/dinamičkom uvozu PricingDetailed. Prvi pokušaj je našao nedostajući Vite; `npm ci` nije uspeo da ukloni biblioteku zaključanu postojećim preview procesom. Zavisnosti su obnovljene sa `npm install --package-lock=false` bez zaustavljanja tuđeg procesa i bez izmene package-lock fajla. Završni build je uspešan.

## Provera telefona i računara / stvarnog API-ja

Završna browser provera uspešna: 24 toka izbora do stvarnog zapisa i PDF-a, dodatni pokušaj promene cene iz browsera i regresija web korpe. Headless Edge, SR/EN/DE, širine 390 i 1440 px. Provera svih 16 kartica, prevoda, uklapanja u širinu, stvarnog izbora za E-KOMPLET Start regular/Beta i GBS Basic mesec/godina, forme, HTTP 201, JSON zapisa i preuzimanja stvarnog PDF-a. Izolovani lokalni Laravel server koristi sopstvenu SQLite bazu, skladište PDF-a i array mail transport. Poslovi sa trećim stranama nisu pokretani. Proveren i browser zahtev sa podmetnutom cenom 1, EUR i godišnjim periodom: server upisuje GBS mesečni iznos 3.990 RSD. Proveren stari tok web Starter → korpa → predračun → PDF, sa 1.000 EUR centi i prikazom 1.175 RSD.

Test harness, screenshotovi, JSON rezultati i primeri PDF-ova nalaze se izvan repozitorijuma, u Codex workspace direktorijumu `software-evidence`. Novi PDF-ovi renderovani su Poppler-om i vizuelno pregledani: ispravna slova, iznos, tabela, valuta i period, bez preklapanja i odsecanja.

## Odluke

- Redovne E-KOMPLET cene i PDV tretman: potvrđeni u ovom chatu.
- Beta cene za jedan mesečni period već sada: potvrđene u ovom chatu.
- Za ovaj predračunski tok nema preostalih nejasnih fiksnih cena koje sprečavaju rad.
- Datum početka/kraja javne Bete i buduća pravila automatskih pogodnosti nisu potvrđeni i nisu automatizovani.
- Konačna faktura zahteva izbor sistema izdavanja, podataka i računovodstvenih pravila iz gornjeg spiska.
- Agro BiM Digital nije uključen u katalog niti izmenjen.
