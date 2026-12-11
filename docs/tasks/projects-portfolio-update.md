# Portfolio /projects — ažuriranje

Status: Review, 2026-12-11. Grana `codex/projects-portfolio-update`, osnova osveženi `origin/main` (`5cf860b`). Početno Git stablo na main-u bilo je čisto; nije bilo lokalnih izmena za sklanjanje. Pročitani README i CONTRIBUTING; nije pronađen AGENTS.md u projektu/nadređenim putanjama.

## Izmene

- Postojeća konsultantska kartica Agro BiM ostaje zaseban unos. Njeno dugme sada vodi na `https://agro-bim.rs/`.
- Dodate kartice GBS Platform (`https://gbsplatform.net/`), Agro BiM Digital (`https://agrobim.digital/`) i E-KOMPLET (`https://efaktura.express-web.express/`). Koriste isti raspored, slike 16:9, opis, listu funkcionalnosti i oba dugmeta kao postojeći projekti.
- Novi tekstovi i alt opisi na SR/EN/DE; postojeći tekstovi i kartice nisu prepisivani.
- E-KOMPLET opis koristi potvrđeno stanje sa javne stranice: e-Faktura je interna evidencija nacrta, bez povezivanja sa SEF-om; e-Otpremnica/e-Magacin imaju interne evidencije, bez državnog sistema i vrednovanja; e-Fiskalna kasa nema povezanu fiskalizaciju, terminale ni razduženje; e-Arhiva ima interne dokumente/pretragu/veze uz navedena ograničenja; e-Karnet je u okviru probe, a obračun zarada nacrt sa ograničenim pristupom. Planirane integracije nisu predstavljene kao dostupne.
- Dugme „Želim slično rešenje” koristi postojeći običan `/contact`. Zatečene kartice ne prenose naziv projekta, pa ga ni nove ne prenose automatski. Kontakt/pilot komponente i backend nisu menjani.
- `/products`, pilot prijave, newsletter i postojeći objavljeni `public` asseti nisu u diffu.

## Slike i izvori

Sve tri javne stranice otvorene su u lokalnom Edge/Playwright browseru 2026-12-11 i vratile HTTP 200. Snimljeni su javni početni prikazi bez prijavljivanja, bez menjanja javnih stranica i bez slanja podataka, PNG 1280 × 720 (16:9):

- `frontend/src/images/projects/gbs_platform_src.png` — https://gbsplatform.net/
- `frontend/src/images/projects/agrobim_digital_src.png` — https://agrobim.digital/
- `frontend/src/images/projects/e_komplet_src.png` — https://efaktura.express-web.express/

Nijedan traženi snimak ne nedostaje. Opisi su zasnovani na korisničkom briefu i javnom sadržaju. Provera javnog opisa E-KOMPLET-a ne predstavlja funkcionalni audit modula iza prijave. Dokumentacija i tekstualni izvodi korišćeni za proveru, browser skript i snimci rezultata provere nalaze se van projektnog diffa, u radnom prostoru ove prepiske (`portfolio-evidence/`, `portfolio-check.cjs`, `portfolio-capture.cjs`).

## Telefon i računar

Prošlo: 7 kartica × 3 jezika (SR/EN/DE) × 3 širine (390, 768, 1440 px), kroz produkcijski preview. Provereni učitavanje svih slika, prevedeni alt opisi, sadržaj i dva dugmeta po kartici, bez horizontalnog prelivanja i bez JavaScript page grešaka. Pregledani snimci novih kartica na telefonu i računaru, uključujući duže nemačke tekstove.

## Spoljni linkovi

Prošlo: klikovi na četiri izmenjena/nova dugmeta proizvode zahteve za tačno `https://agro-bim.rs/`, `https://gbsplatform.net/`, `https://agrobim.digital/` i `https://efaktura.express-web.express/`. Dugmad zadržavaju novi tab i `noopener noreferrer`. U lokalnoj click proveri spoljni zahtevi su presretnuti da ne ponavljaju javne posete; tri izvora za nove snimke zasebno su stvarno otvorena.

## Upiti za slično rešenje

Prošlo: 27 navigacija sa novih kartica na kontakt (3 kartice × 3 jezika × 3 širine). Tri testna slanja sa `portfolio@example.test` proverena su sa simuliranim kontakt API-jem, bez pilot `product` oznake. Nije slat stvarni mejl ili upisivan podatak u aplikacionu bazu. Postojeći tok po dizajnu ne dodaje naziv projekta; korisnik upisuje svoj upit u postojeću poruku.

## Produkcijski build i diff

`npm run build --prefix frontend`: prošao (Vite 6.3.5, 735 modula). Ostaju postojeća upozorenja za veliki glavni chunk i kombinovani statički/dinamički import PricingDetailed.vue. Nema novih zavisnosti. Završna dorada uvlačenja prevoda proverena je poređenjem parsiranog JSON-a; sadržaj je identičan onom iz testiranog builda.

`git diff --check`: prošao. Izmene su lokalne i unstaged, bez commita, pusha, mergea ili deploya. Generisani `frontend/dist` je ignorisan i nije kopiran u `public`.

## Fajlovi za pregled

- `frontend/src/pages/Projects.vue`
- `frontend/src/i18n/locales/sr.json`
- `frontend/src/i18n/locales/en.json`
- `frontend/src/i18n/locales/de.json`
- tri PNG snimka navedena iznad
- `docs/tasks/projects-portfolio-update.md` (ovaj izveštaj)
