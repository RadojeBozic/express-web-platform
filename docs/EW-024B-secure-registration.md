# EW-024B — Secure Public Registration and Role Assignment

Datum: 13.12.2026. Grana: `codex/EW-024-web-packages-invoices`.
Zatečene EW-024 i EW-024A izmene su sačuvane. Nije bilo commita, pusha, mergea, produkcijskih migracija, poziva produkciji ili deploya.

## Uzrok i postojeća arhitektura

Postoje dva javna registraciona endpointa:

- `POST /api/register`: `Api/AuthController::register`, API odgovor 201 sa korisnikom i Sanctum tokenom. Validacija je dozvoljavala klijentski `role=superadmin`, a posebna email adresa je i bez role dobijala superadmin. To je omogućavalo javnu eskalaciju privilegija.
- `POST /register`: `Auth/SpaAuthController::register`, WEB/session tok koji koristi Signup.vue. Kreirao je korisnika bez eksplicitne role, oslanjajući se na bazu; zadržava se odgovor 204, Registered događaj, login i regeneracija sesije.
- Legitimna obična uloga je **`user`**. Definisana je kao DB default u postojećoj migraciji `2025_06_29_061507_add_details_to_users_table.php`, kao i u postojećem poslovnom/UI toku. Postojeće privilegovane uloge su `admin` i `superadmin`; nova uloga nije uvedena.
- User model je ranije imao `role` u `$fillable`.
- Administratorski `/api/users` GET, PATCH role i DELETE bili su unutar `auth:sanctum`, ali bez serverske provere administratorske uloge. Običan prijavljen korisnik je zato mogao zaobići frontend i pokušati direktnu dodelu admin uloge. I taj put eskalacije je zatvoren.
- Signup.vue već šalje eksplicitno name/email/password/password_confirmation/referrer bez role. Profil i dashboard čitaju serversku ulogu; frontend ne dobija novu odgovornost za autorizaciju.

## Implementirana politika

1. Backend u oba javna registraciona toka eksplicitno postavlja `User::DEFAULT_ROLE`, vrednosti `user`. Ne postoji posebna email adresa sa privilegijama.
2. Zajednički `PublicRegistrationRequest` validira dozvoljena polja. Zadržani su postojeći name/referrer limiti po endpointu, obavezni email/lozinka i API message. Ako je potvrda lozinke poslata, mora odgovarati lozinci. Password confirmation se ne upisuje u model.
3. Poznata polja za uloge, privilegije, administrativni status, verifikaciju i identitet vraćaju 422 kada su prisutna, uključujući null ili niz: role/roles/role_id/role_ids, is_admin/is_superadmin i camelCase varijante, admin/superadmin, permissions/permission_ids/privileges/abilities, email_verified_at/verified_at/verified/is_verified, is_active/status, id/user_id/remember_token.
4. Polje `role=user` koje pošalje klijent takođe se odbija: ulogu određuje isključivo server. Ostala nepoznata polja nisu u validiranoj listi i ne prenose se u model; ugnježdeni objekti ne mogu proširiti dozvoljena polja.
5. Kontroleri koriste samo validirane podatke i eksplicitnu listu atributa za kreiranje naloga. Hash lozinke i postojeći API/token odnosno WEB/session odgovori su sačuvani.
6. User model ima podrazumevani atribut role=user i konstantu DEFAULT_ROLE; role je uklonjen iz `$fillable`. Masovna dodela zato ne može podići niti spustiti ulogu, niti upisati verifikacione/admin atribute. Serverski autorizovani tok ulogu postavlja eksplicitno.
7. Gate `manage-users` dozvoljava administraciju samo postojećim `admin` i `superadmin` korisnicima. UserController autorizuje GET/PATCH/DELETE pre pristupa ciljanom korisniku. Gost dobija 401, običan korisnik 403.
8. Zadržana je postojeća poslovna politika administratora: admin/superadmin mogu menjati user/admin uloge ostalim korisnicima. Endpoint ne dozvoljava dodelu superadmin vrednosti i ne dozvoljava promenu ili brisanje superadmin naloga. Kreiranje superadmin naloga nije uvedeno.
9. Poruka za zabranjene registracione atribute dostupna je u SR/EN/DE Laravel prevodima. Postojeći frontend dizajn, prevodi i validacija ostali su neizmenjeni.

## Promenjeni fajlovi u EW-024B

