# EW-024D — Softverski linkovi i poređenje javnih cenovnika

Provera 13.12.2026, po dodatnom korisničkom zahtevu. Javni izvori otvoreni su u browseru. Nije menjana nijedna cena, obračunski period, poreski tretman ili šifra u `config/software_packages.php`.

| Proizvod | Potvrđeni javni cenovnik | Oznaka u Express Webu | Poređenje |
| --- | --- | --- | --- |
| E-Komplet | [Paketi i cene](https://efaktura.express-web.express/cenovnik) | Paketi i besplatna proba | Start/Poslovni/Profesionalni, regular i najavljeni Beta iznosi odgovaraju; period mesečno po poslovnom subjektu. Razlike statusa/PDV navedene ispod. |
| GBS Platform / GBS Construction | [Paketi i cene](https://gbsplatform.net/pricing) | Paketi i cene | Basic/Plus/Pro/Enterprise, mesečni i godišnji iznosi i 1/5/10/20 aktivnih gradilišta odgovaraju. PDV nije obračunat. |
| Agro BiM Digital | [Cenovnik](https://agrobim.digital/cenovnik) | Paketi i cene | Besplatno, Paket 2, Paket 3, Extra Paket 3 i isticanje oglasa odgovaraju. Godišnja cena je deset mesečnih uplata; pomoć samo uz odgovarajuću godišnju pretplatu. Javna PDV oznaka nije navedena. |

Sva tri proizvoda imaju objavljen poseban cenovnik, pa fallback na stranicu proizvoda/„Otvori projekat“ nije primenjen. Labeli su prevedeni na EN/DE. Linkovi su novi tabovi sa noopener/noreferrer, postojeći put za predračun je neizmenjen.

## Tačna evidencija lokalnog kataloga

Sledeći zapisi su upoređeni sa javno prikazanim nominalnim cenama i uslovima; ovo nije izmena kataloga.

| Šifra | Proizvod / paket | Iznos RSD | Period | Ponuda |
| --- | --- | ---: | --- | --- |
| agrobim-free-month | agrobim / Besplatno | 0 | month | free |
| agrobim-free-year | agrobim / Besplatno | 0 | year | free |
| agrobim-paket-2-month | agrobim / Paket 2 | 490 | month | regular |
| agrobim-paket-2-year | agrobim / Paket 2 | 4.900 | year | regular |
| agrobim-paket-3-month | agrobim / Paket 3 | 690 | month | regular |
| agrobim-paket-3-year | agrobim / Paket 3 | 6.900 | year | regular |
| agrobim-extra-paket-3-month | agrobim / Extra Paket 3 | 990 | month | regular |
| agrobim-extra-paket-3-year | agrobim / Extra Paket 3 | 9.900 | year | regular |
| agrobim-listing-highlight-15days | agrobim / Isticanje oglasa | 290 | days15 | regular |
| agrobim-expert-custom | agrobim / Stručna asistencija | po dogovoru | quote | custom |
| ekomplet-start-regular-monthly | ekomplet / Start | 1.499 | month | regular |
| ekomplet-start-beta-monthly | ekomplet / Start | 999 | month | beta |
| ekomplet-poslovni-regular-monthly | ekomplet / Poslovni | 2.999 | month | regular |
| ekomplet-poslovni-beta-monthly | ekomplet / Poslovni | 1.999 | month | beta |
| ekomplet-profesionalni-regular-monthly | ekomplet / Profesionalni | 4.499 | month | regular |
| ekomplet-profesionalni-beta-monthly | ekomplet / Profesionalni | 2.999 | month | beta |
| gbs-basic-month | gbs / Basic | 3.990 | month | regular |
| gbs-basic-year | gbs / Basic | 40.700 | year | regular |
| gbs-plus-month | gbs / Plus | 9.990 | month | regular |
| gbs-plus-year | gbs / Plus | 101.900 | year | regular |
| gbs-pro-month | gbs / Pro | 19.990 | month | regular |
| gbs-pro-year | gbs / Pro | 203.900 | year | regular |
| gbs-enterprise-month | gbs / Enterprise | 39.990 | month | regular |
| gbs-enterprise-year | gbs / Enterprise | 407.900 | year | regular |
| ekomplet-custom | ekomplet / custom | po dogovoru | month | custom |
| gbs-custom | gbs / custom | po dogovoru | quote | custom |

## Razlike prijavljene pre bilo kakve izmene cena

- **E-Komplet regular:** javno 1.499 / 2.999 / 4.499 RSD mesečno po subjektu. Lokalno isti iznosi i nazivi. Javno su dostupne interne evidencije, bez povezanog SEF slanja/fiskalizacije; lokalna napomena isto razdvaja dostupnost.
- **E-Komplet Beta:** javno 999 / 1.999 / 2.999 RSD, najavljeno, još nije aktivno, planirano 90 dana sa datumima koji čekaju potvrdu. Express Web po ranijem izričitom odobrenju vlasnika omogućava te iznose za jedan izabrani mesečni period. Lokalna napomena to izričito objašnjava; nije proširena na automatsku Beta pretplatu ili novo obećanje datuma.
- **E-Komplet PDV:** javna stranica kaže da tretman čeka poslovnu potvrdu. Express Web koristi ranije potvrđeni „izdavalac nije u sistemu PDV-a; PDV nije obračunat“. Nesaglasnost javne objave je evidentirana, a ranije odobrenje nije poništeno ili zamenjeno bez instrukcije.
- **GBS:** iznosi 3.990/40.700, 9.990/101.900, 19.990/203.900 i 39.990/407.900 RSD odgovaraju mesečnom/godišnjem periodu. Godišnja pokriva 12 meseci. Kapacitet se odnosi na aktivna gradilišta, ne na članove; svi imaju neograničene interne članove. Proba 30 dana do 10 gradilišta i javni non-VAT tekst odgovaraju lokalnim napomenama.
- **Agro:** 0, 490/4.900, 690/6.900, 990/9.900 RSD i 290 RSD po oglasu za 15 dana odgovaraju. Godišnje kvote asistencije su 1/2/do5, mesečni paketi ih ne obećavaju. Nema posebno označene promotivne tarife. Javni cenovnik ne precizira nalog/gazdinstvo kao jedinicu, pa lokalno ostaje „po izabranom paketu“, a ne izmišljena jedinica. Pojedinačna asistencija i veći poslovi ostaju po dogovoru. Javna stranica nema posebnu PDV tvrdnju; lokalni postojeći non-VAT tretman je sačuvan.

## Oba smera i sidro

- Express Web → sva tri potvrđena cenovnika: tačni href/label/target provereni na SR/EN/DE i 390/768/1280/1440; sami izvori stvarno otvoreni u browseru.
- Agro → Express Web: „Kreiraj predračun“ vodi na `https://www.express-web.express/pricing`, **bez sidra**. Putanja postoji; za direktnu softversku sekciju preporučena dopuna je `#softverski-paketi` u Agro projektu.
- E-Komplet → Express Web: postojeći glavni link vodi na `/services`, ne na softverski cenovnik. Potreban je dodatni povratni pricing link u E-Komplet projektu.
- GBS → Express Web pricing: nije nađen takav link; postoje prodajni mailto linkovi. Potreban je dodatni povratni pricing link u GBS projektu.
- Javni `https://www.express-web.express/pricing#softverski-paketi` je read-only otvoren i potvrđeni su postojeći element/naslov sekcije i položaj naslova u viewportu. Lokalno su provereni direktni URL, klik sa početne „Prikaži sve cene i proizvode“ i naslov sekcije na sve četiri širine.

Spoljni projekti nisu menjani: ne tvrdimo da je kompletna recipročna navigacija već implementirana u njihovim repozitorijumima. Odlazni lokalni linkovi i sidro jesu završeni; navedene spoljne dopune su jasno izdvojene za njihov sledeći zadatak.

Finalni lokalni public smoke je za E-Komplet, GBS i Agro BiM napravio sintetički predračun i preuzeo PDF, a za Web Plus potvrdio nepromenjenu godišnju tarifu. Nijedan stvarni zahtev nije podnet produkcijskom projektu.
