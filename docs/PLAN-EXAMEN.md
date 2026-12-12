# Plan de învățare pentru examen: PhoneBox

Planul te ajută să poți **povesti proiectul de la cap la coadă** și să răspunzi la întrebări despre orice parte a lui.
Pentru fiecare temă afli: **ce trebuie să știi**, **unde e în cod** (deschide fișierul în timp ce citești) și **cum o spui**.
>
> Harta completă a fișierelor (fiecare fișier, ce face și cum se leagă) e în [HARTA-PROIECTULUI.md](HARTA-PROIECTULUI.md).

> Metoda: citești o secțiune, deschizi fișierele din ea, apoi o povestești **cu voce tare, fără să te uiți**.
> Ce nu poți explica în cuvintele tale, mai citești o dată. La final răspunzi la întrebările din secțiunea 11.

---

## 0. Calendar (7 zile, câte 1–2 ore pe zi)

| Ziua | Ce înveți                                                  | Secțiunile |
| ---- | ---------------------------------------------------------- | ---------- |
| 1    | Prezentarea de 1 minut, tehnologiile, cum circulă o cerere | 1, 2       |
| 2    | Baza de date: tabele, relații, de ce așa                   | 3          |
| 3    | Catalog, favorite, coș                                     | 4.1 – 4.3  |
| 4    | Checkout, statusurile comenzii, panoul de admin            | 4.4 – 4.6  |
| 5    | Login cu 2FA, securitate, emailuri                         | 5          |
| 6    | Frontend (Vue, Inertia, UX), limbi, Docker, teste          | 6 – 9      |
| 7    | Repetiție: demo-ul de 5 minute și toate întrebările        | 10, 11, 12 |

---

## 1. Prezentarea de 1 minut (învaț-o aproape pe de rost)

> „PhoneBox e un magazin online de telefoane și accesorii, făcut cu **Laravel 13** pe server și **Vue 3** în browser, legate prin **Inertia**.
> Datele sunt într-o bază **MySQL**, iar tot proiectul rulează în **Docker**.
>
> Clientul caută și filtrează produse, le salvează la favorite, le pune în coș și plasează o comandă cu **plata la livrare**. Statusul comenzii îl urmărește în cont și pe email.
> La fiecare accesoriu scrie cu ce modele de telefon e compatibil.
>
> Adminul are un panou în care gestionează produsele, categoriile, brandurile și modelele, vede utilizatorii și comenzile lor și schimbă statusul comenzilor.
>
> Am pus accent pe **securitate**: login în doi pași cu cod pe email, limită de încercări, protecție la SQL injection și XSS, iar fiecare client își vede doar comenzile lui.
> Site-ul e în **trei limbi** (română, engleză, rusă), merge și **offline** și are **102 teste automate**."

---

## 2. Arhitectura: ce se întâmplă când deschizi o pagină

### Ce trebuie să știi

```text
Browser (Vue)  ──cerere──▶  Laravel: rută → middleware → controller → model (Eloquent) → MySQL
       ▲                                         │
       └──── Inertia: numele paginii Vue + datele (JSON) ◀──┘
```

1. **Ruta** (`routes/web.php`) leagă adresa de un controller. De exemplu, `GET /produse` → `ProductController@index`.
2. **Middleware-urile** rulează înaintea controllerului:
    - `SetLocale` alege limba;
    - `HandleInertiaRequests` adaugă datele comune (utilizatorul logat, numărul din coș, limba, mesajele flash);
    - `EnsureUserIsAdmin` păzește `/admin`;
    - `SecurityHeaders` pune antetele de securitate.
3. **Controllerul** citește datele prin **modele Eloquent** (clase PHP legate de tabele) și răspunde cu `Inertia::render('Products/Index', [...date...])`.
4. **Inertia** trimite numele paginii Vue și datele ca JSON. Vue afișează pagina, **fără reîncărcarea completă a paginii**, ca într-o aplicație SPA.

### De ce Inertia?

