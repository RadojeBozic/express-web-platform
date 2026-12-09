# Express Web proizvodi i prijava za pilot

Status: **Review** — lokalne izmene spremne za pregled, bez commita, pusha, mergea ili deploya.

## Git osnova i instrukcije

- Projekat: `C:\projects\express-web-platform`.
- Grana: `codex/products-pilot`, osnova `origin/main` na `02b0f95`.
- Početno stanje: čista grana `docs/EW-001-documentation-foundation`, bez lokalnih izmena za sklanjanje. Remote reference osvežene komandom `git fetch origin`.
- `main` sadrži noviji frontend od `develop`; frontend je jednak onom na zatečenoj dokumentacionoj grani. EW-023 je u njenom task boardu označen kao Proposed, a nema odgovarajuće remote grane. Ovaj zadatak je nezavisan od EW-023 i dokumentacione grane.
- Pročitani README, dokumentacioni indeks, task board, coding standards i AI collaboration standard iz zatečene dokumentacione grane. Nije pronađen AGENTS.md u projektu ili nadređenim direktorijumima.

## Izmene

- Nova stranica `/products` sa Agro BiM Digital i GBS Platform u postojećem tamnom/ljubičastom stilu, sa opisima i traženim funkcijama.
- Direktne destinacije kampanje: `/products#agrobim` i `/products#gbs`. Svaka kartica ima link ka sajtu proizvoda i pilot CTA.
- Stavka Proizvodi u zajedničkom meniju i nova sekcija na početnoj strani.
- Postojeći kontakt tok prima `/contact?product=agrobim` i `/contact?product=gbs`. Forma prikazuje proizvod, kratak upit o delatnosti i onome što korisnik želi da isproba, kao i potvrdu prijave interesovanja.
- Newsletter ostaje neoznačen i nezavisan izbor. Običan `/contact` zadržava kontakt ponašanje.
- SR/EN/DE prevodi za sav novi sadržaj. Prilagođena navigacija za dodatnu stavku; mobilni meni se koristi ispod 1280 px. Ispravljeno zatečeno zatvaranje mobilnog menija klikom na SVG ikonicu i učitavanje zastavica u produkcijskom buildu.
- Backend validira `product` prema listi `agrobim,gbs` i sam dodaje kanonsku oznaku u postojeće polje poruke, npr. `[Pilot: Agro BiM Digital (agrobim)]`. Isti sadržaj ide u `messages.message` i telo obaveštenja. Nema migracije niti nove tabele.
- Bez cena, uslova ili trajanja pilota, naplate i automatskog otvaranja naloga.

## Produkcijski frontend build

`npm run build` u `frontend/`: **prošao**, Vite 6.3.5, 734 transformisana modula.

Postoje upozorenja za veliki glavni chunk i kombinovani statički/dinamički import PricingDetailed.vue. Build nema grešaka. Generisani `frontend/dist` ostaje ignorisan; nije kopiran u `public`.

## Telefon i računar

Lokalni produkcijski preview, Edge/Playwright: **prošlo** na širinama 390, 768, 1024, 1280 i 1440 px, za SR/EN/DE. Provereni prikaz sadržaja, dostupnost kartica/linkova, horizontalno prelivanje i položaj navigacije. Vizuelno pregledani desktop i mobilni snimci stranice proizvoda i pilot formulara, uključujući duže nemačke tekstove.

## Direktne adrese i navigacija

**Prošlo:** otvaranje obe hash adrese direktnim učitavanjem i vidljivost odgovarajuće kartice; ulazak sa početne strane, desktop menija i mobilnog menija. Linkovi kartica imaju tačne zadate URL adrese proizvoda.

Postojeći `public/.htaccess` već vraća `index.html` za SPA rute. Lokalni preview potvrđuje ponašanje; stvarnu hosting konfiguraciju treba proveriti nakon odobrene objave.

## Obe pilot prijave

**Prošlo:** izbor proizvoda iz kartice, vidljiva oznaka u formi, payload sa ispravnim `product`, newsletter isključen, uspešna potvrda i čišćenje forme. Dodatno proverene obe forme i potvrde na SR/EN/DE na 390 i 1440 px. Nema JavaScript page grešaka u glavnom browser scenariju.

## Obična kontakt forma

**Prošlo:** bez pilot oznake i pilot upita; eksplicitan newsletter izbor ostaje u payloadu. Simulirana serverska greška zadržava unete podatke, pa ponovni pokušaj uspeva. Nepoznata oznaka u URL-u ne prikazuje pilot proizvod i ne šalje proizvoljan proizvod backendu.

## Backend zapis i sadržaj obaveštenja

`php vendor/phpunit/phpunit/phpunit tests/Feature/ContactPilotTest.php`: **3 testa, 26 tvrdnji — prošlo**.

Testovi pozivaju stvarnu Laravel `/api/contact` rutu i kontroler, koriste izolovanu SQLite bazu u memoriji i presreću `Mail::raw` bez slanja:

- obe kanonske pilot oznake nalaze se u stvarno upisanim redovima `messages` i sadržaju prosleđenom mejl servisu;
- obična poruka ostaje bez oznake, a izričito newsletter opredeljenje se čuva;
- nepoznat proizvod, nevažeća adresa i prazna poruka vraćaju 422 bez zapisa.

`php -l app/Http/Controllers/ContactController.php`: prošao. `git diff --check`: prošao.

## Granice provere i pre objave

Browser testovi koriste **simulirani kontakt API** (201 i kontrolisani 500), sa lokalnim podacima `@example.test`. Backend čuvanje je zasebno potvrđeno stvarnim kontrolerom i SQLite bazom u memoriji. Nije izvršen povezan browser → stvarni MySQL → SMTP test; nisu menjani postojeća aplikaciona baza ili SMTP konfiguracija i nisu slati mejlovi.

Pre objave potvrditi tekstove i stvarnog primaoca kontakata (`config('mail.from.address')` po postojećem kodu), zatim proveriti isporuku obe označene prijave u kontrolisanom backend okruženju i direktne SPA adrese na hostingu. Frontend i izmenjeni backend treba objaviti zajedno da bi oznaka bila sačuvana. Trenutni kontroler već tretira slanje mejla kao best-effort: neuspeo mejl ne poništava uspešan zapis u bazi.

Lokalni browser skriptovi i snimci za ovaj pregled nalaze se u radnom prostoru ove prepiske (`check-products.cjs`, `check-contact-locales.cjs`, `test-results/`); nisu dodati kao zavisnosti aplikacije. PHP regresioni test je deo projektnog diffa.
