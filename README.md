# PhoneBox

Magazin online de telefoane și accesorii, făcut ca proiect universitar.
Interfața e în **română, engleză și rusă**, iar prețurile sunt în lei (MDL).

![Pagina principală](docs/screenshots/acasa.jpg)

## Ce știe să facă

- **Catalog** cu căutare, filtre (categorie, brand, preț, memorie, culoare, model compatibil, stoc, reduceri) și sortare. Filtrele se păstrează în URL.
- **Pagina produsului**: specificații, accesorii compatibile și produse similare.
- **Favorite** pentru utilizatorii logați.
- **Coș** pentru vizitatori și utilizatori. Livrarea e gratuită de la 1 000 lei, altfel costă 50 lei.
- **Checkout** cu plata la livrare (numerar sau card). Stocul scade la plasarea comenzii.
- **Comenzile mele**: istoricul comenzilor, cu statusul fiecăreia.
- **Cont**:
    - înregistrare și login cu **cod pe email (2FA)**;
    - limită de încercări la login;
    - profil cu notificări pe email (prin PHPMailer și Gmail).
- **Panou de admin**: dashboard, comenzi cu schimbarea statusului, utilizatori cu comenzile lor, produse (cu poze și specificații), categorii, branduri și modele.
- **Pagini informative**: Despre noi (cu hartă) și Politica de confidențialitate.
- **Cookies cu acord**: alegerea se ține minte și se poate schimba oricând din butonul din colț.
- **Funcționează și offline** (service worker, doar cu acordul utilizatorului), are temă luminoasă și întunecată, iar pe telefon are pull-to-refresh.

## Tehnologii

| Parte          | Ce folosim                                                                                                      |
| -------------- | --------------------------------------------------------------------------------------------------------------- |
| Backend        | Laravel 13 (PHP 8.3+), MySQL 8.4 în Docker                                                                      |
| Frontend       | Vue 3 (`<script setup lang="ts">`) prin Inertia, Tailwind CSS v4                                                |
| Teste          | Pest (pe SQLite în memorie, nu ating baza de date reală)                                                        |
| Email          | PHPMailer 7.5 prin SMTP Gmail                                                                                   |
| Biblioteci Vue | Embla Carousel (slider-e), @vueform/slider (filtrul de preț), Leaflet + OpenStreetMap (harta), Lucide (iconițe) |

## Pornire cu Docker (recomandat)

Ai nevoie doar de **Docker Desktop**. Nu trebuie instalate PHP, Composer sau Node.js.

```powershell
docker compose up -d --build
```

Prima pornire durează câteva minute, pentru că imaginea se construiește de la zero. Apoi deschide <http://localhost:8080>.

Ce pornește:

| Container       | Ce face                                                                          |
| --------------- | -------------------------------------------------------------------------------- |
| `magazin-app`   | Laravel + interfața Vue (deja construită), servite de Apache, pe portul **8080** |
| `magazin-mysql` | MySQL 8.4, pe portul **3306**                                                    |

La fiecare pornire, `docker/entrypoint.sh`:

1. pune cheia aplicației, dacă lipsește din `.env`;
2. rulează migrările;
3. adaugă datele de test, doar dacă baza de date e goală;
4. copiază pozele produselor și leagă `public/storage`.

Datele rămân în volumele `mysql-data` și `app-storage`, chiar dacă oprești sau recreezi containerele.

Imaginea se construiește în 3 etape, ca să rămână mică:

1. **base**: PHP 8.4, Apache și extensiile necesare;
2. **build**: `composer install`, apoi `npm ci` și `npm run build` (aici e nevoie și de Node.js);
3. **app**: doar codul și interfața construită, fără Node.js și `node_modules`.

Comenzi utile:

```powershell
docker compose ps                              # ce containere rulează
docker compose logs -f app                     # jurnalul aplicației
docker compose exec app php artisan test       # testele, în container (pe SQLite, nu ating MySQL)
docker compose exec app php artisan migrate:fresh --seed   # baza de date de la zero
docker compose down                            # oprește (datele rămân)
```

Dacă există un fișier `.env`, containerul îi ia setările, de exemplu Gmail-ul. Adresa bazei de date e înlocuită automat cu `mysql`, numele containerului din rețeaua Docker.

## Instalare fără Docker pentru aplicație (pentru dezvoltare)

Așa lucrezi la cod cu reîncărcare automată. MySQL rulează tot în Docker.

Ai nevoie de: **PHP 8.3+**, **Composer**, **Node.js 20+** și **Docker Desktop**.

