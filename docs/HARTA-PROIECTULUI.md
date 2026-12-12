# Harta proiectului PhoneBox (full stack, fișier cu fișier)

Pentru fiecare fișier găsești ce face, cum funcționează și cu ce se leagă.
Ordinea urmează drumul unei cereri: **URL → rută → middleware → controller → model / serviciu → bază de date → Inertia → pagina Vue → componente**.

> Cum citești:
> - căile sunt relative la folderul proiectului (`magazin-Vueproject/`);
> - `Controller@metodă` înseamnă metoda din clasa respectivă;
> - „prop” e o valoare trimisă de controller către pagina Vue.

**Cuprins**
1. [Structura folderelor](#1-structura-folderelor)
2. [Patru cereri urmărite de la click la baza de date](#2-patru-cereri-urmărite-de-la-click-la-baza-de-date)
3. [Toate rutele](#3-toate-rutele-routeswebphp)
4. [Backend, fișier cu fișier](#4-backend-fișier-cu-fișier)
5. [Baza de date](#5-baza-de-date)
6. [Frontend, fișier cu fișier](#6-frontend-fișier-cu-fișier)
7. [Fișiere publice, offline și iconițe](#7-fișiere-publice-offline-și-iconițe)
8. [Configurare, Docker și unelte](#8-configurare-docker-și-unelte)
9. [Testele](#9-testele)
10. [Index invers: „unde găsesc…?”](#10-index-invers-unde-găsesc)

---

## 1. Structura folderelor

```text
app/
  Enums/OrderStatus.php          statusurile comenzii și tranzițiile permise
  Http/
    Controllers/                 magazinul (Home, Product, Cart, Checkout, Order, Favorite, Profile, Page, Locale)
      Auth/                      login, înregistrare, codul 2FA
      Admin/                     panoul de administrare
    Middleware/                  SetLocale, HandleInertiaRequests, EnsureUserIsAdmin, SecurityHeaders
    Requests/                    validarea comenzii și a produsului (Form Requests)
  Models/                        User, Product, Category, Brand, DeviceModel, Order, OrderItem
  Policies/OrderPolicy.php       cine are voie să vadă o comandă
  Services/                      CartService (coșul), Mailer (PHPMailer), TwoFactor (codul de login)
bootstrap/app.php                ordinea middleware-urilor și paginile de eroare
config/shop.php, locales.php     datele magazinului și limbile (fișiere adăugate de noi)
database/
  migrations/                    structura tabelelor
  factories/                     date false pentru teste
  seeders/                       datele de test (2 conturi, 45 de produse, poze în seeders/images)
lang/                            traducerile de pe server (en.json, ru.json, ro/*.php, ru/*.php)
lib/phpmailer/                   PHPMailer 7.5 (copiat aici, vezi README)
public/                          index.php, sw.js, offline.html, manifest, iconițe, build/ (Vite)
resources/
  css/app.css                    tema (culori, fonturi), animații, scrollbar, ecranul de încărcare
  js/
    app.ts                       pornirea aplicației Vue + Inertia
    pages/                       câte o pagină Vue pentru fiecare Inertia::render(...)
    components/shop/, admin/     componentele refolosite
    composables/                 stări comune (temă, cookies, navigare, UI optimist, toast)
    lib/                         funcții ajutătoare (prețuri, date, validare)
    i18n/                        traducerile interfeței (index.ts, en.ts, ru.ts)
    types/                       tipurile TypeScript ale datelor
  views/
    app.blade.php                singurul HTML: <head>, ecranul de încărcare, rădăcina Vue
    emails/                      șabloanele emailurilor
routes/web.php                   toate URL-urile
tests/Feature/                   testele Pest
Dockerfile, docker-compose.yml, docker/entrypoint.sh   rularea în Docker
```

---

## 2. Patru cereri urmărite de la click la baza de date

### 2.1 „Adaugă în coș” pe un card de produs
1. **`resources/js/components/shop/AddToCartButton.vue`, `add()`:** trimite `router.post('/cos/{id}', { quantity })`. În `onStart`, crește `pendingCart` (din `composables/useOptimistic.ts`), deci numărul din navbar crește imediat (UI optimist).
2. **`routes/web.php`:** `POST /cos/{product}` → `CartController@store`. `{product}` e transformat automat în modelul `Product` (route model binding; dacă id-ul nu există → 404).
3. **Middleware-uri:** `SetLocale` alege limba; `HandleInertiaRequests` pregătește datele comune; tokenul CSRF e verificat automat (lipsă → 419).
4. **`app/Http/Controllers/CartController.php`, `store()`:**
   - validează `quantity` (1–99);
   - refuză produsul cu stoc 0;
   - cheamă `CartService::add()`.
5. **`app/Services/CartService.php`, `add()` → `update()`:** limitează cantitatea la stoc (`max(1, min($cantitate, $stoc))`) și o scrie în **sesiune**, la cheia `cart`, sub forma `[product_id => cantitate]`.
6. **Răspunsul:** controllerul face `back()->with('success', __('Adăugat în coș'))`, iar Inertia reîncarcă pagina curentă cu props noi:
   - `cartCount` (calculat în `HandleInertiaRequests::share()` prin `CartService::count()`);
   - `flash.success`.
7. **În browser:**
   - `onFinish` scade `pendingCart` la loc, deci navbar-ul arată numărul real de la server;
   - `components/shop/FlashToast.vue` urmărește `flash` și arată mesajul;
   - butonul arată o bifă 1,2 secunde.

### 2.2 Plasarea comenzii
1. **`pages/Checkout/Create.vue`:**
   - `useForm({...})` e precompletat din profil;
   - `check()` / `checkIfFilled()` validează în browser cu `lib/validate.ts`;
   - `submit()` face `form.post('/checkout')`.
2. **Ruta:** `POST /checkout` (grupul `auth`, deci un vizitator e trimis la `/login`) → `CheckoutController@store`.
3. **`app/Http/Requests/StoreOrderRequest.php`** validează **înainte** să intre în metodă:
   - `customer_name`, `address` și `city` obligatorii;
   - `phone` cu regex `/^[0-9+\s()-]{6,20}$/`;
   - `payment_method` doar `cash` sau `card`;
   - `comment` opțional, maximum 1000 de caractere.

   Dacă ceva e greșit, Laravel se întoarce cu erorile, iar `form.errors` le afișează sub câmpuri (`FormField.vue`).
4. **`CheckoutController@store`, în `DB::transaction(...)`:**
   - creează `orders` prin `$user->orders()->create([...])`, cu subtotal, livrare și total din `CartService`, și `status = OrderStatus::New`;
   - pentru fiecare produs din coș: `Product::lockForUpdate()->find($id)` (blochează rândul);
   - dacă `stock < cantitate`, aruncă `ValidationException`; tranzacția se anulează și nu se salvează nimic;
   - altfel creează `order_items`, cu numele și prețul **copiate**;
   - scade stocul cu `decrement('stock', $cantitate)`.
5. **După tranzacție:**
   - `CartService::clear()`;
   - dacă `notify_orders` e activ, `Mailer::sendTo($user, ..., 'order-placed')` trimite emailul în limba clientului;
   - redirect spre `/comenzi/{id}` cu mesajul „Comanda a fost plasată”.
6. **`pages/Orders/Show.vue`** afișează comanda. `OrderController@show` verifică întâi `Gate::authorize('view', $order)`, adică `OrderPolicy@view`.

### 2.3 Login în doi pași
1. **`pages/Auth/Login.vue`** → `POST /login` → `Auth/LoginController@store`:
   - cheia de limitare e `login:{email}|{ip}`; după 5 greșeli, `RateLimiter::tooManyAttempts` blochează pentru 60 de secunde;
   - `Hash::check(parola, hash)`. La greșeală apare **același mesaj** pentru email și parolă, ca să nu se afle ce conturi există;
   - la reușită **nu** loghează încă: `TwoFactor::sendCode($user)` și în sesiune pune `two_factor = [user_id, remember]` → redirect `/login/cod`.
2. **`app/Services/TwoFactor.php`, `sendCode()`:**
   - generează `random_int(100000, 999999)`;
   - salvează **hash-ul** în `users.two_factor_code`, expirarea (+10 minute) și încercările = 0;
   - trimite emailul `emails/two-factor.blade.php`.
3. **`pages/Auth/TwoFactor.vue`:** câmpul păstrează doar cifre; la a 6-a cifră trimite automat `POST /login/cod` → `TwoFactorController@store`.
4. **`TwoFactor::verify()`** verifică pe rând:
   - expirat → eroare;
   - 5 încercări greșite deja → eroare;
   - `Hash::check` greșit → crește `two_factor_attempts` și spune câte încercări au rămas;
   - corect → șterge codul (nu mai poate fi refolosit).
5. **Final:** `Auth::login($user, $remember)` + `session()->regenerate()` (ID de sesiune nou, contra fixării sesiunii) → `redirect()->intended('/')`, adică înapoi la pagina care ceruse login.
6. **„Trimite alt cod”** (`TwoFactorController@resend`) e limitat la o dată pe minut, cu cheia `two-factor-resend:{id}`.

### 2.4 Schimbarea limbii
1. **`components/shop/LanguageSwitcher.vue`, `choose()`** → `router.post('/limba', { locale })`.
2. **`LocaleController@update`:**
   - validează limba (`ro`, `en` sau `ru`, din `config/locales.php`);
   - o pune în sesiune;
   - o salvează în `users.locale`, dacă utilizatorul e logat;
   - trimite cookie-ul `locale` (permanent).
3. **La cererea următoare,** `SetLocale::resolve()` alege limba: sesiune → cookie → cont → `Accept-Language` → `ro`. Apoi `app()->setLocale(...)` face ca `__()` din PHP să traducă.
4. **`HandleInertiaRequests`** trimite `locale` în props. În Vue, `i18n/index.ts` citește `usePage().props.locale`, iar `$t('Text')` caută traducerea în `en.ts` / `ru.ts`.
5. **Cookie-ul `locale` e necriptat** (`bootstrap/app.php`, `encryptCookies(except: ['locale'])`), ca `public/offline.html` să-l poată citi din JavaScript.

---

## 3. Toate rutele (`routes/web.php`)

| Metodă și URL | Controller | Pagina Vue / rezultat | Acces |
| --- | --- | --- | --- |
| GET `/` | `HomeController@index` | `pages/Home.vue` | public |
| GET `/produse` | `ProductController@index` | `pages/Products/Index.vue` | public |
| GET `/produse/{slug}` | `ProductController@show` | `pages/Products/Show.vue` | public |
| POST `/limba` | `LocaleController@update` | redirect înapoi | public |
| GET `/despre-noi` | `PageController@about` | `pages/Pages/About.vue` | public |
| GET `/confidentialitate` | `PageController@privacy` | `pages/Pages/Privacy.vue` | public |
| GET `/cos` | `CartController@index` | `pages/Cart/Index.vue` | public |
| POST / PATCH / DELETE `/cos/{product}` | `CartController@store/update/destroy` | redirect înapoi | public |
| GET, POST `/login` | `Auth\LoginController@create/store` | `pages/Auth/Login.vue` | doar nelogați (`guest`); POST limitat la 30 pe minut |
| GET, POST `/login/cod` | `Auth\TwoFactorController@create/store` | `pages/Auth/TwoFactor.vue` | `guest`; POST limitat la 10 pe minut |
| POST `/login/cod/retrimite` | `Auth\TwoFactorController@resend` | redirect | `guest` |
| GET, POST `/inregistrare` | `Auth\RegisterController@create/store` | `pages/Auth/Register.vue` | `guest` |
| POST `/logout` | `Auth\LoginController@destroy` | redirect `/` | `auth` |
| GET / PATCH `/profil` | `ProfileController@edit/update` | `pages/Profile/Edit.vue` | `auth` |
| PUT `/profil/parola` | `ProfileController@updatePassword` | redirect | `auth` |
| PUT `/profil/notificari` | `ProfileController@updateNotifications` | redirect | `auth` |
| POST `/profil/notificari/test` | `ProfileController@sendTestEmail` | redirect | `auth`, 3 pe minut |
| GET `/favorite`, POST `/favorite/{product}` | `FavoriteController@index/toggle` | `pages/Favorites/Index.vue` | `auth` |
| GET, POST `/checkout` | `CheckoutController@create/store` | `pages/Checkout/Create.vue` | `auth` |
| GET `/comenzi`, `/comenzi/{order}` | `OrderController@index/show` | `pages/Orders/Index.vue`, `Show.vue` | `auth` + `OrderPolicy` |
| GET `/admin` | `Admin\DashboardController` (`__invoke`) | `pages/Admin/Dashboard.vue` | `admin` |
| `/admin/produse` (resource, fără show) | `Admin\ProductController` | `Admin/Products/Index.vue`, `Form.vue` | `admin` |
| `/admin/categorii` (index, store, update, destroy) | `Admin\CategoryController` | `Admin/Categories/Index.vue` | `admin` |
| `/admin/branduri` (la fel) | `Admin\BrandController` | `Admin/Brands/Index.vue` | `admin` |
| `/admin/modele` (la fel) | `Admin\DeviceModelController` | `Admin/DeviceModels/Index.vue` | `admin` |
| GET `/admin/utilizatori`, `/{user}` | `Admin\UserController@index/show` | `Admin/Users/Index.vue`, `Show.vue` | `admin` |
| GET `/admin/comenzi`, `/{order}`; PATCH `/{order}` | `Admin\OrderController@index/show/update` | `Admin/Orders/Index.vue`, `Show.vue` | `admin` |

- `Route::resource(...)` creează automat rutele CRUD (index, create, store, edit, update, destroy).
- `->parameters(['produse' => 'product'])` face ca parametrul să se numească `{product}`, ca să se potrivească cu `Product $product` din controller.

---

## 4. Backend, fișier cu fișier

### 4.1 `bootstrap/app.php`: configurarea aplicației
- **Middleware-uri adăugate în grupul `web`**, în ordine:
  1. `SetLocale`;
  2. `HandleInertiaRequests`;
  3. `AddLinkHeadersForPreloadedAssets`;
  4. `SecurityHeaders`.
- **Alte setări:**
  - alias `admin` → `EnsureUserIsAdmin`;
  - `redirectGuestsTo('/login')` și `redirectUsersTo('/')`;
  - cookie-ul `locale` rămâne necriptat.
- **Erorile** (`withExceptions → respond`):
  - **419**: sesiunea a expirat → `back()` cu mesaj;
  - **429** (pe POST) → `back()` cu „Prea multe încercări”;
  - **403/404** (mereu) și **500/503** (doar fără debug) → pagina Vue `Error.vue`, cu `status`, `locale` și `locales` trimise explicit. Un 404 poate apărea înainte de middleware-uri, de aceea limba e calculată aici, cu `SetLocale::resolve()`.

### 4.2 Middleware (`app/Http/Middleware/`)
| Fișier | Ce face |
| --- | --- |
| `SetLocale.php` | `handle()` setează limba aplicației. `resolve()` (static) alege prima valoare validă dintre: sesiune, cookie `locale`, `user->locale`, `getPreferredLanguage(['ro','en','ru'])` și, la final, `ro`. |
| `HandleInertiaRequests.php` | `share()` trimite pe **fiecare** pagină: `name`, `auth.user` (doar `name`, `email`, `phone`, `is_admin`), `cartCount`, `favoriteIds`, `locale`, `locales`, `shop` (din `config/shop.php`) și `flash.success` / `flash.error`. Valorile scrise ca `fn () => ...` se calculează doar când e nevoie. |
| `EnsureUserIsAdmin.php` | `abort_unless($request->user()?->is_admin, 404)`: oricine nu e admin primește 404. Adaugă `X-Robots-Tag: noindex, nofollow`. |
| `SecurityHeaders.php` | Pune `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: strict-origin-when-cross-origin` și `Permissions-Policy` (fără cameră, microfon, locație). |

### 4.3 Controllerele magazinului (`app/Http/Controllers/`)
| Fișier | Metode și ce fac |
| --- | --- |
| `HomeController.php` | `index()` trimite paginii `Home`: `hero` (cel mai scump telefon recomandat), `deal` (oferta zilei: `$onSale[ziuaDinAn % număr]`, deci se schimbă zilnic), `categories` (cu `products_count` și o poză „copertă”, indexate după slug), `brands`, `featured` (8 recomandate), `onSale` (8 reduceri), `maxDiscount`, `freeShippingFrom` și `shippingCost`. |
| `ProductController.php` | `index()`: catalogul. `validFilters()` validează parametrii din URL (`q`, `category`, `brand[]`, `min`, `max`, `storage[]`, `color[]`, `model`, `in_stock`, `sale`, `sort`) și **ignoră** ce e invalid. Interogarea se construiește cu `->when(...)` pentru fiecare filtru, apoi `paginate(12)->withQueryString()`. Trimite și listele pentru filtre (categorii, branduri, modele, culori, memorii, `priceRange`). `show(Product $product)` (după slug): produsul cu brand, categorie și modele; `compatible` (accesorii cu un model comun, doar la telefoane); `similar` (4 aleatorii din aceeași categorie). Constante: `SORTS`, `STORAGES = [128, 256, 512]`. |
| `CartController.php` | `index()`: liniile coșului și totalurile. `store()`: adaugă (validare 1–99, verificare stoc, mesaj dacă s-a limitat la stoc). `update()`: setează cantitatea exactă. `destroy()`: scoate produsul. Toate lucrează prin `CartService`. |
| `CheckoutController.php` | `create()`: cu coșul gol → redirect la coș; altfel pagina de checkout. `store()`: vezi secțiunea 2.2. |
| `OrderController.php` | `index()`: comenzile utilizatorului logat (`$user->orders()`), deci nu poate vedea altele. `show()`: `Gate::authorize('view', $order)`, apoi comanda cu produsele. |
| `FavoriteController.php` | `index()`: favoritele, cele mai noi primele (`orderByPivot('created_at')`). `toggle()`: `$user->favorites()->toggle($id)`. Mesajul depinde de `attached` / `detached`. |
| `ProfileController.php` | `edit()`: setările de notificări și `mailConfigured`. `update()`: nume, email (unic, ignorând propriul cont), telefon. `updatePassword()`: cere `current_password`. `updateNotifications()`: `notification_email` și `notify_orders`. `sendTestEmail()`: email de test prin `Mailer::sendTo`. |
| `PageController.php` | `about()`: statistici reale (număr de produse, branduri, categorii). `privacy()`: numele cookie-ului de sesiune și durata ei. |
| `LocaleController.php` | `update()`: vezi secțiunea 2.4. |

### 4.4 Autentificare (`app/Http/Controllers/Auth/`)
| Fișier | Ce face |
| --- | --- |
| `LoginController.php` | `create()` arată formularul. `store()` e pasul 1: limita de 5 încercări (`MAX_ATTEMPTS`), verificarea parolei și trimiterea codului. `destroy()` face logout: `Auth::logout()`, `session()->invalidate()`, `regenerateToken()`. |
| `TwoFactorController.php` | `create()` arată pagina codului, cu emailul mascat (`i***@gmail.com`, prin regex). `store()` verifică codul și loghează. `resend()` trimite un cod nou, o dată pe minut. `pendingUser()` citește `two_factor.user_id` din sesiune. |
| `RegisterController.php` | `store()`: validează (email unic, `password` confirmat cu `Password::defaults()`), `User::create($data)` (parola devine hash prin cast-ul `hashed`), `Auth::login` și `session()->regenerate()`. |

### 4.5 Admin (`app/Http/Controllers/Admin/`)
| Fișier | Ce face |
| --- | --- |
| `DashboardController.php` | Un singur `__invoke()`. Statistici: comenzi azi și total, venituri azi și total (fără cele anulate), comenzi noi. `lowStock` (stoc sub `LOW_STOCK = 5`) și `recentOrders` (ultimele 5). |
| `ProductController.php` | `index()`: listă cu căutare (`escapeLike`), 15 pe pagină. `create()` / `edit()`: aceeași pagină `Form.vue`, cu `formOptions()` (categorii, branduri, modele, memorii). `store()` / `update()`: `ProductRequest`, poza salvată cu `->store('products', 'public')`, compatibilitatea cu `deviceModels()->sync(ids)`. `destroy()`: șterge poza de pe disc și produsul (comenzile vechi îl păstrează prin `order_items`). |
| `CategoryController.php` | CRUD pe o singură pagină. `slug`-ul se generează doar la creare (`Str::slug`), ca linkurile vechi să meargă în continuare. Nu șterge o categorie care are produse. Culorile permise sunt în `Category::COLORS`. |
| `BrandController.php` | La fel; nu șterge un brand care are produse sau modele. |
| `DeviceModelController.php` | CRUD pentru modele (`brand_id` și `name`). La ștergere, legăturile din `device_model_product` dispar prin cascade. |
| `OrderController.php` | `index()`: filtru după status (`OrderStatus::tryFrom`), 20 pe pagină. `show()`: comanda cu `user:id,name,email` (doar aceste coloane) și `nextStatuses` (butoanele permise). `update()`: validare `Rule::enum(OrderStatus::class)`, apoi `canBecome()`. În tranzacție: la anulare `increment('stock')` pentru fiecare produs; salvează statusul. La final, email către client în limba lui. |
| `UserController.php` | `COLUMNS = id, name, email, phone, is_admin, created_at` (fără parolă sau 2FA). `index()`: căutare după nume sau email, `withCount('orders')`, `withSum(... as orders_total)` fără comenzile anulate. `show()`: utilizatorul, comenzile lui și totalul cheltuit. |

### 4.6 Validare (`app/Http/Requests/`)
- **`StoreOrderRequest.php`:** regulile comenzii (vezi 2.2) și mesajele proprii, traduse cu `__()`.
- **`Admin/ProductRequest.php`:**
  - `prepareForValidation()`: dacă `slug` e gol, se generează din nume;
  - `rules()`:
    - `price` întreg ≥ 1;
    - `old_price` > `price`;
    - `stock` ≥ 0;
    - `storage_gb` în [128, 256, 512];
    - `image` cu regula `image` (fișier imagine), maximum 2 MB;
    - `device_model_ids.*` existente;
    - `specs.*.key` / `specs.*.value` obligatorii;
  - `productData()`: transformă `[{key, value}, ...]` din formular în `{"Ecran": "…"}` pentru coloana `specs`.

### 4.7 Servicii (`app/Services/`)
| Fișier | Ce face |
| --- | --- |
| `CartService.php` | Coșul în sesiune (cheia `cart`, `[product_id => cantitate]`). Constante: `FREE_SHIPPING_FROM = 1000`, `SHIPPING_COST = 50`. Metode: `add`, `update` (limitează la stoc; cu stoc 0 scoate produsul), `remove`, `items`, `count`, `lines` (produsele din baza de date + cantitate + `line_total`; **prețul se citește mereu din baza de date**, nu din sesiune), `subtotal`, `shipping`, `total`, `clear`. |
| `TwoFactor.php` | `MINUTES = 10`, `MAX_ATTEMPTS = 5`. `sendCode()` și `verify()` (vezi 2.3). |
| `Mailer.php` | `send($to, $subjectul, $view, $data)`: randează `resources/views/emails/{view}.blade.php`, face și o variantă text. Fără `PHPMAILER_USERNAME` scrie emailul în `storage/logs/laravel.log`; altfel trimite prin SMTP Gmail (STARTTLS, port 587). O eroare la trimitere se scrie în log și nu oprește aplicația. `sendTo(User, ...)` trimite **în limba destinatarului** (`withLocale($user->locale)`), la `notificationAddress()`. |

### 4.8 Modele (`app/Models/`)
| Model | Ce trebuie să știi |
| --- | --- |
| `User.php` | `#[Fillable]` permite doar `name`, `email`, `phone`, `password`, `notification_email`, `notify_orders` (**nu** `is_admin`). `#[Hidden]` ascunde parola, `remember_token` și câmpurile 2FA, care nu ajung niciodată în JSON. Cast-uri: `password => hashed`, `is_admin` / `notify_orders` boolean, `two_factor_expires_at` datetime. Relații: `orders()` (hasMany), `favorites()` (belongsToMany prin `favorites`). `notificationAddress()` întoarce Gmail-ul ales sau emailul contului. |
| `Product.php` | `$appends = ['image_url', 'discount_percent']`: câmpuri calculate, trimise automat în Vue. `specs` e convertit în array (cast). Relații: `category`, `brand`, `deviceModels` (N–M), `favoritedBy`. `escapeLike()` escapează `%`, `_` și `\`. `getImageUrlAttribute()` face `asset('storage/...')`. `getDiscountPercentAttribute()` face `round(100 - price*100/old_price)`. |
| `Category.php` | `COLORS` (lavender, peach, sky, mint, rose); `products()`. |
| `Brand.php` | `products()`, `deviceModels()`. |
| `DeviceModel.php` | `brand()`, `products()` (accesoriile compatibile). |
| `Order.php` | `status` e convertit în enum-ul `OrderStatus`. `$appends`: `status_label`, `payment_label` (traduse). Relații: `user()`, `items()`. |
| `OrderItem.php` | `order()`, `product()` (poate fi null dacă produsul a fost șters). |

### 4.9 `app/Enums/OrderStatus.php`
- **Valorile:** `new`, `confirmed`, `shipped`, `delivered`, `cancelled`.
- **`label()`** dă textul tradus.
- **`nextStatuses()`** dă tranzițiile permise: New → (Confirmed, Cancelled), Confirmed → (Shipped, Cancelled), Shipped → (Delivered, Cancelled); Delivered și Cancelled sunt finale.
- **`canBecome()`** verifică o tranziție.
- **`options()`** dă lista pentru select-uri.

### 4.10 `app/Policies/OrderPolicy.php`
`view(User, Order)`: `allow` dacă `order->user_id === user->id`, altfel `denyAsNotFound()` (404). Laravel o găsește automat după nume (Order → OrderPolicy).

### 4.11 `app/Providers/AppServiceProvider.php`
- **Datele** sunt imutabile (`CarbonImmutable`).
- **În producție:**
  - interzice comenzile distructive pe baza de date;
  - cere parole puternice (12+ caractere, litere mari și mici, cifre, simboluri, verificate să nu fi apărut în scurgeri de date).
- **Local** rămâne regula implicită (minimum 8 caractere).

### 4.12 Emailuri (`resources/views/emails/`)
- **`layout.blade.php`:** șablonul comun (antet PhoneBox și subsol).
- **Mesajele:**
  - `two-factor.blade.php`: codul de login;
  - `order-placed.blade.php`: confirmarea comenzii, cu produsele;
  - `order-status.blade.php`: statusul nou;
  - `test.blade.php`: emailul de test din profil.
- **Siguranță:** toate textele trec prin `__()`, iar `{{ }}` din Blade escapează HTML-ul.

### 4.13 Traduceri pe server (`lang/`)
- **`en.json`, `ru.json`:** cheia e textul în română, de exemplu `"Adăugat în coș": "Added to cart"`. Le folosesc `__()` și `trans_choice()` (pluralul).
- **`ro/*.php`, `ru/*.php`:** mesajele standard Laravel (`validation.php`, `auth.php`, `passwords.php`, `pagination.php`). Engleza le are implicit.

---

## 5. Baza de date

### Migrările (`database/migrations/`), în ordinea rulării
| Fișier | Ce creează |
| --- | --- |
| `0001_01_01_000000_create_users_table.php` | `users`, `password_reset_tokens`, `sessions` (sesiunile stau în baza de date, `SESSION_DRIVER=database`) |
| `0001_01_01_000001_create_cache_table.php` | `cache`, `cache_locks` (aici le ține și RateLimiter) |
| `0001_01_01_000002_create_jobs_table.php` | `jobs`, `job_batches`, `failed_jobs` (din Laravel, nefolosite de logica magazinului) |
| `2026_12_11_000001_add_shop_fields_to_users_table.php` | `users.phone`, `users.is_admin` |
| `2026_12_11_000002_create_categories_table.php` | `categories` (`name`, `slug` unic, `color`) |
| `2026_12_11_000003_create_brands_table.php` | `brands` (`name`, `slug`, `logo`) |
| `2026_12_11_000004_create_products_table.php` | `products`: chei străine `category_id`, `brand_id`; `price` / `old_price` / `stock` întregi; `specs` text JSON; `image`; `is_featured` |
| `2026_12_11_000005_create_device_models_table.php` | `device_models` și pivotul `device_model_product` |
| `2026_12_11_000006_create_favorites_table.php` | pivotul `favorites` (`user_id`, `product_id`, timestamps) |
| `2026_12_11_000007_create_orders_table.php` | `orders` (date de livrare, subtotal, shipping, total, status) și `order_items` (`product_id` nullable cu `nullOnDelete`, `product_name`, `price`, `quantity` copiate) |
| `2026_12_12_000001_add_security_and_notifications_to_users_table.php` | `two_factor_code`, `two_factor_expires_at`, `two_factor_attempts`, `notification_email`, `notify_orders` |
| `2026_12_12_000002_add_locale_to_users_table.php` | `users.locale` (implicit `ro`) |

### Seeders și factories
- **`database/seeders/DatabaseSeeder.php`:** creează `admin@magazin.md` (admin) și `client@magazin.md`, ambele cu parola `password`, apoi cheamă:
  - `CategorySeeder` (5 categorii);
  - `BrandSeeder` (6 branduri);
  - `DeviceModelSeeder`;
  - `ProductSeeder` (45 de produse, cu specificații și compatibilități).
- **`ProductSeeder::copyImage()`** copiază `database/seeders/images/{slug}.jpg` în `storage/app/public/products`. Sursele Pexels sunt în `images/sources.json`.
- **`database/factories/*Factory.php`** generează date false pentru teste, de exemplu `Product::factory()->create(['stock' => 5])`. `UserFactory` are și starea `admin()`.

---

## 6. Frontend, fișier cu fișier

### 6.1 Punctul de pornire
- **`resources/views/app.blade.php`:** singurul fișier HTML.
  - În `<head>`: titlul, iconițele (`favicon.ico`, `icon.svg`, `apple-touch-icon.png`), manifestul, un script care pune clasa `.dark` înainte de afișare (fără „flash” alb) și `@vite(...)`.
  - În `<body>`: **ecranul de încărcare** `#splash`. Semnul animat e făcut din `splash-tile`, `splash-flap` și `splash-phone`. Scriptul ascunde ecranul când pagina e gata sau la click, îl arată o singură dată pe sesiune (`sessionStorage 'splash-seen'`) și înclină semnul după mouse (`--tilt-x/y`).
  - Urmează `@inertia`, rădăcina în care se montează Vue.
- **`resources/js/app.ts`:**
  - `createInertiaApp` cu titlul „Pagina - PhoneBox”, `app.use(i18n)`, directiva `v-focus` și bara de progres cobalt (după 250 ms);
  - `router.on('networkError')`: la o navigare fără internet deschide pagina normal (o servește service worker-ul); la o acțiune arată toast-ul „Nu ești conectat la internet”;
  - `applyOfflineConsent()` înregistrează sau oprește `sw.js` după acordul pentru cookies „Offline” și șterge cache-urile `phonebox-*` dacă acordul e retras.
- **`resources/css/app.css`:**
  - variabilele temei (`--page`, `--tile`, `--ink`, `--accent` (cobalt), `--scrollbar`), redefinite în `.dark`, și `@theme` pentru Tailwind;
  - utilitare proprii, animații, scrollbar-ul personalizat și stilurile ecranului de încărcare;
  - `@media (prefers-reduced-motion)`, care oprește animațiile.

### 6.2 Traduceri (`resources/js/i18n/`)
- **`index.ts`:**
  - `t(text, params)` caută în `en.ts` / `ru.ts` după limba din `usePage().props.locale` și înlocuiește `{param}`. Dacă traducerea lipsește, rămâne româna (în dezvoltare apare un avertisment în consolă);
  - `tc(text, count)` alege forma de plural cu `Intl.PluralRules` (ro/en: 2 forme, ru: 3), din cheia `"a|b"`;
  - `intlLocale()` dă `ro-MD` / `en-GB` / `ru-RU`;
  - pluginul `i18n` face disponibile `$t` și `$tc` în toate template-urile.
- **`en.ts`, `ru.ts`:** dicționare `{ "text în română": "traducere" }` (aproximativ 480 de chei fiecare).

### 6.3 Funcții ajutătoare (`resources/js/lib/`)
| Fișier | Ce conține |
| --- | --- |
| `shop.ts` | `formatPrice(27999)` → „27.999 lei” / „27,999 MDL” / „27 999 лей”. `formatDate()`. `categoryBg` (clasele Tailwind ale culorilor de categorie, scrise complet ca să le găsească Tailwind). `productName()` (spațiu care nu se rupe între număr și unitate). |
| `validate.ts` | Validare în browser, cu aceleași reguli ca serverul: `required`, `email`, `password` (minimum 8), `samePassword`, `phone` (același regex). `focusFirstError()` mută focusul pe primul câmp `aria-invalid="true"`. **Serverul validează oricum din nou.** |
| `utils.ts` | `cn()`, care combină clase CSS. |

### 6.4 Stări comune (`resources/js/composables/`)
Fiecare are starea la nivel de modul, deci e **aceeași în toată aplicația**:

| Fișier | Ce ține și cine îl folosește |
| --- | --- |
| `useOptimistic.ts` | `pendingCart` (bucăți adăugate, neconfirmate încă) și `favoriteOverrides` (`{productId: true/false}`). Le folosesc `AddToCartButton`, `FavoriteButton` și `ShopLayout` (numerele din navbar). |
| `useConsent.ts` | Cookie-ul `cookie_consent`: JSON `{preferences, offline}`, ținut 6 luni. `save()` îl scrie și anunță ascultătorii (`onConsentChange`). `settingsOpen` deschide panoul. |
| `useAppearance.ts` | Tema `light`, `dark` sau `system`. Pune clasa `.dark` pe `<html>`. O salvează în `localStorage` **doar** dacă există acord pentru „Preferințe”. |
| `useNavigation.ts` | `pendingPath`: pagina spre care se navighează (după 150 ms). Cu ea, `ShopLayout` / `AdminLayout` arată scheletul `PageSkeleton`. |
| `useToast.ts` | `notify(text)`: mesaje create în browser, de exemplu „Ești offline”, afișate de `FlashToast`. |

### 6.5 Componente (`resources/js/components/shop/` și `admin/`)
| Componentă | Ce face și cum |
| --- | --- |
| `ShopLayout.vue` | Scheletul fiecărei pagini de magazin: navbar (logo, căutare → `router.get('/produse', {q})`, catalog, limbă, temă, favorite și coș cu numere optimiste, meniul contului), `<slot>` pentru pagină, `SiteFooter`, `FlashToast`, `OfflineBanner`, `PullToRefresh` și `CookieConsent`. Meniul contului (`<details>`) se închide la click în afară sau la Escape. Cât se încarcă o pagină nouă, arată `PageSkeleton`. |
| `admin/AdminLayout.vue` | Bara laterală de admin (link activ evidențiat prin `isActive()`), limba și tema pe un rând separat, titlul paginii și slotul `actions`. |
| `AddToCartButton.vue` | Vezi 2.1. Variantă `compact` pentru carduri; la stoc 0 arată „Epuizat”. |
| `FavoriteButton.vue` | Inima. `isFavorite` = `favoriteOverrides[id]` (optimist) sau `favoriteIds` de la server. `toggle()` → `POST /favorite/{id}`. Un vizitator e trimis la login. Animația „pop” la adăugare. |
| `LoadingButton.vue` | Buton cu 3 stări (normal → se rotește → bifă). Lățimea rămâne fixă, se animă doar opacitatea și transformarea. |
| `FormField.vue` | Etichetă, câmp, indiciu și eroare. `useId()` leagă eticheta de câmp (`for` / `id`), iar eroarea prin `aria-describedby`. La parole: „Arată / Ascunde” și avertisment pentru Caps Lock. Emite `blur`, pentru validarea din pagină. |
| `FiltersSidebar.vue` | Filtrele catalogului: categorii (chip-uri), branduri, `PriceRange`, memorie (doar la telefoane), culori, model compatibil (doar la accesorii), „în stoc”, „reduceri”. Modifică direct obiectul `filters` primit de la pagină. |
| `PriceRange.vue` | Slider cu două mânere (`@vueform/slider`), în mod `lazy`: valoarea se schimbă abia la eliberarea mânerului. Un capăt lăsat la margine înseamnă „fără limită”. |
| `SortSelect.vue` | Select-ul de sortare (`newest`, `price_asc`, `price_desc`). |
| `Pagination.vue` | Linkurile de pagină de la Laravel. Entitățile HTML („&laquo;”) sunt transformate în text, **fără `v-html`**. |
| `ProductCard.vue` | Cardul de produs: poză, brand, nume, preț, preț vechi, reducere, inimă și buton „În coș”. |
| `ProductImage.vue` | Poza, cu skeleton până se încarcă; placeholder dacă lipsește. |
| `ProductCarousel.vue` | Carusel Embla (`embla-carousel-vue`), cu săgeți care se dezactivează la capete. Folosit pe Home. |
| `BentoTile.vue`, `CategoryTile.vue`, `DealTile.vue`, `SpecTile.vue` | Plăcile din grila de pe Home și de pe pagina produsului. `DealTile` are cronometrul până la miezul nopții (`setInterval`, oprit la `onUnmounted`). |
| `CartSummary.vue` | Rezumatul: subtotal, livrare, total și cât mai trebuie până la livrarea gratuită. |
| `QuantityInput.vue` | Câmpul − / + limitat între 1 și stoc. |
| `Badge.vue`, `OrderStatusBadge.vue` | Etichete colorate; fiecare status are culoarea lui. |
| `EmptyState.vue` | Mesajele pentru liste goale (coș, favorite, comenzi). |
| `Drawer.vue` | Panoul care glisează (filtrele pe telefon). |
| `FlashToast.vue` | Urmărește `page.props.flash` și `clientToast` și arată mesajul câteva secunde. |
| `OfflineBanner.vue` | Ascultă evenimentele `online` / `offline` ale browserului și arată bara „Ești offline” sau „Ești din nou online”. |
| `PullToRefresh.vue` | Pe ecrane tactile, sus de tot: tragi în jos (cu „rezistență”) și peste 72 px se face `router.reload()`. Listenerii sunt `passive`, deci nu blochează derularea. |
| `CookieConsent.vue` | Bannerul (la prima vizită), panoul de setări (necesare mereu active, plus Preferințe și Offline) și butonul mic din colț. „Accept toate” și „Doar necesare” au aceeași greutate. Escape închide panoul. |
| `LanguageSwitcher.vue` | Variantele `menu` (navbar sau admin; prop-ul `align` dă direcția meniului) și `inline` (footer). Se închide la click în afară sau la Escape. |
| `ThemeToggle.vue` | Comută system → light → dark, prin `useAppearance`. |
| `StoreMap.vue` | Harta Leaflet + OpenStreetMap, încărcată cu `import('leaflet')` doar pe pagina Despre noi. Markerul e un pătrat cobalt; dacă harta nu se încarcă, apare un mesaj cu adresa. |
| `SiteFooter.vue` | Footer-ul: avantaje (livrare, plată, status), linkuri, contact din `shop`, limba, an și drepturi. |
| `Logo.vue`, `LogoMark.vue` | Semnul „unboxing” (SVG, culori fixe) și numele „Phone**Box**”. |
| `skeletons/PageSkeleton.vue`, `CardSkeleton.vue` | Forma paginii sau a cardului cât se încarcă datele, aleasă după adresă. |

### 6.6 Pagini (`resources/js/pages/`)
Fiecare pagină primește ca `defineProps` exact ce trimite `Inertia::render(...)` din controller.

| Pagina | URL | Ce afișează și ce cereri trimite |
| --- | --- | --- |
| `Home.vue` | `/` | Grila bento: hero, oferta zilei, categorii, branduri, livrare gratuită; caruselele „Recomandate” și „Reduceri”. Doar linkuri, fără formulare. |
| `Products/Index.vue` | `/produse` | `filters = reactive(...)`, pornit din props. Un `watch` pe filtrele „clic” face `apply()` imediat; căutarea și prețul au **debounce de 300 ms**. `apply()` = `router.get('/produse', queryParams(), { preserveState, preserveScroll, replace })`, deci se reîncarcă doar lista și URL-ul se actualizează. `queryParams()` scoate valorile goale. După 150 ms apare skeleton-ul. La schimbarea categoriei se golesc filtrele care nu au sens (memoria la accesorii, modelul la telefoane). |
| `Products/Show.vue` | `/produse/{slug}` | Poza, prețul, stocul (`stockText`: „Stoc epuizat” / „Ultimele N bucăți” / „În stoc”), `QuantityInput`, `AddToCartButton`, `FavoriteButton`, descrierea, specificațiile (`SpecTile`), accesoriile compatibile și produsele similare. |
| `Cart/Index.vue` | `/cos` | Liniile coșului cu **UI optimist**: cantitatea, totalurile și ștergerea se văd imediat, cu aceleași reguli de livrare ca în `CartService`. Trimite `router.patch('/cos/{id}')` și `router.delete('/cos/{id}')`. |
| `Checkout/Create.vue` | `/checkout` | Formularul de livrare și plata (radio `cash` / `card`), cu validare la ieșirea din câmp. `form.post('/checkout')`. La eroare, `focusFirstError()`. |
| `Orders/Index.vue`, `Orders/Show.vue` | `/comenzi`, `/comenzi/{id}` | Lista comenzilor cu statusul; detaliile (produse, totaluri, livrare, plată). |
| `Favorites/Index.vue` | `/favorite` | Grila de `ProductCard`; `EmptyState` dacă nu există favorite. |
| `Auth/Login.vue` | `/login` | Email, parolă, „Ține-mă minte”. `form.post('/login')`. |
| `Auth/Register.vue` | `/inregistrare` | Nume, email, telefon (opțional), parolă și confirmare. `form.post('/inregistrare')`. |
| `Auth/TwoFactor.vue` | `/login/cod` | Câmpul de 6 cifre (curăță tot ce nu e cifră, trimite automat la 6 cifre) și „Trimite alt cod”. |
| `Profile/Edit.vue` | `/profil` | Trei formulare `useForm`: profil (PATCH), parolă (PUT), notificări (PUT), plus butonul de email de test (POST). |
| `Pages/About.vue` | `/despre-noi` | Textul despre magazin, statisticile reale, `StoreMap`, programul și contactul. |
| `Pages/Privacy.vue` | `/confidentialitate` | Ce date păstrăm, de ce și cât timp; tabelul cu fiecare cookie sau stocare (sesiunea, `XSRF-TOKEN`, `remember_web_*`, `locale`, `cookie_consent`, `splash-seen` (sessionStorage), `appearance` (localStorage), cache-urile `phonebox-*`); butonul care deschide setările cookies. |
| `Error.vue` | orice 403/404/500/503 | Fără `ShopLayout` (la un 404 timpuriu, datele comune nu există). Mesajul după `status` și linkuri înapoi. |
| `Admin/Dashboard.vue` | `/admin` | Cardurile cu statistici, bannerul „N comenzi noi”, stocul mic și ultimele comenzi. |
| `Admin/Products/Index.vue` | `/admin/produse` | Tabel, căutare cu debounce 300 ms, ștergere cu `confirm()` și `router.delete`. |
| `Admin/Products/Form.vue` | `/admin/produse/create`, `/{id}/edit` | Același formular pentru „nou” și „editează” (`product` e null la creare): poză cu previzualizare, „elimină imaginea”, specificații ca rânduri {nume, valoare}, compatibilitate (checkbox-uri cu modele), „Recomandat”. Trimite cu `forceFormData` (multipart, pentru fișier); la editare, `_method: put`. |
| `Admin/Categories/Index.vue`, `Brands/Index.vue`, `DeviceModels/Index.vue` | `/admin/categorii` etc. | Adăugare cu `createForm`; editare **în rând** cu `editForm` (un singur rând odată); ștergere cu confirmare. |
| `Admin/Orders/Index.vue`, `Orders/Show.vue` | `/admin/comenzi` | Lista cu filtru de status; detaliile comenzii și butoanele din `nextStatuses`. `changeStatus()` face `confirm()` (cu avertisment la anulare) și `router.patch`. |
| `Admin/Users/Index.vue`, `Users/Show.vue` | `/admin/utilizatori` | Căutare, numărul de comenzi și totalul cheltuit; detaliile utilizatorului cu comenzile lui. |

### 6.7 Tipuri (`resources/js/types/`)
- **`shop.ts`:** tipurile datelor primite de la server (`Product`, `Category`, `Brand`, `Order`, `OrderItem`, `OrderStatus`, `CartLine`, `Paginated<T>`, `ProductFilters`).
- **`auth.ts`:** `User` / `Auth`.
- **`global.d.ts`:** tipurile props-urilor comune de pe fiecare pagină (`auth`, `cartCount`, `favoriteIds`, `locale`, `locales`, `shop`, `flash`).
- **`vue-shims.d.ts`:** declarațiile pentru fișierele `.vue`.

---

## 7. Fișiere publice, offline și iconițe

| Fișier | Ce face |
| --- | --- |
| `public/index.php` | Intrarea în Laravel: toate cererile ajung aici (`public/.htaccess` le redirecționează). |
| `public/sw.js` | **Service worker** (versiunea `v3`). Cache-uri: `phonebox-static` (`/build/*`, întâi din cache), `phonebox-images` (`/storage/*`, cel mult 150 de poze), `phonebox-pages` (doar paginile publice `/`, `/produse…`, `/cos`, `/favorite`; **întâi din rețea**, iar fără internet din cache). Navigările Inertia (JSON) sunt salvate separat, cu `?__inertia=1`. Formularele (POST) merg mereu la rețea. Fără cache → `offline.html`. La activare, șterge cache-urile vechi. |
| `public/offline.html` | Pagina „Ești offline”: HTML static, în limba din cookie-ul `locale`, cu reîncărcare automată când revine conexiunea. |
| `public/manifest.webmanifest` | Numele, culorile și iconițele, pentru instalarea pe telefon. |
| `public/icon.svg`, `favicon.svg`, `favicon.ico`, `apple-touch-icon.png`, `icon-192.png`, `icon-512.png`, `icon-maskable-512.png` | Logo-ul „unboxing” în toate mărimile (PNG-urile sunt generate cu Pillow din aceleași coordonate). |
| `public/robots.txt` | Reguli pentru motoarele de căutare. |
| `public/build/` | Rezultatul `npm run build` (JavaScript și CSS cu hash în nume). Nu e în git. |
| `public/storage` | Legătură spre `storage/app/public` (pozele), creată de `php artisan storage:link`. |

---

## 8. Configurare, Docker și unelte

| Fișier | Ce face |
| --- | --- |
| `.env` / `.env.example` | Setările: bază de date, `APP_KEY`, `PHPMAILER_*` (Gmail). `.env` nu e în git. |
| `config/shop.php` | Datele magazinului: adresă, telefon, email, program, coordonatele hărții (date de exemplu). |
| `config/locales.php` | Limbile: cod, nume, prescurtare și codul `Intl`. |
| `config/services.php` | Secțiunea `phpmailer` (host, port, username, parolă, numele expeditorului), din `.env`. |
| `composer.json` | Pachetele PHP. `autoload.psr-4` include `PHPMailer\PHPMailer\` → `lib/phpmailer/src/`. Scripturile `setup` și `dev`. |
| `package.json` | Pachetele JS (vue, @inertiajs/vue3, tailwindcss, embla-carousel-vue, @vueform/slider, leaflet, lucide-vue-next). Scripturi: `build`, `dev`, `check`, `check:fix`. |
| `vite.config.ts` | Pluginurile: `laravel` (cu fontul Instrument Sans de pe Google), `inertia`, `tailwindcss`, `vue`, `wayfinder`. Setările pentru lint și format. |
| `tsconfig.json` | Setările TypeScript (aliasul `@/` → `resources/js/`). |
| `pint.json`, `phpstan.neon` | Stilul codului PHP și analiza statică. |
| `phpunit.xml` | Mediul de test: SQLite în memorie, cache, sesiune și mail în memorie, toate cu `force="true"`. Sunt puse și ca `<server>`, ca să bată variabilele din Docker. |
| `Dockerfile` | 3 etape: **base** (php:8.4-apache, `pdo_mysql`, `bcmath`, `opcache`, `mod_rewrite`, DocumentRoot → `public/`), **build** (Node 22 copiat, `composer install`, `npm ci`, `npm run build`, șterge `node_modules`), **app** (doar rezultatul, plus `entrypoint.sh` și un `.env` gol). |
| `docker/entrypoint.sh` | La fiecare pornire: `APP_KEY` (din `.env` sau generată o dată în `storage/app/.app_key`), `migrate --force`, seed doar dacă `users` e gol, copierea pozelor care lipsesc, `storage:link`, `optimize:clear`, apoi pornește Apache. |
| `docker-compose.yml` | `app` (port 8080, `env_file .env` opțional, `DB_HOST=mysql`, volumul `app-storage`, pornește după `mysql: service_healthy`) și `mysql` (8.4, port 3306, volumul `mysql-data`, healthcheck `mysqladmin ping`). |
| `.dockerignore` | Ce nu intră în imagine: `.git`, `.env`, `vendor`, `node_modules`, `build`, `docs` etc. |
| `.github/workflows/tests.yml` | Rularea testelor pe GitHub (CI). |

---

## 9. Testele

Testele sunt în `tests/Feature/` (Pest) și sunt **102** în total. Fiecare folosește `RefreshDatabase`, adică o bază SQLite goală, recreată pentru fiecare test.

- **`tests/TestCase.php`:**
  - **oprește testele** dacă baza nu e SQLite în memorie, ca să nu șteargă MySQL;
  - dezactivează Vite;
  - trimite `Accept-Language: ro`.
- **`tests/Pest.php`:** leagă `TestCase` și `RefreshDatabase` de toate testele Feature.

| Fișier | Ce verifică |
| --- | --- |
| `CatalogTest.php` | Catalogul se deschide; filtrul brand + preț maxim; mai multe branduri; filtrele de stoc, reducere și memorie; compatibilitatea cu un model; sortarea după preț; parametrii invalizi ignorați; pagina produsului după slug; produs inexistent → 404. |
| `FavoriteTest.php` | Vizitatorul e trimis la login; logat poate adăuga, iar a doua apăsare scoate produsul; lista favoritelor. |
| `CartTest.php` | Adăugarea crește `cartCount`; actualizarea și ștergerea; limita de stoc; produsul epuizat; livrarea sub și peste prag. |
| `CheckoutTest.php` | Vizitator → login; coș gol → coș; date lipsă → erori; metodă de plată invalidă; comanda validă creează comanda, produsele, scade stocul și golește coșul; livrarea de 50 lei; stoc insuficient → eroare, nicio comandă, stoc neschimbat. |
| `OrderTest.php` | Clientul își vede comanda; comanda altcuiva → **404**; „Comenzile mele” are doar comenzile lui; vizitator → login. |
| `AdminTest.php` | `/admin` → 404 pentru client sau vizitator, 200 pentru admin; CRUD produse (inclusiv poză), categorii, branduri, modele; tranzițiile de status (și cele interzise); stocul revine la anulare. |
| `AuthTest.php` | Înregistrarea; înregistrarea nu poate crea un admin; după parola corectă utilizatorul **nu** e încă logat (urmează codul); logout; parola greșită → eroare în română; profilul cere login; actualizarea profilului. |
| `SecurityTest.php` | Login complet (parolă + cod); codul păstrat ca hash și de unică folosință; după 5 coduri greșite nu mai merge nici cel corect; cod expirat; un cod nou cel mult o dată pe minut; pagina codului nu se deschide fără pasul 1; blocarea după 5 parole greșite; profilul ignoră `is_admin` și câmpurile 2FA; comanda nu poate fi atribuită altui utilizator; datele utilizatorului din pagini conțin doar ce se afișează; la comanda din admin pleacă doar numele și emailul clientului; text de tip SQL în căutare și în filtre tratat ca text sau ignorat; HTML / `<script>` într-un comentariu rămâne text (și în emailuri); antetele de securitate; `noindex` pe admin; emailurile despre comenzi (și lipsa lor fără acord). |
| `LocaleTest.php` | Româna implicit; limba din browser; `POST /limba` (cookie, sesiune, cont); limba necunoscută respinsă; mesajele, validarea și 404-ul în limba aleasă; emailul în limba clientului, nu a adminului. |
| `PagesAndAdminUsersTest.php` | Despre noi, Confidențialitate, lista de utilizatori pentru admin (fără parole) și detaliile unui utilizator. |
| `ErrorPagesTest.php` | O adresă inexistentă → pagina 404 în română; un produs inexistent → 404; un client pe `/admin` → 404 în română. |

---

## 10. Index invers: „unde găsesc…?”

| Caut… | Fișierele |
| --- | --- |
| prețul livrării / pragul de 1 000 lei | `app/Services/CartService.php` (constantele); afișat în `CartSummary.vue`, `Cart/Index.vue`, `Home.vue` |
| cum se plasează comanda | `CheckoutController@store`, `StoreOrderRequest.php`, `pages/Checkout/Create.vue` |
| scăderea și revenirea stocului | `CheckoutController@store` (`decrement`), `Admin/OrderController@update` (`increment` la anulare) |
| cine vede ce comandă | `app/Policies/OrderPolicy.php`, `OrderController@show` |
| protecția panoului de admin | `app/Http/Middleware/EnsureUserIsAdmin.php`, `routes/web.php` (grupul `admin`) |
| codul pe email (2FA) | `app/Services/TwoFactor.php`, `Auth/TwoFactorController.php`, `pages/Auth/TwoFactor.vue`, `emails/two-factor.blade.php` |
| limita de încercări la login | `Auth/LoginController@store` (RateLimiter), `routes/web.php` (`throttle`) |
| trimiterea emailurilor | `app/Services/Mailer.php`, `config/services.php`, `resources/views/emails/*` |
| SQL injection / căutarea cu LIKE | `Product::escapeLike()`, `ProductController@index`, `Admin/ProductController@index`, `Admin/UserController@index` |
| ce date despre utilizator ajung în browser | `User.php` (`#[Hidden]`), `HandleInertiaRequests::share()`, `Admin/UserController::COLUMNS` |
| filtrele din catalog | `ProductController@index` + `validFilters()`, `pages/Products/Index.vue`, `FiltersSidebar.vue`, `PriceRange.vue` |
| oferta zilei | `HomeController@index` (`dayOfYear`), `DealTile.vue` (cronometrul) |
| UI optimist | `composables/useOptimistic.ts`, `AddToCartButton.vue`, `FavoriteButton.vue`, `Cart/Index.vue` |
| skeleton loading | `composables/useNavigation.ts`, `skeletons/PageSkeleton.vue`, `CardSkeleton.vue`, `ProductImage.vue` |
| modul offline | `public/sw.js`, `public/offline.html`, `app.ts` (`applyOfflineConsent`), `OfflineBanner.vue` |
| cookies și acord | `composables/useConsent.ts`, `CookieConsent.vue`, `pages/Pages/Privacy.vue` |
| tema luminoasă / întunecată | `composables/useAppearance.ts`, `ThemeToggle.vue`, `resources/css/app.css` (`.dark`), scriptul din `app.blade.php` |
| limbile | `SetLocale.php`, `LocaleController.php`, `config/locales.php`, `lang/*`, `resources/js/i18n/*`, `LanguageSwitcher.vue` |
| paginile de eroare | `bootstrap/app.php` (`withExceptions`), `pages/Error.vue` |
| logo-ul și ecranul de încărcare | `LogoMark.vue`, `Logo.vue`, `app.blade.php` (`#splash`), `app.css` (`splash-*`), `public/icon*` |
| harta | `StoreMap.vue`, `config/shop.php` (`lat` / `lng`) |
| datele de test | `database/seeders/*`, `database/seeders/images/*` |
| rularea în Docker | `Dockerfile`, `docker-compose.yml`, `docker/entrypoint.sh` |
