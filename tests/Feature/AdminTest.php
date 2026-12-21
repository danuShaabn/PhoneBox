<?php

use App\Enums\OrderStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\DeviceModel;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Providers\AppServiceProvider;
use Aws\CommandInterface;
use Aws\Result;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

/** O imagine PNG reală de 1×1 pixel (fără extensia GD, care lipsește uneori din PHP). */
function fakeImage(string $name = 'telefon.png'): UploadedFile
{
    return UploadedFile::fake()->createWithContent(
        $name,
        base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='),
    );
}

/** Datele valide pentru formularul de produs. */
function productData(array $overrides = []): array
{
    return [
        'name' => 'Galaxy S25',
        'slug' => '',
        'category_id' => Category::factory()->create()->id,
        'brand_id' => Brand::factory()->create()->id,
        'description' => 'Telefon nou de la Samsung.',
        'price' => 16999,
        'old_price' => null,
        'stock' => 10,
        'color' => 'Negru',
        'storage_gb' => 256,
        'is_featured' => true,
        'specs' => [['key' => 'Ecran', 'value' => '6,2"'], ['key' => 'Baterie', 'value' => '4000 mAh']],
        ...$overrides,
    ];
}

// --- Acces ---

test('pentru un non-admin, paginile de admin „nu există” (404)', function () {
    $this->actingAs(User::factory()->create())->get('/admin')->assertNotFound();
    $this->actingAs(User::factory()->create())->get('/admin/produse')->assertNotFound();
});

test('un vizitator pe /admin primește 404, nu e trimis la login', function () {
    $this->get('/admin')->assertNotFound();
    $this->get('/admin/comenzi')->assertNotFound();
});

test('un admin primește 200 pe dashboard', function () {
    Order::factory()->create(['total' => 500]);
    Order::factory()->create(['total' => 300, 'status' => OrderStatus::Cancelled]);
    Product::factory()->create(['stock' => 2]);
    Product::factory()->create(['stock' => 50]);

    $this->actingAs($this->admin)
        ->get('/admin')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dashboard')
            ->where('stats.ordersToday', 2)
            ->where('stats.ordersTotal', 2)
            ->where('stats.revenueTotal', 500) // comanda anulată nu intră în venituri
            ->has('lowStock', 1));
});

// --- Comenzi ---

test('adminul poate schimba statusul unei comenzi', function () {
    $order = Order::factory()->create();

    $this->actingAs($this->admin)
        ->patch("/admin/comenzi/{$order->id}", ['status' => 'confirmed'])
        ->assertSessionHas('success', 'Statusul comenzii: Confirmată');
    expect($order->fresh()->status)->toBe(OrderStatus::Confirmed);

    $this->patch("/admin/comenzi/{$order->id}", ['status' => 'shipped']);
    expect($order->fresh()->status)->toBe(OrderStatus::Shipped);
});

test('clientul vede statusul nou în comenzile lui', function () {
    $order = Order::factory()->create(['status' => OrderStatus::Confirmed]);

    $this->actingAs($this->admin)->patch("/admin/comenzi/{$order->id}", ['status' => 'shipped']);

    $this->actingAs($order->user)
        ->get('/comenzi')
        ->assertInertia(fn (Assert $page) => $page->where('orders.0.status_label', 'Expediată'));
});

test('statusul nu poate sări pași și nu se schimbă după livrare', function () {
    $new = Order::factory()->create();
    $delivered = Order::factory()->create(['status' => OrderStatus::Delivered]);

    $this->actingAs($this->admin)
        ->patch("/admin/comenzi/{$new->id}", ['status' => 'delivered'])
        ->assertSessionHas('error');
    $this->patch("/admin/comenzi/{$delivered->id}", ['status' => 'cancelled'])
        ->assertSessionHas('error');

    expect($new->fresh()->status)->toBe(OrderStatus::New)
        ->and($delivered->fresh()->status)->toBe(OrderStatus::Delivered);
});

