# EW-GBS-PRICING-001 — GBS Platform, 25.12.2026

Važi za nove zahteve. Tabela iz EW-024D-software-links-review.md predstavlja stanje na dan tadašnje provere.

| Paket | Aktivna gradilišta | Mesečno RSD | Godišnje RSD |
| --- | ---: | ---: | ---: |
| Basic | 1 | Besplatno | Besplatno |
| Plus | 5 | 3.990 | 40.700 |
| Pro | 10 | 9.990 | 101.900 |
| Enterprise | 20 | 19.990 | 203.900 |

Izvor iznosa u parama je config/software_packages.php preko GET /api/software-packages. Godišnji iznosi su fiksni. Obe Basic šifre imaju iznos nula, offer free i billable false. POST /api/software-invoice-request ih odbija pre upisa. Individualni upit ostaje odvojen. Bez migracija, izmene PDV tretmana i preračunavanja izdatih dokumenata.

[Registracija kompanije](https://gbsplatform.net/app/register) i [prijava](https://gbsplatform.net/app/login) su na GBS sajtu. [Cenovnik](https://gbsplatform.net/pricing) potvrđuje zasebnu probu od 30 dana do 10 aktivnih gradilišta nakon odobrenja kompanije i trajni Basic. [Prezentacija](https://gbsplatform.net/#product) je povezana sa /products#gbs.

## Provera izdanja

- PHPUnit SoftwarePackagesTest proverava odbijanje oba Basic zahteva, kapacitete, plaćene iznose i očuvanje dokumenata. Pokrenuti npm run build iz frontend i uključiti public/index.html i nove public/assets zajedno s konfiguracijom.
- Na Cloudways povući main za Express Web, obnoviti Laravel config cache (php artisan config:cache), osvežiti keš HTML-a i API-ja ako je aktivan. Zadržati ranije heširane resurse.
- Proveriti javni API, verziju skripte i oba perioda na /pricing. Proveriti /, /products#gbs, /projects i /contact?product=gbs na telefonu i desktopu bez slanja produkcionih zahteva za predračun.
