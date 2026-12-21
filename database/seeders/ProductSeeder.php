<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\DeviceModel;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Http\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class ProductSeeder extends Seeder
{
    /**
     * Fiecare produs e un array simplu. Câmpuri opționale:
     * old_price (preț vechi, pentru reducere), color, storage_gb, specs,
     * is_featured și models: la accesorii, modelele de telefon compatibile;
     * la telefoane, modelul telefonului (ca să găsim accesoriile potrivite).
     */
    public function run(): void
    {
        $products = [...$this->phones(), ...$this->accessories()];

        // id-urile categoriilor, brandurilor și modelelor, după slug / nume
        $categories = Category::pluck('id', 'slug');
        $brands = Brand::pluck('id', 'slug');
        $models = DeviceModel::pluck('id', 'name');

        // pornim cu folderul de poze gol (altfel rămân fișierele de la seed-ul anterior)
        Storage::disk('public')->deleteDirectory('products');

        foreach ($products as $index => $data) {
            $product = Product::create([
                'category_id' => $categories[$data['category']],
                'brand_id' => $brands[$data['brand']],
                'name' => $data['name'],
                'slug' => Str::slug($data['name']),
                'description' => $data['description'],
                'price' => $data['price'],
                'old_price' => $data['old_price'] ?? null,
                'stock' => $data['stock'],
                'color' => $data['color'] ?? null,
                'storage_gb' => $data['storage_gb'] ?? null,
                'specs' => $data['specs'] ?? null,
                'is_featured' => $data['is_featured'] ?? false,
                'image' => $this->copyImage(Str::slug($data['name'])),
            ]);

            // date de creare diferite, ca sortarea „cele mai noi” să aibă sens
            $product->forceFill(['created_at' => now()->subDays(count($products) - $index)])->save();

            /** @var list<string> $modelNames */
            $modelNames = $data['models'] ?? [];
            $compatible = collect($modelNames)->map(fn (string $name) => $models[$name]);
            $product->deviceModels()->attach($compatible);
        }
    }

    /**
     * Copiază poza produsului din database/seeders/images/<slug>.jpg în
     * storage/app/public/products și întoarce calea salvată în baza de date.
     * Pozele sunt de pe Pexels (licență liberă); sursele sunt în images/sources.json.
     */
    private function copyImage(string $slug): ?string
    {
        $source = database_path("seeders/images/{$slug}.jpg");

        if (! file_exists($source)) {
            return null;
        }

        $path = Storage::disk('public')->putFileAs('products', new File($source), "{$slug}.jpg");

        if ($path === false) {
            throw new RuntimeException("Could not store the seeded image for product {$slug}.");
        }

        return $path;
    }

    /** @return array<int, array<string, mixed>> */
    private function phones(): array
    {
        return [
            [
                'category' => 'telefoane', 'brand' => 'apple',
                'name' => 'iPhone 16 Pro 256 GB Titan natural',
                'description' => 'Carcasă din titan, cip A18 Pro și butonul Camera Control. Ecran mare cu ProMotion de 120 Hz și sistem de camere Pro cu zoom optic 5x.',
                'price' => 27999, 'stock' => 8, 'color' => 'Gri', 'storage_gb' => 256, 'models' => ['iPhone 16 Pro'], 'is_featured' => true,
                'specs' => ['Ecran' => '6,3" Super Retina XDR, 120 Hz', 'Cameră' => '48 MP + 48 MP + 12 MP (5x)', 'Baterie' => '3582 mAh', 'Memorie' => '256 GB'],
            ],
            [
                'category' => 'telefoane', 'brand' => 'apple',
                'name' => 'iPhone 16 128 GB Negru',
                'description' => 'Cipul A18, butonul Action și Camera Control. O alegere echilibrată pentru fiecare zi.',
                'price' => 18999, 'old_price' => 19999, 'stock' => 12, 'color' => 'Negru', 'storage_gb' => 128, 'models' => ['iPhone 16'],
                'specs' => ['Ecran' => '6,1" Super Retina XDR', 'Cameră' => '48 MP + 12 MP', 'Baterie' => '3561 mAh', 'Memorie' => '128 GB'],
            ],
            [
                'category' => 'telefoane', 'brand' => 'apple',
                'name' => 'iPhone 16 256 GB Albastru',
                'description' => 'Cipul A18, butonul Action și Camera Control, în nuanța ultramarin.',
                'price' => 21499, 'stock' => 6, 'color' => 'Albastru', 'storage_gb' => 256, 'models' => ['iPhone 16'],
                'specs' => ['Ecran' => '6,1" Super Retina XDR', 'Cameră' => '48 MP + 12 MP', 'Baterie' => '3561 mAh', 'Memorie' => '256 GB'],
            ],
            [
                'category' => 'telefoane', 'brand' => 'apple',
                'name' => 'iPhone 15 128 GB Roz',
                'description' => 'Dynamic Island, cameră principală de 48 MP și port USB-C.',
                'price' => 15499, 'old_price' => 16999, 'stock' => 10, 'color' => 'Roz', 'storage_gb' => 128, 'models' => ['iPhone 15'],
                'specs' => ['Ecran' => '6,1" Super Retina XDR', 'Cameră' => '48 MP + 12 MP', 'Baterie' => '3349 mAh', 'Memorie' => '128 GB'],
            ],
            [
                'category' => 'telefoane', 'brand' => 'apple',
                'name' => 'iPhone 15 Pro 256 GB Albastru',
                'description' => 'Primul iPhone din titan, cu cipul A17 Pro și butonul Action.',
                'price' => 21999, 'old_price' => 24999, 'stock' => 3, 'color' => 'Albastru', 'storage_gb' => 256, 'models' => ['iPhone 15 Pro'],
                'specs' => ['Ecran' => '6,1" Super Retina XDR, 120 Hz', 'Cameră' => '48 MP + 12 MP + 12 MP (3x)', 'Baterie' => '3274 mAh', 'Memorie' => '256 GB'],
            ],
            [
                'category' => 'telefoane', 'brand' => 'samsung',
                'name' => 'Galaxy S24 Ultra 512 GB Gri',
                'description' => 'Cadru din titan, S Pen integrat și cameră de 200 MP. Galaxy AI pentru traduceri și editare foto.',
                'price' => 25999, 'old_price' => 28999, 'stock' => 5, 'color' => 'Gri', 'storage_gb' => 512, 'models' => ['Galaxy S24 Ultra'], 'is_featured' => true,
                'specs' => ['Ecran' => '6,8" Dynamic AMOLED 2X, 120 Hz', 'Cameră' => '200 MP + 50 MP + 12 MP + 10 MP', 'Baterie' => '5000 mAh', 'Memorie' => '512 GB'],
            ],
            [
                'category' => 'telefoane', 'brand' => 'samsung',
                'name' => 'Galaxy S24 256 GB Negru',
                'description' => 'Compact și puternic, cu ecran de 120 Hz și funcțiile Galaxy AI.',
                'price' => 15999, 'stock' => 2, 'color' => 'Negru', 'storage_gb' => 256, 'models' => ['Galaxy S24'],
                'specs' => ['Ecran' => '6,2" Dynamic AMOLED 2X, 120 Hz', 'Cameră' => '50 MP + 12 MP + 10 MP', 'Baterie' => '4000 mAh', 'Memorie' => '256 GB'],
            ],
            [
                'category' => 'telefoane', 'brand' => 'samsung',
                'name' => 'Galaxy A55 128 GB Albastru',
                'description' => 'Ramă din metal, sticlă Gorilla Glass Victus+ și rezistență la apă IP67.',
                'price' => 7499, 'old_price' => 7999, 'stock' => 15, 'color' => 'Albastru', 'storage_gb' => 128, 'models' => ['Galaxy A55'],
                'specs' => ['Ecran' => '6,6" Super AMOLED, 120 Hz', 'Cameră' => '50 MP + 12 MP + 5 MP', 'Baterie' => '5000 mAh', 'Memorie' => '128 GB'],
            ],
            [
                'category' => 'telefoane', 'brand' => 'samsung',
                'name' => 'Galaxy A55 256 GB Mov',
                'description' => 'Ramă din metal, sticlă Gorilla Glass Victus+ și rezistență la apă IP67.',
                'price' => 8299, 'stock' => 9, 'color' => 'Mov', 'storage_gb' => 256, 'models' => ['Galaxy A55'],
                'specs' => ['Ecran' => '6,6" Super AMOLED, 120 Hz', 'Cameră' => '50 MP + 12 MP + 5 MP', 'Baterie' => '5000 mAh', 'Memorie' => '256 GB'],
            ],
            [
                'category' => 'telefoane', 'brand' => 'xiaomi',
                'name' => 'Redmi Note 13 Pro 256 GB Negru',
                'description' => 'Cameră de 200 MP cu stabilizare optică și încărcare rapidă de 67 W.',
                'price' => 5999, 'old_price' => 6499, 'stock' => 20, 'color' => 'Negru', 'storage_gb' => 256, 'models' => ['Redmi Note 13 Pro'],
                'specs' => ['Ecran' => '6,67" AMOLED, 120 Hz', 'Cameră' => '200 MP + 8 MP + 2 MP', 'Baterie' => '5000 mAh', 'Memorie' => '256 GB'],
            ],
            [
                'category' => 'telefoane', 'brand' => 'xiaomi',
                'name' => 'Redmi Note 13 128 GB Verde',
                'description' => 'Ecran AMOLED de 120 Hz și baterie pentru două zile, la un preț accesibil.',
                'price' => 3799, 'stock' => 25, 'color' => 'Verde', 'storage_gb' => 128, 'models' => ['Redmi Note 13'],
                'specs' => ['Ecran' => '6,67" AMOLED, 120 Hz', 'Cameră' => '108 MP + 8 MP + 2 MP', 'Baterie' => '5000 mAh', 'Memorie' => '128 GB'],
            ],
            [
                'category' => 'telefoane', 'brand' => 'xiaomi',
                'name' => 'Xiaomi 14T 512 GB Gri',
                'description' => 'Camere co-dezvoltate cu Leica și procesor MediaTek Dimensity 8300-Ultra.',
                'price' => 10999, 'stock' => 7, 'color' => 'Gri', 'storage_gb' => 512,
                'specs' => ['Ecran' => '6,67" AMOLED, 144 Hz', 'Cameră' => '50 MP + 50 MP + 12 MP', 'Baterie' => '5000 mAh', 'Memorie' => '512 GB'],
            ],
            [
                'category' => 'telefoane', 'brand' => 'google',
                'name' => 'Pixel 9 128 GB Negru',
                'description' => 'Cipul Google Tensor G4 și cele mai bune funcții AI de la Google, direct pe telefon.',
                'price' => 14999, 'stock' => 6, 'color' => 'Negru', 'storage_gb' => 128, 'models' => ['Pixel 9'], 'is_featured' => true,
                'specs' => ['Ecran' => '6,3" Actua OLED, 120 Hz', 'Cameră' => '50 MP + 48 MP', 'Baterie' => '4700 mAh', 'Memorie' => '128 GB'],
            ],
            [
                'category' => 'telefoane', 'brand' => 'google',
                'name' => 'Pixel 8 128 GB Verde',
                'description' => 'Fotografii excelente cu Magic Editor și 7 ani de actualizări garantate.',
                'price' => 10499, 'old_price' => 11999, 'stock' => 0, 'color' => 'Verde', 'storage_gb' => 128, 'models' => ['Pixel 8'],
                'specs' => ['Ecran' => '6,2" Actua OLED, 120 Hz', 'Cameră' => '50 MP + 12 MP', 'Baterie' => '4575 mAh', 'Memorie' => '128 GB'],
            ],
            [
                'category' => 'telefoane', 'brand' => 'google',
                'name' => 'Pixel 9 Pro 256 GB Alb',
                'description' => 'Triplă cameră Pro cu zoom optic 5x și ecran Super Actua de 6,3".',
                'price' => 19999, 'stock' => 4, 'color' => 'Alb', 'storage_gb' => 256,
                'specs' => ['Ecran' => '6,3" Super Actua LTPO, 120 Hz', 'Cameră' => '50 MP + 48 MP + 48 MP (5x)', 'Baterie' => '4700 mAh', 'Memorie' => '256 GB'],
            ],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function accessories(): array
    {
        $iphones = ['iPhone 15', 'iPhone 15 Pro', 'iPhone 16', 'iPhone 16 Pro'];
        $samsungs = ['Galaxy S24', 'Galaxy S24 Ultra', 'Galaxy A55'];
        $usbC = [...$iphones, ...$samsungs, 'Redmi Note 13', 'Redmi Note 13 Pro', 'Pixel 8', 'Pixel 9'];

        return [
            // Huse
            [
                'category' => 'huse', 'brand' => 'apple', 'name' => 'Husă silicon MagSafe iPhone 15 Albastră',
                'description' => 'Silicon moale la atingere, cu magneți MagSafe integrați.',
                'price' => 899, 'stock' => 14, 'color' => 'Albastru', 'models' => ['iPhone 15'],
                'specs' => ['Material' => 'Silicon', 'MagSafe' => 'Da'],
            ],
            [
                'category' => 'huse', 'brand' => 'apple', 'name' => 'Husă silicon MagSafe iPhone 16 Neagră',
                'description' => 'Silicon moale la atingere, cu magneți MagSafe integrați.',
                'price' => 949, 'stock' => 11, 'color' => 'Negru', 'models' => ['iPhone 16'],
                'specs' => ['Material' => 'Silicon', 'MagSafe' => 'Da'],
            ],
            [
                'category' => 'huse', 'brand' => 'apple', 'name' => 'Husă transparentă MagSafe iPhone 16 Pro',
                'description' => 'Policarbonat transparent care nu se îngălbenește în timp.',
                'price' => 949, 'stock' => 4, 'color' => 'Alb', 'models' => ['iPhone 16 Pro'],
                'specs' => ['Material' => 'Policarbonat', 'MagSafe' => 'Da'],
            ],
            [
                'category' => 'huse', 'brand' => 'samsung', 'name' => 'Husă Silicone Case Galaxy S24 Mov',
                'description' => 'Husă oficială Samsung din silicon, cu interior din microfibră.',
                'price' => 449, 'old_price' => 549, 'stock' => 9, 'color' => 'Mov', 'models' => ['Galaxy S24'],
                'specs' => ['Material' => 'Silicon'],
            ],
            [
                'category' => 'huse', 'brand' => 'samsung', 'name' => 'Husă Smart View Galaxy S24 Ultra Neagră',
                'description' => 'Husă tip carte cu fereastră pentru notificări și ceas.',
                'price' => 899, 'stock' => 5, 'color' => 'Negru', 'models' => ['Galaxy S24 Ultra'],
                'specs' => ['Material' => 'Piele ecologică', 'Tip' => 'Carte'],
            ],
            [
                'category' => 'huse', 'brand' => 'samsung', 'name' => 'Husă Clear Case Galaxy A55',
                'description' => 'Husă transparentă subțire, cu margini întărite.',
                'price' => 299, 'stock' => 18, 'color' => 'Alb', 'models' => ['Galaxy A55'],
                'specs' => ['Material' => 'TPU'],
            ],
            [
                'category' => 'huse', 'brand' => 'xiaomi', 'name' => 'Husă silicon Redmi Note 13 Pro Neagră',
                'description' => 'Protecție simplă și subțire, cu decupaje precise.',
                'price' => 199, 'stock' => 22, 'color' => 'Negru', 'models' => ['Redmi Note 13 Pro'],
                'specs' => ['Material' => 'Silicon'],
            ],
            [
                'category' => 'huse', 'brand' => 'google', 'name' => 'Husă Pixel 9 Gri',
                'description' => 'Husă oficială Google, din silicon reciclat.',
                'price' => 699, 'stock' => 3, 'color' => 'Gri', 'models' => ['Pixel 9'],
                'specs' => ['Material' => 'Silicon reciclat'],
            ],

            // Folii
            [
                'category' => 'folii', 'brand' => 'baseus', 'name' => 'Folie sticlă iPhone 15 / 15 Pro',
                'description' => 'Sticlă securizată 9H, cu ramă de aplicare inclusă în cutie.',
                'price' => 249, 'stock' => 30, 'models' => ['iPhone 15', 'iPhone 15 Pro'],
                'specs' => ['Duritate' => '9H', 'Bucăți' => '2'],
            ],
            [
                'category' => 'folii', 'brand' => 'baseus', 'name' => 'Folie sticlă iPhone 16 / 16 Pro',
                'description' => 'Sticlă securizată 9H, cu ramă de aplicare inclusă în cutie.',
                'price' => 279, 'old_price' => 349, 'stock' => 26, 'models' => ['iPhone 16', 'iPhone 16 Pro'],
                'specs' => ['Duritate' => '9H', 'Bucăți' => '2'],
            ],
            [
                'category' => 'folii', 'brand' => 'samsung', 'name' => 'Folie protecție Galaxy S24 Ultra',
                'description' => 'Folie oficială anti-reflex, compatibilă cu senzorul de amprentă.',
                'price' => 399, 'stock' => 8, 'models' => ['Galaxy S24 Ultra'],
                'specs' => ['Tip' => 'Anti-reflex'],
            ],
            [
                'category' => 'folii', 'brand' => 'baseus', 'name' => 'Folie sticlă Galaxy A55',
                'description' => 'Sticlă securizată cu acoperire oleofobă împotriva amprentelor.',
                'price' => 179, 'stock' => 19, 'models' => ['Galaxy A55'],
                'specs' => ['Duritate' => '9H'],
            ],
            [
                'category' => 'folii', 'brand' => 'xiaomi', 'name' => 'Folie sticlă Redmi Note 13 / 13 Pro',
                'description' => 'Sticlă securizată cu margini rotunjite 2.5D.',
                'price' => 149, 'stock' => 2, 'models' => ['Redmi Note 13', 'Redmi Note 13 Pro'],
                'specs' => ['Duritate' => '9H'],
            ],

            // Încărcătoare, cabluri și power bank-uri
            [
                'category' => 'incarcatoare', 'brand' => 'apple', 'name' => 'Încărcător Apple USB-C 20 W',
                'description' => 'Încărcare rapidă pentru iPhone: 50% în aproximativ 30 de minute.',
                'price' => 499, 'stock' => 25, 'color' => 'Alb', 'models' => $iphones,
                'specs' => ['Putere' => '20 W', 'Port' => 'USB-C'],
            ],
            [
                'category' => 'incarcatoare', 'brand' => 'apple', 'name' => 'Încărcător MagSafe 1 m',
                'description' => 'Încărcare wireless magnetică de până la 25 W.',
                'price' => 899, 'stock' => 7, 'color' => 'Alb', 'models' => $iphones,
                'specs' => ['Putere' => 'până la 25 W', 'Tip' => 'Wireless'],
            ],
            [
                'category' => 'incarcatoare', 'brand' => 'samsung', 'name' => 'Încărcător Samsung Super Fast 45 W',
                'description' => 'Super Fast Charging 2.0 pentru telefoanele Galaxy.',
                'price' => 699, 'old_price' => 799, 'stock' => 12, 'color' => 'Negru', 'models' => $samsungs,
                'specs' => ['Putere' => '45 W', 'Port' => 'USB-C'],
            ],
            [
                'category' => 'incarcatoare', 'brand' => 'anker', 'name' => 'Anker Nano 30 W',
                'description' => 'Încărcător compact cu tehnologie GaN, cât o cutie de chibrituri.',
                'price' => 449, 'stock' => 16, 'color' => 'Alb', 'models' => $usbC,
                'specs' => ['Putere' => '30 W', 'Port' => 'USB-C'],
            ],
            [
                'category' => 'incarcatoare', 'brand' => 'anker', 'name' => 'Anker Prime 100 W GaN 3 porturi',
                'description' => 'Încarcă simultan laptopul, telefonul și căștile.',
                'price' => 1499, 'stock' => 4, 'color' => 'Negru', 'models' => $usbC,
                'specs' => ['Putere' => '100 W', 'Porturi' => '2× USB-C, 1× USB-A'],
            ],
            [
                'category' => 'incarcatoare', 'brand' => 'anker', 'name' => 'Cablu Anker USB-C la USB-C 1 m',
                'description' => 'Cablu împletit, rezistent la peste 10 000 de îndoiri.',
                'price' => 199, 'stock' => 40, 'color' => 'Negru', 'models' => $usbC,
                'specs' => ['Lungime' => '1 m', 'Putere' => '60 W'],
            ],
            [
                'category' => 'incarcatoare', 'brand' => 'baseus', 'name' => 'Cablu Baseus USB-C 100 W 2 m',
                'description' => 'Cablu lung cu încărcare rapidă de până la 100 W.',
                'price' => 249, 'stock' => 33, 'color' => 'Alb', 'models' => $usbC,
                'specs' => ['Lungime' => '2 m', 'Putere' => '100 W'],
            ],
            [
                'category' => 'incarcatoare', 'brand' => 'anker', 'name' => 'Power bank Anker MagSafe 10 000 mAh',
                'description' => 'Se prinde magnetic de iPhone și are suport rabatabil.',
                'price' => 1199, 'old_price' => 1399, 'stock' => 6, 'color' => 'Mov', 'models' => $iphones,
                'specs' => ['Capacitate' => '10 000 mAh', 'Putere' => '27 W'],
            ],
            [
                'category' => 'incarcatoare', 'brand' => 'xiaomi', 'name' => 'Power bank Xiaomi 20 000 mAh 22,5 W',
                'description' => 'Capacitate mare pentru 4–5 încărcări complete ale telefonului.',
                'price' => 599, 'stock' => 14, 'color' => 'Negru',
                'specs' => ['Capacitate' => '20 000 mAh', 'Putere' => '22,5 W'],
            ],
            [
                'category' => 'incarcatoare', 'brand' => 'baseus', 'name' => 'Power bank Baseus 20 000 mAh 65 W',
                'description' => 'Destul de puternic cât să încarce și un laptop.',
                'price' => 1099, 'stock' => 5, 'color' => 'Gri',
                'specs' => ['Capacitate' => '20 000 mAh', 'Putere' => '65 W'],
            ],

            // Căști
            [
                'category' => 'casti', 'brand' => 'apple', 'name' => 'AirPods Pro 2 USB-C',
                'description' => 'Anulare activă a zgomotului de două ori mai bună și sunet spațial personalizat.',
                'price' => 4999, 'old_price' => 5499, 'stock' => 10, 'color' => 'Alb', 'is_featured' => true,
                'specs' => ['Autonomie' => 'până la 30 h cu carcasa', 'ANC' => 'Da'],
            ],
            [
                'category' => 'casti', 'brand' => 'apple', 'name' => 'AirPods 4',
                'description' => 'Design nou, mai confortabil, cu carcasă USB-C.',
                'price' => 2999, 'stock' => 12, 'color' => 'Alb',
                'specs' => ['Autonomie' => 'până la 30 h cu carcasa', 'ANC' => 'Nu'],
            ],
            [
                'category' => 'casti', 'brand' => 'samsung', 'name' => 'Galaxy Buds3 Pro',
                'description' => 'Sunet Hi-Fi pe 24 de biți și anulare adaptivă a zgomotului.',
                'price' => 3999, 'old_price' => 4499, 'stock' => 7, 'color' => 'Gri',
                'specs' => ['Autonomie' => 'până la 26 h cu carcasa', 'ANC' => 'Da'],
            ],
            [
                'category' => 'casti', 'brand' => 'samsung', 'name' => 'Galaxy Buds FE',
                'description' => 'Căști accesibile cu anulare activă a zgomotului.',
                'price' => 1499, 'stock' => 13, 'color' => 'Negru',
                'specs' => ['Autonomie' => 'până la 21 h cu carcasa', 'ANC' => 'Da'],
            ],
            [
                'category' => 'casti', 'brand' => 'xiaomi', 'name' => 'Redmi Buds 6 Pro',
                'description' => 'Anulare a zgomotului de până la 55 dB și codec LDAC.',
                'price' => 1299, 'stock' => 15, 'color' => 'Negru',
                'specs' => ['Autonomie' => 'până la 36 h cu carcasa', 'ANC' => 'Da'],
            ],
            [
                'category' => 'casti', 'brand' => 'anker', 'name' => 'Soundcore Liberty 4 NC',
                'description' => 'Anulare adaptivă a zgomotului și până la 50 de ore de muzică.',
                'price' => 1599, 'old_price' => 1899, 'stock' => 9, 'color' => 'Albastru',
                'specs' => ['Autonomie' => 'până la 50 h cu carcasa', 'ANC' => 'Da'],
            ],
            [
                'category' => 'casti', 'brand' => 'google', 'name' => 'Pixel Buds Pro 2',
                'description' => 'Cipul Tensor A1 pentru anulare a zgomotului și integrare cu Gemini.',
                'price' => 4299, 'stock' => 0, 'color' => 'Verde',
                'specs' => ['Autonomie' => 'până la 30 h cu carcasa', 'ANC' => 'Da'],
            ],
        ];
    }
}
