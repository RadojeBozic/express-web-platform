# Pricing redizajn i Agro BiM Digital

Provera: 12.12.2026. Projekat: `C:\projects\express-web-platform`.
Grana: `codex/pricing-agrobim-redesign`, sa osveženog `origin/main` na `ce1c820b40033a7911ad666557ea46754211693f`.
Početno radno stablo bilo je čisto; nije bilo lokalnih izmena za stash ili prenos. Nisu pronađene AGENTS.md instrukcije u projektu ili njegovim nadređenim direktorijumima. Izmene ostaju lokalne, bez commita, pusha, mergea i deploya.

## Potvrđen javni izvor

https://agrobim.digital/cenovnik je otvoren i pročitan u pregledaču, sa stvarno prikazanim cenama. Raniji nacrti nisu korišćeni.

| Ponuda | Mesečno RSD | Godišnje RSD | Jedinica / uslov |
|---|---:|---:|---|
| Besplatno | 0 | 0 | jedna oblast Proizvodnje; bez stručne asistencije |
| Paket 2 | 490 | 4.900 | dve oblasti; jedan zahtev za stručnu asistenciju uz godišnju pretplatu |
| Paket 3 | 690 | 6.900 | tri oblasti; dva zahteva uz godišnju pretplatu |
| Extra Paket 3 | 990 | 9.900 | sve dostupne oblasti; do pet zahteva uz godišnju pretplatu |
| Isticanje oglasa | — | — | 290 RSD po jednom oglasu za 15 dana, jednokratno; dostupno i besplatnom paketu |
| Stručna asistencija van paketa / obimniji poslovi | po ponudi | po ponudi | konkretna cena nije navedena na ovom izvoru |

Osnovni „Moj Agro plan“ uključen je u sve pakete. Godišnja pretplata košta deset mesečnih uplata. Kvote stručne asistencije koriste se tokom godišnje pretplate i nisu prenete na mesečne pakete. Izvor ne prikazuje posebnu redovnu/promotivnu tarifu; godišnji iznos je zasebna potvrđena cena za 12 meseci.

**Neodređenost izvora:** nije izričito navedeno da li obim pretplate važi po nalogu ili gazdinstvu. Zato UI i dokument koriste neutralno „po izabranom paketu“, a ne izmišljenu jedinicu. Za preciznije označavanje tog obima potrebna je poslovna potvrda. Fiksni iznosi i periodi su potvrđeni. Stručne usluge imaju upit, a ne predračun sa proizvoljnom cenom. Izvor upućuje i na https://agro-bim.rs/#cenovnik za stručne usluge; cene odatle nisu pretpostavljane.

Na javnom izvoru plaćanje je isključivo u dinarima na poslovni račun EXPRESS WEB-a po predračunu. Zadržan je postojeći tretman izdavaoca bez obračunatog PDV-a iz Express Web softverskog toka; Agro izvor ne uvodi drugačiji poreski tretman.

## Dizajn i navigacija

- Kratak uvod i lokalni meni sa pet stvarnih sekcija: softverski paketi, web paketi, izrada sajtova i aplikacija, podrška i održavanje, dizajn i digitalne usluge.
- Softver je prva sekcija sa cenama. Proizvodi imaju odvojene blokove: Agro BiM Digital, E-KOMPLET, GBS Platform / GBS Construction.
- Naziv, iznos, period i akcija su glavni sadržaj kartice. Mesečna i godišnja varijanta biraju se unutar iste kartice; time se izbegavaju duplirane dugačke liste. Beta E-KOMPLET ponude ostaju odvojene i jasno označene, prema ranijem odobrenju vlasnika.
- Meni se na manjim ekranima prelama u redove. Kartice koriste jednu, dve ili tri kolone prema širini.
- „Cene i paketi“ dodato je u zajednički glavni meni, za desktop i mobilni prikaz, sa SR/EN/DE prevodima. Dodatne admin kontrole u headeru pokazuju se tek kada ima dovoljno prostora; glavni meni se ne preliva.
- U aktuelnom `origin/main` nije postojalo dugme sa tekstom „Prikaži sve cene i proizvode“. Dodato je u aktivni početni blok proizvoda i vodi na običan `/pricing#softverski-paketi`, bez skrivenih znakova.
- Provereni su klik sa početne strane, direktan hash i reload iste adrese. Naslov sekcije je vidljiv ispod vrha; header je apsolutno pozicioniran i ne prekriva naslov posle skoka. Sidra imaju scroll margin.
- Sačuvana je prethodna javna ruta `/pricing-detailed`, sa svih 23 web usluge, kao i staro sidro `#software-packages`. Postojeći web paketi i njihove cene ostaju prisutni posle softvera; uklonjeni su zastareli HTML `href="#0"` atributi koji su prekrivali njihove postojeće router putanje.

## Katalog i predračuni

`config/software_packages.php` proširen je sa 10 Agro šifara: besplatna mesečna/godišnja varijanta, šest plaćenih mesečnih/godišnjih varijanti, jednokratno isticanje i stručna ponuda. Ukupno je 26 šifara u zajedničkom katalogu.

Backend utvrđuje cenu na osnovu šifre, a ne iz browser iznosa. Besplatne varijante i stručna ponuda ne mogu napraviti predračun, uključujući direktan API pokušaj. Plaćene varijante koriste isti kontroler, model, snapshot, PDF rutu i administraciju kao E-KOMPLET i GBS.

Snapshot čuva zvaničan naziv, šifru, iznos u RSD parama, valutu, period i jedinicu naplate, uslove paketa, oblasti i godišnju kvotu asistencije kada postoji. Za isticanje su sačuvani period `days15`, broj 15 i jedinica `listing`; PDF prikazuje „15 dana / jednokratno“ i „po oglasu“. Godišnje pretplate imaju 12 meseci. Sačuvani dokumenti se ne obračunavaju ponovo iz aktuelnog kataloga.