Fără Inertia ar fi trebuit scris un API REST separat, plus router și autentificare și în Vue.
Cu Inertia, rutele, validarea și autentificarea rămân în Laravel, iar Vue se ocupă doar de afișare: **un singur proiect, mai puțin cod**.

### Unde e în cod

- `routes/web.php`: toate cele 53 de rute.
- `bootstrap/app.php`: ordinea middleware-urilor și paginile de eroare (403/404/419/429/500).
- `app/Http/Middleware/HandleInertiaRequests.php`: datele trimise pe fiecare pagină.
- `resources/js/app.ts`: pornirea aplicației Vue.

### Termeni pe care trebuie să-i poți defini

**MVC**, **rută**, **controller**, **middleware**, **ORM / Eloquent**, **migrare**, **seeder**, **SPA**, **Inertia**, **componentă Vue**, **props**.

---

## 3. Baza de date

### Tabelele și relațiile

```text
users ──< orders ──< order_items >── products >── categories
  │                                  │   │
  └──< favorites >───────────────────┘   └──> brands ──< device_models
                                     │
                     device_model_product (compatibilitate)
```

| Tabel                  | Ce ține                                                                             | Relații                                               |
| ---------------------- | ----------------------------------------------------------------------------------- | ----------------------------------------------------- |
| `users`                | nume, email, parolă (hash), telefon, `is_admin`, limbă, notificări, câmpurile 2FA   | are multe `orders`; produse favorite prin `favorites` |
| `categories`           | Telefoane, Huse, Încărcătoare, Căști, Folii                                         | are multe `products`                                  |
| `brands`               | Apple, Samsung, Xiaomi, Google, Anker, Baseus                                       | are multe `products` și `device_models`               |
| `products`             | nume, slug, descriere, preț, preț vechi, stoc, culoare, memorie, specificații, poză | aparține de o categorie și de un brand                |
| `device_models`        | modele de telefon (iPhone 16, Galaxy S24…)                                          | aparține de un brand                                  |
| `device_model_product` | **pivot**: ce accesoriu merge cu ce model                                           | many-to-many                                          |
| `favorites`            | **pivot**: user ↔ produs                                                            | many-to-many                                          |
| `orders`               | datele de livrare, plata, subtotal, livrare, total, status                          | aparține de un user                                   |
| `order_items`          | produsele dintr-o comandă: nume, preț, cantitate                                    | aparține de o comandă                                 |

### Decizii pe care trebuie să le poți justifica

- **Prețurile sunt numere întregi în lei** (`unsignedInteger`), nu `float`. Float-urile au erori de rotunjire (0.1 + 0.2 ≠ 0.3), iar la bani nu e voie.
- **`order_items` copiază numele și prețul produsului.** Dacă prețul se schimbă mâine sau produsul e șters, comanda veche trebuie să arate tot ce a plătit clientul. De aceea `product_id` e `nullOnDelete`.
- **`slug`** (de ex. `iphone-16-pro-256-gb-titan-natural`) dă adrese ușor de citit și bune pentru SEO.
- **`specs`** e JSON într-o coloană text: fiecare categorie are alte specificații, deci nu are sens câte o coloană pentru fiecare.
- **Statusul comenzii** e un **enum PHP** (`app/Enums/OrderStatus.php`), nu text liber: valorile posibile sunt fixe și verificate.
- **Chei străine** (`constrained()`) cu `cascadeOnDelete`: baza de date nu permite referințe către rânduri care nu există.

### Unde e în cod

- `database/migrations/`: structura tabelelor, în ordine.
- `app/Models/`: relațiile (`hasMany`, `belongsTo`, `belongsToMany`).
- `database/seeders/`: datele de test (2 conturi, 45 de produse cu poze de pe Pexels).

### Termeni

**cheie primară / străină**, **relație 1–N și N–M**, **tabel pivot**, **migrare**, **seeder**, **factory**, **normalizare**.

---

## 4. Funcționalitățile, pe rând