| Fajl | Promena |
| --- | --- |
| `app/Http/Requests/PublicRegistrationRequest.php` | Nova zajednička validacija i zaštita privilegovanih atributa. |
| `app/Http/Controllers/Api/AuthController.php` | Validirani podaci i server-side user, uklonjena role/email eskalacija. |
| `app/Http/Controllers/Auth/SpaAuthController.php` | Ista politika javne registracije, postojeći WEB auth tok sačuvan. |
| `app/Models/User.php` | Default user, konstanta i uklanjanje role iz mass assignment-a. |
| `app/Providers/AuthServiceProvider.php` | Gate za postojeće administratorske uloge. |
| `app/Http/Controllers/Api/UserController.php` | Serverska autorizacija svih korisničkih admin operacija i upotreba validirane role. |
| `lang/sr/registration.php`, `lang/en/registration.php`, `lang/de/registration.php` | Razumljiva prevedena poruka. |
| `tests/Feature/SecureRegistrationTest.php` | 23 nova izolovana regresiona slučaja. |
| `docs/EW-024B-secure-registration.md` | Ovaj izveštaj i završni Git status. |

## Provere i kompatibilnost

**`php artisan test`: 66 passed, 935 assertions.** Prethodnih 43 testa/668 provera ostaje uspešno; EW-024B dodaje 23 slučaja/267 provera.

Novi testovi koriste SQLite `:memory:` i stvarne postojeće users migracije, uz test token tabelu, fake mail i zabranu spoljnih HTTP zahteva. Svi admin/superadmin fixture-i postoje samo u memorijskoj test bazi; stvarni administratorski nalozi nisu kreirani.

Pokriveno je:

- uspešno API i WEB registrovanje sa role=user, hash-om lozinke i neizmenjenim email_verified_at;
- API Sanctum token i /api/user, WEB login/sesija i Registered događaj;
- novoregistrovani korisnik ne može listati administraciju niti sam sebi promeniti ulogu;
- role=admin/superadmin/user/null/array odbija se u oba registraciona toka, bez kreiranja naloga ili tokena;
- odbijanje svih navedenih administrativnih/verifikacionih atributa i isključenje ugnježdenih/nepoznatih atributa;
- SR/EN/DE poruke, neispravna polja, potvrda lozinke i duplikat email-a;
- prethodna posebna email adresa u oba toka uvek dobija user;
- stvarni DB default je user; model ne dozvoljava masovnu izmenu uloge ili verifikacije;
- postojeći user/admin/superadmin mogu da se prijave kroz API i WEB bez promene role ili password hash-a;
- gost i običan korisnik ne mogu GET/PATCH/DELETE operacije administracije;
- admin i superadmin mogu legitimno promeniti user/admin ulogu i obrisati običan nalog, uz očuvanje superadmin zaštite;
- prethodni suite pokriva kontakt/newsletter, Stripe izolaciju, web/softverske predračune, cenovne snapshot-e, PDF, administrativne statuse i SR/EN/DE dokumente.

Ponovljen je isti izolovani PoC korišćen u EW-024A: ranije 201/superadmin, sada **422, bez dodeljene uloge i bez naloga**. Nije prikazana ili dokumentovana vrednost tokena.

Frontend forma, korisnički/administratorski dashboard, profil, korpa i checkout nisu menjani. User model zadržava ostala postojeća fillable polja, Sanctum trait, hash cast i skrivena polja. Postojeći Registered događaj je sačuvan; verifikacija email-a nije dodata niti isključena (User kao i ranije ne implementira MustVerifyEmail).

**Nema migracije.** Ne postoji SQL update postojećih naloga, promena njihovih lozinki, role ili tokena. Promena model default-a odnosi se na nov model, ne prepisuje učitanu baznu ulogu. Test podaci nisu upisivani u aplikacionu bazu.

## Produkcijski build i očuvanje izmena

Frontend fajlovi nisu menjani, pa produkcijski build nije ponavljan i novi međubuild artefakti nisu nastali. Automatska kontrola `node frontend/scripts/check-production-build.mjs` ponovo prolazi.

SHA-256 početni snimak svih 2.308 tracked/untracked projektnih fajlova potvrđuje da je u EW-024B izmenjeno samo pet navedenih prethodno postojećih PHP fajlova; svi zatečeni EW-024/EW-024A fajlovi izvan tog skupa ostali su identični. Novi request, prevodi, test i dokumentacija su dodatni fajlovi.

Svih 176 `frontend/dist` fajlova i njihovih public kopija ostalo je identično uspešnom EW-024A buildu. Entry ostaje `/assets/index-CAkKRVMU.js`, CSS `/assets/index-4J6sQb6Q.css`. Svih 1.604 tracked asseta, index.php, .htaccess i ostali korisnički resursi su sačuvani. Nije bilo brisanja public fajlova u ovom zadatku.

