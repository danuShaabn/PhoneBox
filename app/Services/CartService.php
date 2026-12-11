<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * Coșul de cumpărături, păstrat în sesiune.
 * În sesiune stă doar [product_id => cantitate]; prețurile se citesc mereu din baza de date.
 */
class CartService
{
    /** De la această sumă (lei) livrarea e gratuită. */
    public const FREE_SHIPPING_FROM = 1000;

    /** Costul livrării sub prag (lei). */
    public const SHIPPING_COST = 50;

    private const SESSION_KEY = 'cart';

    /**
     * Adaugă produsul în coș (sau mărește cantitatea, dacă e deja acolo).
     * Întoarce cantitatea finală, limitată la stocul disponibil.
     */
    public function add(Product $product, int $quantity = 1): int
    {
        $current = $this->items()[$product->id] ?? 0;

        return $this->update($product, $current + $quantity);
    }

    /**
     * Setează cantitatea exactă, limitată la stocul disponibil.
     * Dacă produsul nu mai e în stoc, e scos din coș și se întoarce 0.
     */
    public function update(Product $product, int $quantity): int
    {
        if ($product->stock === 0) {
            $this->remove($product);

            return 0;
        }

        $quantity = max(1, min($quantity, $product->stock));

        $items = $this->items();
        $items[$product->id] = $quantity;
        session()->put(self::SESSION_KEY, $items);

        return $quantity;
    }

    public function remove(Product $product): void
    {
        $items = $this->items();
        unset($items[$product->id]);
        session()->put(self::SESSION_KEY, $items);
    }

    /** @return array<int, int> [product_id => cantitate] */
    public function items(): array
    {
        return session()->get(self::SESSION_KEY, []);
    }

    /** Numărul total de bucăți din coș (afișat în navbar). */
    public function count(): int
    {
        return array_sum($this->items());
    }

    /**
     * Rândurile coșului: produsul, cantitatea și totalul pe rând.
     * Produsele șterse între timp din magazin sunt ignorate.
     *
     * @return Collection<int, array{product: Product, quantity: int, line_total: int}>
     */
    public function lines(): Collection
    {
        $items = $this->items();

        return Product::with('brand', 'category')
            ->whereIn('id', array_keys($items))
            ->get()
            ->map(fn (Product $product) => [
                'product' => $product,
                'quantity' => $items[$product->id],
                'line_total' => $product->price * $items[$product->id],
            ])
            ->values();
    }

    public function subtotal(): int
    {
        return $this->lines()->sum('line_total');
    }

    /** Livrarea: gratuită de la 1 000 lei, altfel 50 lei (0 dacă coșul e gol). */
    public function shipping(): int
    {
        $subtotal = $this->subtotal();

        if ($subtotal === 0 || $subtotal >= self::FREE_SHIPPING_FROM) {
            return 0;
        }

        return self::SHIPPING_COST;
    }

    public function total(): int
    {
        return $this->subtotal() + $this->shipping();
    }

    public function clear(): void
    {
        session()->forget(self::SESSION_KEY);
    }
}