### 4.1 Catalogul cu filtre

- **Unde e în cod:** `app/Http/Controllers/ProductController.php`, `resources/js/pages/Products/Index.vue`, `components/shop/FiltersSidebar.vue`, `PriceRange.vue`.
- **Cum merge:**
    - Filtrele stau în **URL** (`?brand[]=apple&max=5000&sort=price_asc`), ca să poți trimite cuiva linkul sau să dai refresh fără să le pierzi.
    - `validFilters()` **validează** parametrii; unul greșit (`?sort=abc`) e ignorat, nu dă eroare.
    - Interogarea se construiește pas cu pas, prin Eloquent (`when(...)`).
    - Rezultatele sunt **paginate** (12 pe pagină).
- **Căutarea** folosește `LIKE`, dar caracterele `%` și `_` sunt escapate, ca să fie căutate ca text.
- **Slider-ul de preț** e biblioteca `@vueform/slider`.

### 4.2 Favorite

- **Unde e în cod:** `FavoriteController.php` (`toggle`), `components/shop/FavoriteButton.vue`.
- **Cum merge:**
    - Un vizitator nelogat care apasă inima e trimis la login; după login, se întoarce de unde a plecat.
    - `$user->favorites()->toggle($id)` adaugă produsul dacă lipsește și îl scoate dacă există.
    - **UI optimist**: inima se colorează imediat, înainte să răspundă serverul. Dacă cererea eșuează, revine la cum era.

### 4.3 Coșul

- **Unde e în cod:** `app/Services/CartService.php`, `CartController.php`, `pages/Cart/Index.vue`.
- **Cum merge:**
    - Coșul e ținut în **sesiune** (`[product_id => cantitate]`), deci merge și fără cont și nu umple baza de date cu coșuri abandonate.
    - Cantitatea nu poate depăși stocul.
    - **Livrarea** e gratuită de la 1 000 lei, altfel costă 50 lei. Constantele sunt în `CartService`.
    - Logica stă într-un **serviciu** separat, nu în controller, ca s-o poată folosi și checkout-ul.

### 4.4 Checkout (partea cea mai importantă de explicat)

- **Unde e în cod:** `CheckoutController@store`, `app/Http/Requests/StoreOrderRequest.php`.
- **Pașii:**
    1. **Validarea**: un **Form Request** verifică numele, telefonul (doar cifre, `+`, spații, paranteze, 6–20 caractere, printr-un regex), adresa, orașul și metoda de plată. Dacă ceva lipsește, apar erorile lângă câmpuri.
    2. **Tranzacția**: `DB::transaction(...)` face ca toți pașii să reușească împreună sau să nu se salveze nimic.
    3. **Blocarea**: `Product::lockForUpdate()` blochează rândul produsului până la sfârșitul tranzacției. Doi clienți care cumpără ultima bucată în aceeași secundă nu pot trece amândoi de verificarea stocului.
    4. Se creează `order` și `order_items`, apoi **scade stocul** (`decrement`).
    5. Se **golește coșul** și se trimite **emailul de confirmare**.
- **Cum o spui:** „Comanda e o **operație atomică**. Ori se salvează tot (comanda, produsele, stocul), ori nimic, iar blocarea rândului previne vânzarea aceluiași stoc de două ori.”

### 4.5 Statusurile comenzii

- **Unde e în cod:** `app/Enums/OrderStatus.php`, `Admin/OrderController@update`.
- **Statusurile:** Nouă → Confirmată → Expediată → Livrată; din orice status nefinal se poate trece în Anulată.
- `nextStatuses()` spune ce tranziții sunt permise. De exemplu, o comandă livrată nu mai poate fi schimbată.
- **La anulare, stocul se întoarce** (`increment`).
- La fiecare schimbare, clientul primește un email **în limba lui**.

### 4.6 Panoul de admin