`git diff --check`: PASS. Sve izmene su lokalne, unstaged.

## Preostali rizici i ovlašćena provera produkcije

Ova lokalna ispravka zatvara dva potvrđena puta eskalacije; ne dokazuje da stari problem na produkciji nikad nije zloupotrebljen. Produkcija nije kontaktirana i nijedan postojeći nalog nije pregledan ili menjan.

Ovlašćeni administrator treba da, po kontrolisanoj proceduri:

1. Sačuva ograničeno dostupnu evidenciju postojećih admin/superadmin naloga, njihovog vremena nastanka i legitimnog izvora dodele uloge; uporedi je sa odobrenim administratorima. Ne objavljivati lične podatke ili tokene u ovom dokumentu.
2. Pregleda raspoložive registracione i role-change logove i pristupe administratorskim endpointima. Posebno proveriti naloge nastale preko ranije posebne email grane i privilegovane uloge bez dokaza odobrenja. Nepostojanje loga nije dokaz da zloupotrebe nije bilo.
3. Ako pronađe neovlašćene naloge ili sumnjive pristupe, sprovede odobren incidentni postupak, uključujući odluke o ulogama, sesijama i Sanctum tokenima. EW-024B ih ne resetuje automatski.
4. Potvrdi da legitimni administratori mogu pristupiti admin dashboardu i ovlašćenim user/admin operacijama, a običan nalog dobija 403.

Nasleđeni javni PDF pristup po numeričkom ID-u ostaje zaseban rizik/politika iz ranijih izveštaja; nije proširen ovim zadatkom. Ovaj rad nije opšti bezbednosni audit cele platforme.

## Preporučeni deploy i GO/NO-GO

**GO za kontrolisani deploy ove sigurnosne ispravke**, nakon pregleda lokalnog diff-a i u okviru ovlašćenog release postupka. Raniji EW-024A registracioni P0 blocker je lokalno ispravljen i pokriven testovima. To nije potvrda integriteta postojećih produkcijskih privilegovanih naloga.

1. Obuhvatiti sve povezane EW-024/EW-024A/EW-024B source, backend, config, prevode, testove i već pripremljeni public build u kasnijem odobrenom release-u; sada nema commita/pusha/mergea.
2. Pratiti postojeći Git/Cloudways postupak i napraviti propisanu rezervnu kopiju. Nema nove EW-024B migracije. Ne pokretati naslepo ranije pending migracije.
3. Obnoviti Composer autoload i primeniti postojeći postupak za config/route/view i PHP OPcache, tako da novi request, Gate i kontroleri stvarno budu učitani. Produkcija mora imati ispravno production okruženje; Stripe zabrana iz EW-024A ostaje.
4. U kontrolisanom okruženju proveriti običnu registraciju/prijavu i odbijanje privilegovanih atributa, plus admin/ordinary autorizaciju. Za produkcijski smoke koristiti unapred odobrene test naloge i podatke; ne praviti nove admin naloge javnom registracijom.
5. Ovlašćenu proveru postojećih privilegovanih naloga sprovesti pre ukidanja incidentnih ograničenja javnog pristupa. Ako se utvrdi kompromitacija, **NO-GO za normalan rad** dok se incident ne obradi; samo objavljivanje ovog patch-a nije sanacija već kompromitovanih naloga.
6. Rollback ne sme ponovo izložiti ranjivi javni register ili nezaštićenu dodelu uloga. Ako rollback zahteva stari auth kod, zadržati kontrolisano ograničenje ugroženih endpointa do nove ispravke.

## Završni Git status

```text
 M app/Http/Controllers/Api/AuthController.php
 M app/Http/Controllers/Api/StripeController.php
 M app/Http/Controllers/Api/UserController.php
 M app/Http/Controllers/Auth/SpaAuthController.php
 M app/Models/InvoiceRequest.php
 M app/Models/User.php
 M app/Providers/AuthServiceProvider.php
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
?? app/Http/Requests/PublicRegistrationRequest.php
?? config/web_packages.php
?? docs/EW-024-web-packages-invoices.md
?? docs/EW-024A-production-api-configuration.md
?? docs/EW-024B-secure-registration.md
?? frontend/scripts/
?? frontend/src/partials/WebPackageDialog.vue
?? frontend/src/utils/stripeTesting.js
?? lang/de/registration.php
?? lang/de/web_packages.php
?? lang/en/registration.php
?? lang/en/web_packages.php
?? lang/sr/registration.php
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
?? tests/Feature/SecureRegistrationTest.php
?? tests/Feature/WebPackagesTest.php
```