test('un status inexistent e respins', function () {
    $order = Order::factory()->create();

    $this->actingAs($this->admin)
        ->patch("/admin/comenzi/{$order->id}", ['status' => 'pierdută'])
        ->assertSessionHasErrors('status');
});

test('la anularea comenzii produsele se întorc în stoc', function () {
    $product = Product::factory()->create(['stock' => 3]);
    $order = Order::factory()->create();
    OrderItem::factory()->for($order)->for($product)->create(['quantity' => 2]);

    $this->actingAs($this->admin)->patch("/admin/comenzi/{$order->id}", ['status' => 'cancelled']);

    expect($product->fresh()->stock)->toBe(5);
});

test('lista de comenzi se filtrează după status', function () {
    Order::factory()->create();
    $shipped = Order::factory()->create(['status' => OrderStatus::Shipped]);

    $this->actingAs($this->admin)
        ->get('/admin/comenzi?status=shipped')
        ->assertInertia(fn (Assert $page) => $page
            ->has('orders.data', 1)
            ->where('orders.data.0.id', $shipped->id));
});

test('un non-admin nu poate schimba statusul', function () {
    $order = Order::factory()->create();

    $this->actingAs($order->user)
        ->patch("/admin/comenzi/{$order->id}", ['status' => 'confirmed'])
        ->assertNotFound();
});

// --- Produse ---

test('adminul adaugă un produs cu imagine, specificații și compatibilități', function () {
    Storage::fake('public');
    $model = DeviceModel::factory()->create();

    $this->actingAs($this->admin)
        ->post('/admin/produse', productData([
            'image' => fakeImage(),
            'device_model_ids' => [$model->id],
        ]))
        ->assertRedirect('/admin/produse')
        ->assertSessionHasNoErrors();

    $product = Product::sole();
    expect($product)
        ->slug->toBe('galaxy-s25') // generat din nume
        ->specs->toBe(['Ecran' => '6,2"', 'Baterie' => '4000 mAh'])
        ->is_featured->toBeTrue()
        ->and($product->deviceModels->pluck('id')->all())->toBe([$model->id]);
    Storage::disk('public')->assertExists($product->image);
    expect($product->image)->toStartWith('products/');
});

test('url-ul imaginii produsului folosește url-ul public configurat pentru storage', function () {
    config([
        'filesystems.public_disk_driver' => 'r2',
        'filesystems.disks.public.driver' => 's3',
        'filesystems.disks.public.root' => null,
        'filesystems.disks.public.key' => 'test-key',
        'filesystems.disks.public.secret' => 'test-secret',
        'filesystems.disks.public.region' => 'auto',
        'filesystems.disks.public.bucket' => 'phonebox',
        'filesystems.disks.public.url' => 'https://images.example.test',
        'filesystems.disks.public.endpoint' => 'https://account.r2.cloudflarestorage.com',
        'filesystems.disks.public.throw' => true,
    ]);
    Storage::forgetDisk('public');
    (new AppServiceProvider(app()))->boot();

    $commandSent = null;
    Storage::disk('public')->getClient()->getHandlerList()->setHandler(
        static function (CommandInterface $command, $request = null) use (&$commandSent): PromiseInterface {
            $commandSent = $command;

            return Create::promiseFor(new Result);
        },
    );
    expect(Storage::disk('public')->put('products/phone.jpg', 'image'))->toBeTrue();

    $product = Product::factory()->create(['image' => 'products/phone.jpg']);

    expect($product->image_url)->toBe('https://images.example.test/products/phone.jpg');
    expect(Storage::disk('public')->getClient()->getHandlerList()->hasMiddleware('remove-r2-acl'))->toBeTrue();
    expect(isset($commandSent['ACL']))->toBeFalse();
});

test('validarea produsului dă erori pentru câmpuri lipsă și preț vechi greșit', function () {
    $this->actingAs($this->admin)
        ->post('/admin/produse', productData(['name' => '', 'price' => 1000, 'old_price' => 900]))
        ->assertSessionHasErrors(['name', 'old_price']);

    expect(Product::count())->toBe(0);
});