- **Unde e în cod:** `app/Http/Controllers/Admin/*`, `resources/js/pages/Admin/*`, `components/admin/AdminLayout.vue`.
- **Ce conține:**
    - dashboard: comenzile și veniturile de azi, produsele cu stoc mic, ultimele comenzi;
    - CRUD pentru produse (cu poze și specificații), categorii, branduri și modele;
    - lista de utilizatori, cu comenzile fiecăruia;
    - schimbarea statusului comenzilor.
- **Protecția:** middleware-ul `EnsureUserIsAdmin`. Pentru cine nu e admin, adresa dă **404, nu 403**, ca să nu afle că există. Paginile au și `noindex`, ca să nu apară în Google.
- **Validarea produselor:** `app/Http/Requests/Admin/ProductRequest.php` (inclusiv poza: regula `image`, maxim 2 MB).

---

## 5. Autentificare și securitate

Pentru fiecare punct, spune **ce atac oprește** și **cum**.

| Ce                           | Cum e făcut                                                                                                                           | Unde                                                         |
| ---------------------------- | ------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------ |
| **Parole**                   | salvate doar ca **hash** (bcrypt), niciodată în clar                                                                                  | `User` (cast `hashed`)                                       |
| **2FA pe email**             | după parolă primești un cod de 6 cifre: păstrat ca hash, valabil 10 minute, maxim 5 încercări, retrimitere cel mult o dată pe minut   | `app/Services/TwoFactor.php`, `Auth/TwoFactorController.php` |
| **Limită la login**          | maxim 5 încercări pe minut pentru același email + IP (contra ghicirii parolei prin forță brută)                                       | `Auth/LoginController.php`, `RateLimiter`                    |
| **SQL injection**            | doar Eloquent / query builder, cu **parametri legați** (valorile nu se lipesc niciodată în SQL), plus escaparea `%` și `_` la căutare | toate controllerele                                          |
| **XSS**                      | Vue escapează automat textul din `{{ }}`; nu folosim `v-html`, deci un `<script>` scris de utilizator rămâne text                     | toate paginile `.vue`                                        |
| **Mass assignment**          | modelele acceptă doar câmpurile din `#[Fillable]`; `is_admin` nu poate fi trimis din formular                                         | `app/Models/User.php`                                        |
| **Date minime spre browser** | despre utilizator pleacă doar `name`, `email`, `phone`, `is_admin` (fără hash-uri, coduri etc.)                                       | `HandleInertiaRequests.php`                                  |
| **Comenzile altora**         | o **Policy** verifică dacă comanda e a ta; altfel răspunde **404**                                                                    | `app/Policies/OrderPolicy.php`                               |
| **CSRF**                     | fiecare formular trimite un token; cererile false venite de pe alt site sunt respinse (eroarea 419)                                   | automat în Laravel                                           |
| **Antete de securitate**     | `X-Frame-Options: DENY` (contra clickjacking), `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`                      | `SecurityHeaders.php`                                        |
| **Secrete**                  | parola Gmail stă doar în `.env`, care nu intră în git                                                                                 | `.gitignore`                                                 |

**Emailurile** (`app/Services/Mailer.php`) pleacă prin **PHPMailer**, pe SMTP-ul Gmail, cu o „parolă de aplicație”.
Dacă Gmail nu e configurat, mesajele se scriu în `storage/logs/laravel.log`.

**Cum o spui:** „Am aplicat principiul **apărării în adâncime**: mai multe straturi de protecție, astfel încât dacă unul cedează, celelalte tot opresc atacul.”

---

## 6. Frontend și experiența utilizatorului

- **Vue 3 cu `<script setup lang="ts">`**: componente mici și reutilizabile (`components/shop/*`), scrise în TypeScript, care verifică tipurile înainte de rulare.
- **Tailwind CSS v4**: stilul se scrie direct prin clase. Culorile temei sunt variabile CSS în `resources/css/app.css`, așa că tema luminoasă și cea întunecată schimbă doar variabilele.
- **Design**: stil elvețian (minimalist, grilă, tipografie mare), paleta „cerneală + cobalt”, poze reale de pe Pexels, scrollbar personalizat.
- **UX:**
    - **skeleton loading** (forma paginii apare înainte de date);
    - **butoane care arată încărcarea**;
    - **UI optimist** (favorite, coș);
    - **pull-to-refresh** pe telefon;
    - validare la ieșirea din câmp;
    - focus pe prima eroare.