```powershell
# 1. dependențele
composer install
npm install

# 2. configurarea (.env) și cheia aplicației
copy .env.example .env
php artisan key:generate

# 3. doar baza de date MySQL în Docker
docker compose up -d mysql

# 4. tabelele, conturile de test și cele 45 de produse cu poze
php artisan migrate --seed
php artisan storage:link

# 5. interfața
npm run build
php artisan serve
```

Apoi deschide <http://localhost:8000>. În timp ce lucrezi la cod, `composer dev` pornește deodată serverul și Vite, care reîncarcă pagina la fiecare modificare.

> Dacă vrei să o iei de la zero: `php artisan migrate:fresh --seed` șterge tot și repune datele de test.
>
> Dacă pagina apare albă după ce ai oprit `npm run dev`, șterge fișierul `public/hot`. Fără el, Laravel folosește din nou fișierele din `npm run build`.

## Conturi de test

| Rol           | Email               | Parolă     |
| ------------- | ------------------- | ---------- |
| Administrator | `admin@magazin.md`  | `password` |
| Client        | `client@magazin.md` | `password` |

La login se cere și un **cod de 6 cifre trimis pe email**. Cât timp Gmail nu e configurat (vezi mai jos), emailurile nu pleacă, ci se scriu în `storage/logs/laravel.log`: codul îl iei de acolo. În Docker, îl vezi cu `docker compose exec app tail -n 40 storage/logs/laravel.log`.