test('adminul editează un produs și îi înlocuiește imaginea', function () {
    Storage::fake('public');
    $old = fakeImage('vechi.png')->store('products', 'public');
    $product = Product::factory()->create(['image' => $old]);

    $this->actingAs($this->admin)
        ->put("/admin/produse/{$product->id}", productData([
            'name' => 'Nume nou',
            'slug' => $product->slug,
            'image' => fakeImage('nou.png'),
        ]))
        ->assertSessionHasNoErrors();

    $product->refresh();
    expect($product->name)->toBe('Nume nou');
    Storage::disk('public')->assertMissing($old);
    Storage::disk('public')->assertExists($product->image);
});

test('adminul șterge un produs, iar comenzile vechi îi păstrează numele', function () {
    $product = Product::factory()->create(['name' => 'Produs vechi']);
    $item = OrderItem::factory()->for($product)->create(['product_name' => 'Produs vechi']);

    $this->actingAs($this->admin)->delete("/admin/produse/{$product->id}");

    expect(Product::count())->toBe(0)
        ->and($item->fresh())->product_id->toBeNull()->product_name->toBe('Produs vechi');
});

// --- Categorii, branduri, modele ---

test('adminul adaugă și redenumește o categorie, iar slug-ul rămâne același', function () {
    $this->actingAs($this->admin)
        ->post('/admin/categorii', ['name' => 'Smartwatch-uri', 'color' => 'sky'])
        ->assertSessionHasNoErrors();

    $category = Category::sole();
    expect($category->slug)->toBe('smartwatch-uri');

    $this->patch("/admin/categorii/{$category->id}", ['name' => 'Ceasuri', 'color' => 'mint']);

    expect($category->fresh())->name->toBe('Ceasuri')->slug->toBe('smartwatch-uri')->color->toBe('mint');
});

test('o categorie cu produse nu poate fi ștearsă', function () {
    $product = Product::factory()->create();

    $this->actingAs($this->admin)
        ->delete("/admin/categorii/{$product->category_id}")
        ->assertSessionHas('error');

    expect(Category::count())->toBe(1)->and(Product::count())->toBe(1);
});

test('o categorie goală poate fi ștearsă', function () {
    $category = Category::factory()->create();

    $this->actingAs($this->admin)->delete("/admin/categorii/{$category->id}");

    expect(Category::count())->toBe(0);
});

test('numele categoriilor și brandurilor trebuie să fie unice', function () {
    Category::factory()->create(['name' => 'Huse']);
    Brand::factory()->create(['name' => 'Apple']);

    $this->actingAs($this->admin)
        ->post('/admin/categorii', ['name' => 'Huse', 'color' => 'peach'])
        ->assertSessionHasErrors('name');
    $this->post('/admin/branduri', ['name' => 'Apple'])->assertSessionHasErrors('name');
});

test('adminul gestionează brandurile și modelele', function () {
    $this->actingAs($this->admin)->post('/admin/branduri', ['name' => 'OnePlus']);
    $brand = Brand::sole();
    expect($brand->slug)->toBe('oneplus');

    $this->post('/admin/modele', ['brand_id' => $brand->id, 'name' => 'OnePlus 13'])->assertSessionHasNoErrors();
    $model = DeviceModel::sole();

    // brandul cu modele nu poate fi șters
    $this->delete("/admin/branduri/{$brand->id}")->assertSessionHas('error');

    $this->patch("/admin/modele/{$model->id}", ['brand_id' => $brand->id, 'name' => 'OnePlus 13R']);
    expect($model->fresh()->name)->toBe('OnePlus 13R');

    $this->delete("/admin/modele/{$model->id}");
    $this->delete("/admin/branduri/{$brand->id}");
    expect(DeviceModel::count())->toBe(0)->and(Brand::count())->toBe(0);
});