- **Offline**: un **service worker** (`public/sw.js`) salvează paginile vizitate; pornește doar cu acordul utilizatorului.
- **Cookies**: bannerul de la prima vizită (`CookieConsent.vue`) cere acord pe categorii, iar alegerea se ține minte 6 luni. Butonul din colț redeschide setările.
- **Biblioteci**:
    - Embla Carousel (slider-e de produse);
    - @vueform/slider (filtrul de preț);
    - Leaflet + OpenStreetMap (harta de pe Despre noi);
    - Lucide (iconițe).

---

## 7. Limbi (i18n)

- **Textul în română e cheia.** În Vue scrii `$t('Adaugă în coș')`; în engleză și rusă se caută în `resources/js/i18n/en.ts` / `ru.ts`. Dacă traducerea lipsește, rămâne textul în română.
- **Pe server** se folosește `__('...')`, cu traducerile în `lang/en.json` și `lang/ru.json`. Validarea e în `lang/ru/validation.php`.
- **Pluralul**: rusa are 3 forme (1 товар, 2 товара, 5 товаров), alese cu `Intl.PluralRules` în `$tc`.
- **Alegerea limbii** (`SetLocale.php`), în ordine:
    1. limba aleasă în sesiune;
    2. cookie-ul `locale`;
    3. limba din cont;
    4. limba browserului;
    5. româna.
- **Emailurile** pleacă în limba celui care le primește.
- **Prețurile și datele** se formatează după limbă, cu `Intl.NumberFormat`.

---

## 8. Docker

- **`docker-compose.yml`** are 2 servicii:
    - `app`: Laravel + Apache, pe portul 8080;
    - `mysql`: MySQL 8.4.
- `app` pornește doar după ce MySQL e „sănătos” (healthcheck).
- **`Dockerfile`** e în 3 etape (**multi-stage build**):
    1. **base**: PHP 8.4, Apache și extensiile;
    2. **build**: instalează dependențele și construiește interfața cu Node.js;
    3. **app**: păstrează doar rezultatul. Imaginea finală nu conține Node.js și e mai mică.
- **`docker/entrypoint.sh`** rulează la fiecare pornire: cheia aplicației, migrările, datele de test (doar dacă baza e goală), pozele și `storage:link`.
- **Volumele** (`mysql-data`, `app-storage`) păstrează datele când containerul e recreat.
- **Diferența imagine / container**: imaginea e „rețeta” (read-only); containerul e o instanță pornită din ea.
- **De ce Docker**: oricine pornește proiectul cu o singură comandă (`docker compose up -d --build`), cu aceleași versiuni de PHP și MySQL, fără să instaleze nimic altceva.

---

## 9. Testele

- **102 teste Pest** în `tests/Feature`. Rulează pe **SQLite în memorie**, nu pe baza reală (vezi `phpunit.xml`), și durează câteva secunde.
- **Plasă de siguranță**: `tests/TestCase.php` oprește testele dacă nu rulează pe SQLite în memorie. Testele golesc baza de date la fiecare rulare (`RefreshDatabase`), deci nu au voie să ajungă la MySQL-ul cu date. În Docker, `phpunit.xml` forțează SQLite și prin `<server>`, pentru că Laravel citește întâi variabilele containerului.
- **Ce acoperă:**
    - filtrele;
    - favoritele (vizitator → login);
    - coșul;
    - checkout-ul (validare, stoc insuficient, scăderea stocului);
    - comanda altcuiva → 404;
    - `/admin` pentru client → 404;
    - schimbarea statusului;
    - 2FA;
    - XSS;
    - limbile;
    - paginile de eroare.