Panoul de admin e la `/admin` (de exemplu <http://localhost:8080/admin> în Docker). Pentru oricine nu e admin, adresa răspunde cu **404** (nu 403), ca să nu se afle că există.

## Emailuri prin Gmail (opțional)

Magazinul trimite emailuri pentru codul de login, confirmarea comenzii și fiecare schimbare de status.

1. În contul Google: **Securitate → Verificare în doi pași** (trebuie activată) → **Parole de aplicații**. Creează o parolă nouă pentru „PhoneBox”.
2. Scrie în `.env` adresa de Gmail și parola de aplicație:

    ```dotenv
    PHPMAILER_USERNAME=adresa-ta@gmail.com
    PHPMAILER_PASSWORD=parola-de-aplicatie-de-16-litere
    ```

3. Rulează `php artisan config:clear`. Din **Profilul meu → Notificări** poți trimite un email de test.

Parola de aplicație nu e parola contului Google și nu se pune niciodată în git: fișierul `.env` e în `.gitignore`.

## Limbi

Limba se alege din meniul de sus (sau din footer). Prima dată se folosește limba browserului; după aceea, alegerea se ține minte în sesiune, într-un cookie și în contul utilizatorului.

- **Textele din Vue** se scriu în română, prin `$t('Text')`; traducerile sunt în `resources/js/i18n/en.ts` și `ru.ts`.
- **Textele de pe server** (mesaje, validare, emailuri) trec prin `__('Text')`; traducerile sunt în `lang/en.json`, `lang/ru.json` și `lang/ru/*.php`.
- **Emailurile** pleacă în limba celui care le primește.

## Teste și verificări

```powershell
php artisan test      # 102 teste Pest
npm run check         # formatare și lint pentru Vue/TypeScript
npx vue-tsc --noEmit  # verificarea tipurilor TypeScript
vendor/bin/pint       # formatarea codului PHP
```

Fluxurile de la final, verificate și în browser:

1. Filtrul _Apple, sub 5 000 lei_ arată doar produsele potrivite, iar URL-ul păstrează filtrele.
2. Inima apăsată fără cont trimite la login; după login, produsul apare în „Favorite”.
3. Coșul calculează corect totalul și livrarea (50 lei sub 1 000 lei, gratuită peste).
4. La checkout, câmpurile goale dau erori. Cu date valide se creează comanda, stocul scade și coșul se golește.
5. Adminul pune statusul „Expediată”, iar clientul vede statusul nou în „Comenzile mele”.
6. Un client care intră pe `/admin` primește 404.

## Securitate, pe scurt

- **Fără SQL injection**: doar Eloquent și query builder cu parametri; la căutare, caracterele `%` și `_` sunt escapate.
- **Comenzile**: fiecare utilizator le vede doar pe ale lui (policy; comanda altcuiva dă 404).
- **Date trimise și primite**: la înregistrare și în profil se acceptă doar câmpurile permise (nu se poate trimite `is_admin`). Spre browser pleacă doar datele afișate ale utilizatorului.
- **Text, nu cod**: ce scrie utilizatorul se afișează mereu ca text (Vue escapează, fără `v-html`), deci un `<script>` rămâne text.
- **Login**: cod pe email (hash, 10 minute, 5 încercări) și limită de 5 încercări pe minut.
- **Alte protecții**: token CSRF pe formulare, antete de securitate (de exemplu `X-Frame-Options`, `Referrer-Policy`) și `noindex` pe paginile de admin.

## Structura, pe scurt

```text
app/Http/Controllers      controllere pentru magazin, cont și admin (Admin/)
app/Services              CartService (coșul), Mailer (PHPMailer), TwoFactor (codul de login)
app/Policies              cine are voie să vadă o comandă
resources/js/pages        paginile Vue (Inertia)
resources/js/components   componente: shop/ (magazin) și admin/
resources/js/i18n         traducerile interfeței
database/seeders          datele de test și pozele produselor
lib/phpmailer             PHPMailer (vezi mai jos de ce e aici)
Dockerfile, docker/       imaginea aplicației și scriptul ei de pornire
tests/Feature             testele Pest
```

**De ce e PHPMailer în `lib/`:** Composer 2.10.2 are o eroare pe Windows care oprea instalarea pachetelor. De aceea, codul oficial PHPMailer 7.5.0 (cu licența lui, LGPL 2.1) e copiat în `lib/phpmailer` și încărcat prin `autoload` din `composer.json`. Funcționează exact ca pachetul instalat normal.

## Capturi de ecran

| Catalog cu filtre                        | Pagina produsului                          |
| ---------------------------------------- | ------------------------------------------ |
| ![Catalog](docs/screenshots/catalog.jpg) | ![Produs](docs/screenshots/produs.jpg)     |
| **Coș**                                  | **Checkout cu erori de validare**          |
| ![Coș](docs/screenshots/cos.jpg)         | ![Checkout](docs/screenshots/checkout.jpg) |
| **Panoul de admin**                      |                                            |
| ![Admin](docs/screenshots/admin.jpg)     |                                            |

## Surse și licențe

- **Pozele produselor** sunt de pe [Pexels](https://www.pexels.com), sub [licența Pexels](https://www.pexels.com/license/) (folosire gratuită, fără atribuire obligatorie; le menționăm totuși mai jos). Lista e și în `database/seeders/images/sources.json`.
- **Harta**: © contributorii [OpenStreetMap](https://www.openstreetmap.org/copyright), afișată cu Leaflet.
- **PHPMailer**: LGPL 2.1 (`lib/phpmailer/LICENSE`).
- **Iconițe**: [Lucide](https://lucide.dev) (licență ISC).
- **Datele de contact** din footer și de pe pagina Despre noi sunt **demonstrative**, nu ale unui magazin real.

<details>
<summary>Sursele pozelor (45)</summary>

| Produs                                    | Poza pe Pexels                                                      |
| ----------------------------------------- | ------------------------------------------------------------------- |
| `iphone-16-pro-256-gb-titan-natural`      | [pexels.com/photo/34018284](https://www.pexels.com/photo/34018284/) |
| `iphone-16-128-gb-negru`                  | [pexels.com/photo/7981660](https://www.pexels.com/photo/7981660/)   |
| `iphone-16-256-gb-albastru`               | [pexels.com/photo/12741171](https://www.pexels.com/photo/12741171/) |
| `iphone-15-128-gb-roz`                    | [pexels.com/photo/32858913](https://www.pexels.com/photo/32858913/) |
| `iphone-15-pro-256-gb-albastru`           | [pexels.com/photo/16004744](https://www.pexels.com/photo/16004744/) |
| `galaxy-s24-ultra-512-gb-gri`             | [pexels.com/photo/30466736](https://www.pexels.com/photo/30466736/) |
| `galaxy-s24-256-gb-negru`                 | [pexels.com/photo/30466739](https://www.pexels.com/photo/30466739/) |
| `galaxy-a55-128-gb-albastru`              | [pexels.com/photo/47261](https://www.pexels.com/photo/47261/)       |
| `galaxy-a55-256-gb-mov`                   | [pexels.com/photo/30466740](https://www.pexels.com/photo/30466740/) |
| `redmi-note-13-pro-256-gb-negru`          | [pexels.com/photo/28381528](https://www.pexels.com/photo/28381528/) |
| `redmi-note-13-128-gb-verde`              | [pexels.com/photo/12563780](https://www.pexels.com/photo/12563780/) |
| `xiaomi-14t-512-gb-gri`                   | [pexels.com/photo/32171260](https://www.pexels.com/photo/32171260/) |
| `pixel-9-128-gb-negru`                    | [pexels.com/photo/32218867](https://www.pexels.com/photo/32218867/) |
| `pixel-8-128-gb-verde`                    | [pexels.com/photo/18831091](https://www.pexels.com/photo/18831091/) |
| `pixel-9-pro-256-gb-alb`                  | [pexels.com/photo/16149968](https://www.pexels.com/photo/16149968/) |
| `husa-silicon-magsafe-iphone-15-albastra` | [pexels.com/photo/8473458](https://www.pexels.com/photo/8473458/)   |
| `husa-silicon-magsafe-iphone-16-neagra`   | [pexels.com/photo/13706809](https://www.pexels.com/photo/13706809/) |
| `husa-transparenta-magsafe-iphone-16-pro` | [pexels.com/photo/41075746](https://www.pexels.com/photo/41075746/) |
| `husa-silicone-case-galaxy-s24-mov`       | [pexels.com/photo/1670768](https://www.pexels.com/photo/1670768/)   |
| `husa-smart-view-galaxy-s24-ultra-neagra` | [pexels.com/photo/18221360](https://www.pexels.com/photo/18221360/) |
| `husa-clear-case-galaxy-a55`              | [pexels.com/photo/19784109](https://www.pexels.com/photo/19784109/) |
| `husa-silicon-redmi-note-13-pro-neagra`   | [pexels.com/photo/19557532](https://www.pexels.com/photo/19557532/) |
| `husa-pixel-9-gri`                        | [pexels.com/photo/374140](https://www.pexels.com/photo/374140/)     |
| `folie-sticla-iphone-15-15-pro`           | [pexels.com/photo/7742506](https://www.pexels.com/photo/7742506/)   |
| `folie-sticla-iphone-16-16-pro`           | [pexels.com/photo/37539117](https://www.pexels.com/photo/37539117/) |
| `folie-protectie-galaxy-s24-ultra`        | [pexels.com/photo/13570140](https://www.pexels.com/photo/13570140/) |
| `folie-sticla-galaxy-a55`                 | [pexels.com/photo/33039024](https://www.pexels.com/photo/33039024/) |
| `folie-sticla-redmi-note-13-13-pro`       | [pexels.com/photo/8947766](https://www.pexels.com/photo/8947766/)   |
| `incarcator-apple-usb-c-20-w`             | [pexels.com/photo/845239](https://www.pexels.com/photo/845239/)     |
| `incarcator-magsafe-1-m`                  | [pexels.com/photo/5961044](https://www.pexels.com/photo/5961044/)   |
| `incarcator-samsung-super-fast-45-w`      | [pexels.com/photo/4865059](https://www.pexels.com/photo/4865059/)   |
| `anker-nano-30-w`                         | [pexels.com/photo/35921904](https://www.pexels.com/photo/35921904/) |
| `anker-prime-100-w-gan-3-porturi`         | [pexels.com/photo/29356607](https://www.pexels.com/photo/29356607/) |
| `cablu-anker-usb-c-la-usb-c-1-m`          | [pexels.com/photo/3921713](https://www.pexels.com/photo/3921713/)   |
| `cablu-baseus-usb-c-100-w-2-m`            | [pexels.com/photo/36100789](https://www.pexels.com/photo/36100789/) |
| `power-bank-anker-magsafe-10-000-mah`     | [pexels.com/photo/10104285](https://www.pexels.com/photo/10104285/) |
| `power-bank-xiaomi-20-000-mah-225-w`      | [pexels.com/photo/6296911](https://www.pexels.com/photo/6296911/)   |
| `power-bank-baseus-20-000-mah-65-w`       | [pexels.com/photo/3921695](https://www.pexels.com/photo/3921695/)   |
| `airpods-pro-2-usb-c`                     | [pexels.com/photo/3921846](https://www.pexels.com/photo/3921846/)   |
| `airpods-4`                               | [pexels.com/photo/4812956](https://www.pexels.com/photo/4812956/)   |
| `galaxy-buds3-pro`                        | [pexels.com/photo/33298188](https://www.pexels.com/photo/33298188/) |
| `galaxy-buds-fe`                          | [pexels.com/photo/3585797](https://www.pexels.com/photo/3585797/)   |
| `redmi-buds-6-pro`                        | [pexels.com/photo/8858287](https://www.pexels.com/photo/8858287/)   |
| `soundcore-liberty-4-nc`                  | [pexels.com/photo/16240420](https://www.pexels.com/photo/16240420/) |
| `pixel-buds-pro-2`                        | [pexels.com/photo/10885667](https://www.pexels.com/photo/10885667/) |

</details>