Raniji snapshot-ovi ostaju čitljivi; novi uslovi su opciono polje, a stari periodi i jedinice imaju kompatibilne prikaze. Nisu prepisivani postojeći dokumenti. Doterane su širine PDF tabele da dugačak GBS naziv i šifra ne guraju iznos van stranice.

Uplata na račun i razlika „zahtev je primljen / predračun je izrađen / konačna faktura nije izdata“ ostaju isti. Nema automatske naplate, obnove niti izdavanja konačne fakture.

## Provera Laravel testa

`php artisan test`: **26 testova, 408 provera, sve prolazi**. Proverene su sve potvrđene Agro tarife, godišnje kvote, RSD iznosi, dokument, preuzimanje PDF-a, nepromenljivost snapshot-a i admin odgovor. Besplatni paketi i ponuda se odbijaju na API-ju za predračun. Podmetnuti iznos, EUR i promenjen period nemaju uticaj na obračun.

Posle završnog podešavanja PDF širina ponovljena je relevantna grupa: **10 testova, 262 provere, sve prolazi**. U njoj su i regresije postojećih E-KOMPLET, GBS i web predračuna.

## Provera produkcijskog frontend builda

`npm --prefix frontend run build`: uspešan poslednji build. Ostaju postojeća upozorenja o veličini glavnog chunk-a i statičkom/dinamičkom importu PricingDetailed. Nema novih zavisnosti niti promene lock fajla.

## Provera browsera i navigacije

Javni izvor pregledan u ugrađenom browseru; lokalni proizvod proveren ugrađenim browserom i Chrome-om. SR/EN/DE naslovi, akcije i novi uslovi imaju prevode. Sve Agro mesečne cene i sve godišnje opcije proverene su u stvarnom DOM-u prema javnom izvoru.

Širine 390, 768, 1280 i 1440 px: kartice staju u ekran i document scrollWidth ne prelazi viewport. Glavni meni je proveren na desktopu i telefonu, uključujući nemački prikaz administratora koji je prvobitno otkrio preliv i zatim je ispravljen. Lokalni meni ima pet ispravnih sidara; sva su kliknuta i vode na odgovarajući naslov. Početno dugme je kliknuto na desktop prikazu i na telefonu. Direktno otvaranje/reload sidra ostavlja naslov vidljivim, bez prekrivanja headerom. `/pricing-detailed` se otvara i prikazuje 23 usluge. Agro upit otvara postojeću formu sa nazivom proizvoda i stručne usluge; upit nije poslat eksterno.

## Provera stvarnih lokalnih dokumenata

Korišćen je poseban harness izvan repozitorijuma, sa izolovanom SQLite bazom, PDF skladištem, array mail transportom i sintetičkim test administratorom. Aplikaciona baza iz `.env` nije dirana. Sintetička autentikacija nije deo projektnih izmena.

| Lokalni dokument | Kartica / zahtev | Zapis | Admin / PDF |
|---|---|---|---|
| Agro BiM Paket 2, godišnji, #1 | 4.900 RSD / 12 meseci | 490.000 para; `year`; kvota 1 | admin i PDF: 4.900 RSD / 12 meseci |
| E-KOMPLET Start redovni, #2 | 1.499 RSD / mesec | 149.900 para; `month` | PDF: 1.499 RSD / 1 mesec |
| GBS Basic mesečni, #3 | 3.990 RSD / mesec | 399.000 para; `month` | PDF: 3.990 RSD / 1 mesec |
| Web Starter, #4 | korpa 10 EUR / prikaz 1.175 RSD | zatečen format 1.000 EUR centi | PDF: 1.175 RSD po postojećem kursu 117,5 |
| Agro isticanje oglasa, #5 | pokušaj podmetanja 1, EUR i meseca | 29.000 para, RSD, `days15`, `listing` | PDF: 290 RSD / 15 dana / po oglasu |

Agro godišnji paket prošao je browser formu do stvarnog zapisa; isti naziv, iznos i godišnji period provereni su i u admin tabeli. E-KOMPLET i GBS napravljeni su browserom. Web prošao je izbor u preuređenom cenovniku, korpu i postojeći modal do PDF-a. Svi navedeni PDF-ovi preuzeti su, renderovani Poppler-om i vizuelno pregledani. Kod starog web PDF-a ostaje zatečeni dekorativni nepodržani znak u naslovu; obračun i sadržaj nisu menjani ovim zadatkom.

Artefakti su izvan checkout-a: `C:\Users\Dell\OneDrive\Documents\Express-web-platform - codex project\agro-evidence`. Sadrže JSON zapise, primere PDF-ova i renderovane stranice.

## Git provera i migracija

`git diff --check`: uspešan. Izmene su ostavljene lokalno na navedenoj grani. **Nova migracija nije potrebna.** Koristi se postojeća `software_snapshot` JSON kolona i ranije uvedena migracija iz main-a. Izvršavanje migracija nad normalnom ili produkcijskom bazom nije deo ovog zadatka.

## Preostale poslovne potvrde

Za fiksne iznose i periode nema nepoznatih cena. Ako se želi eksplicitno označavanje „po nalogu“ ili „po gazdinstvu“, potrebno je potvrditi koji je stvarni obim pretplate. Pojedinačne stručne usluge i obimniji poslovi zahtevaju zasebnu ponudu; nisu dobili izmišljenu cenu. Nije uvedeno izdavanje konačne fakture, što ostaje ograničenje postojećeg predračunskog toka.