- **Exemplu de explicat**: în `tests/Feature/CheckoutTest.php`, testul „checkout cu cantitate mai mare decât stocul eșuează”. Pune produsul în coș, scade stocul la 2 (ca și cum altcineva a cumpărat între timp), încearcă să plaseze comanda și verifică trei lucruri: apare eroarea, nu s-a creat nicio comandă și stocul a rămas 2.
- **Alte verificări**:
    - `npm run check` (lint/format pentru TypeScript și Vue);
    - `npx vue-tsc --noEmit` (verificarea tipurilor);
    - `vendor/bin/pint` (stilul codului PHP).

---

## 10. Demo-ul de 5 minute (repetă-l de 2–3 ori)

1. `docker compose up -d` → deschizi <http://localhost:8080>. Arăți ecranul de încărcare și bannerul de cookies.
2. **Catalog**: filtrezi Apple, sub 5 000 lei. Arăți că filtrele au intrat în URL și dai refresh.
3. **Favorite** fără cont → ești trimis la login. Intri cu `client@magazin.md` / `password` și arăți codul 2FA (din log).
4. Pui 2 produse în coș, schimbi cantitatea și arăți pragul de livrare gratuită.
5. **Checkout** gol → erori lângă câmpuri. Apoi îl completezi → comanda e plasată.
6. Te loghezi ca admin și treci comanda în „Expediată”. Clientul vede statusul nou.
7. Schimbi limba în **русский**, apoi arăți tema întunecată și pagina Despre noi cu harta.
8. Încheiere: `docker compose exec app php artisan test` → 102 teste trec.

---

## 11. Întrebări probabile, cu răspunsuri scurte

**Despre proiect în general**

1. _De ce Laravel și Vue?_ Laravel are deja autentificare, validare, ORM, migrări și teste, deci scrii mai puțin cod. Vue face interfața reactivă, iar Inertia le leagă fără un API separat.
2. _Ce face Inertia, concret?_ La prima vizită trimite HTML. La navigările următoare trimite JSON cu numele componentei Vue și datele ei, iar Vue schimbă doar pagina, fără reîncărcare completă.
3. _Ce e MVC în proiectul tău?_ Model: `app/Models`. View: paginile Vue. Controller: `app/Http/Controllers`.
4. _Ce e un middleware? Dă un exemplu._ Cod care rulează înaintea controllerului. De exemplu, `EnsureUserIsAdmin` oprește pe cine nu e admin.

**Baza de date** 5. _De ce prețurile sunt `int`, nu `float`?_ Float-urile pierd precizie, iar la bani o eroare de rotunjire nu e acceptabilă. În lei fără bani, întregii sunt exacți. 6. _Ce e un tabel pivot? Unde ai unul?_ Leagă două tabele many-to-many: `favorites` (user ↔ produs) și `device_model_product` (accesoriu ↔ model de telefon). 7. _De ce copiezi numele și prețul în `order_items`?_ Ca o comandă veche să rămână corectă și după ce produsul se scumpește sau e șters. 8. _Ce e o migrare?_ Un fișier PHP care descrie o modificare a structurii bazei de date. Toată echipa (și Docker-ul) ajunge la aceeași structură cu `php artisan migrate`.

**Logica** 9. _De ce e checkout-ul într-o tranzacție?_ Ca toți pașii (comanda, produsele, stocul) să reușească împreună. Dacă unul eșuează, nu rămâne o comandă pe jumătate salvată. 10. _Ce face `lockForUpdate`?_ Blochează rândul produsului până la finalul tranzacției, ca doi clienți să nu cumpere aceeași ultimă bucată. 11. _Unde ții coșul și de ce?_ În sesiune: merge fără cont și nu ocupă baza de date cu coșuri abandonate. 12. _Cum împiedici schimbarea unei comenzi livrate?_ Enum-ul `OrderStatus` are `nextStatuses()`; serverul refuză orice tranziție care nu e în listă.

**Securitate** 13. _Cum te protejezi de SQL injection?_ Interogările merg prin Eloquent, cu parametri legați: valoarea trimisă de utilizator nu devine niciodată parte din codul SQL. 14. _Cum te protejezi de XSS?_ Vue escapează tot textul afișat și nu folosim `v-html`. Avem și un test care verifică exact asta. 15. _Ce e CSRF și cum îl oprești?_ Un atac în care alt site trimite cereri în numele tău. Laravel cere un token secret la fiecare formular. 16. _Cum funcționează 2FA?_ După parolă se generează un cod de 6 cifre, salvat ca hash și valabil 10 minute, trimis pe email. Sunt permise 5 încercări. 17. _De ce 404 și nu 403 la admin?_ 403 confirmă că pagina există, 404 nu dezvăluie nimic. 18. _Ce e mass assignment?_ Trimiterea unor câmpuri în plus, de exemplu `is_admin=1`. Modelul acceptă doar câmpurile din lista `Fillable`. 19. _Cum sunt salvate parolele?_ Ca hash bcrypt, care nu poate fi transformat înapoi în parolă. La login se compară hash-urile.

**Frontend, limbi, Docker, teste** 20. _Ce e un service worker?_ Un script care rulează în fundal în browser și poate răspunde din cache când nu e internet. 21. _Ce e UI optimist?_ Interfața se actualizează imediat, ca și cum cererea ar fi reușit, și revine la starea anterioară dacă serverul răspunde cu eroare. 22. _Cum ai făcut site-ul în 3 limbi?_ Textul în română e cheia, cu dicționare pentru EN/RU, `$t()` în Vue și `__()` în Laravel. Limba se ține minte în sesiune, cookie și cont. 23. _Ce e Docker? Ce e o imagine, ce e un container?_ Docker rulează aplicații izolate, cu tot ce le trebuie. Imaginea e rețeta; containerul e instanța pornită din ea. 24. _De ce build în mai multe etape?_ Node.js e necesar doar la construirea interfeței, așa că imaginea finală nu-l conține și e mai mică. 25. _Ce testează testele? De ce SQLite?_ Fluxurile principale și regulile de securitate. SQLite în memorie e rapid și nu atinge datele reale.

**Întrebări „capcană”** 26. _Ce ai face altfel / ce ai adăuga?_ Plata online (de ex. Stripe), recenzii, comparare de telefoane, cod de reducere, o coadă de joburi pentru emailuri, ca să nu întârzie răspunsul. 27. _Ce s-ar întâmpla la 10 000 de produse?_ Paginarea și indexurile ajută deja. În plus aș pune cache pe filtre și căutare full-text, de exemplu Meilisearch. 28. _Ce parte ți-a fost cea mai grea?_ Alege una pe care o poți explica bine: checkout-ul cu tranzacție și blocare, 2FA sau traducerea în 3 limbi.

---

## 12. Lista de verificare înainte de examen

Bifează doar ce poți **explica fără să te uiți**:

- [ ] Prezentarea de 1 minut
- [ ] Drumul unei cereri: rută → middleware → controller → model → Inertia → Vue
- [ ] Desenezi tabelele și relațiile pe o foaie
- [ ] De ce prețurile sunt `int` și de ce `order_items` copiază prețul
- [ ] Filtrele în URL și validarea lor
- [ ] Coșul în sesiune și pragul de livrare gratuită
- [ ] Checkout: validare, tranzacție, `lockForUpdate`, scăderea stocului
- [ ] Statusurile și tranzițiile permise; stocul revine la anulare
- [ ] Toate rândurile din tabelul de securitate (secțiunea 5)
- [ ] 2FA, pas cu pas
- [ ] Cum funcționează limbile
- [ ] Docker: servicii, etape, entrypoint, volume
- [ ] Ce testează testele și de ce rulează pe SQLite
- [ ] Demo-ul de 5 minute, fără blocaje
