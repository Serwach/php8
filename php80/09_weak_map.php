<?php declare(strict_types=1);
// Wymaga: PHP 8.0+

echo "=== PHP 8.0: WeakMap ===\n\n";

// WeakMap — mapa obiekt→wartość, która NIE BLOKUJE garbage collectora
// Gdy obiekt jest usuwany (refcount = 0) → jego wpis z WeakMap znika automatycznie

// Przed PHP 8.0 mieliśmy WeakReference (PHP 7.4) — tylko referencja, nie mapa
// SplObjectStorage blokuje GC (obiekt pozostaje w pamięci)

class Product {
    public function __construct(
        public readonly int    $id,
        public readonly string $sku,
    ) {}
}

class ComputedPriceCache {
    private WeakMap $cache;

    public function __construct() {
        $this->cache = new WeakMap();
    }

    // Droga obliczeniowo operacja — cachujemy wynik
    public function getComputedPrice(Product $product): float {
        if (!isset($this->cache[$product])) {
            echo "  [cache MISS] obliczam cenę dla {$product->sku}...\n";
            // symulacja drogiej operacji (zapytanie DB, przelicznik walut itp.)
            $this->cache[$product] = $product->id * 10.0 + 99.99;
        } else {
            echo "  [cache HIT]  zwracam z cache dla {$product->sku}\n";
        }
        return $this->cache[$product];
    }

    public function cacheSize(): int {
        return count($this->cache);
    }
}

$cache = new ComputedPriceCache();

echo "--- Podstawowe użycie WeakMap ---\n";
$p1 = new Product(1, 'LAPTOP');
$p2 = new Product(2, 'MOUSE');
$p3 = new Product(3, 'KEYBOARD');

// Pierwsze wywołanie — miss
$price1a = $cache->getComputedPrice($p1);
$price2a = $cache->getComputedPrice($p2);

// Drugie wywołanie — hit z cache
$price1b = $cache->getComputedPrice($p1);
$price2b = $cache->getComputedPrice($p2);

echo "\nCeny: LAPTOP={$price1b}, MOUSE={$price2b}\n";
echo "Rozmiar cache: " . $cache->cacheSize() . "\n\n";

// --- Demonstracja: GC usuwa wpis z WeakMap ---
echo "--- GC + WeakMap (auto cleanup) ---\n";
echo "Cache przed unset(): " . $cache->cacheSize() . " wpisów\n";

// Dodaj p3 do cache
$cache->getComputedPrice($p3);
echo "Cache po dodaniu p3: " . $cache->cacheSize() . " wpisów\n";

// Usuń jedyną referencję do $p3 — GC może go zebrać
unset($p3);
gc_collect_cycles(); // wymuś GC

echo "Cache po unset(\$p3) + GC: " . $cache->cacheSize() . " wpisów\n";
echo "(wpis p3 zniknął automatycznie — bez żadnego manualnego czyszczenia)\n\n";

// --- Porównanie z SplObjectStorage ---
echo "--- WeakMap vs SplObjectStorage ---\n";

$storage = new \SplObjectStorage();
$weakMap = new WeakMap();

{
    $tempProduct = new Product(99, 'TEMP');
    $storage[$tempProduct] = 'dane ze SplObjectStorage';
    $weakMap[$tempProduct] = 'dane z WeakMap';

    echo "W bloku: storage={$storage->count()}, weakmap=" . count($weakMap) . "\n";
    // Tutaj $tempProduct wychodzi z scope po opuszczeniu bloku
}

gc_collect_cycles();

echo "Po bloku: storage={$storage->count()}, weakmap=" . count($weakMap) . "\n";
echo "SplObjectStorage blokuje GC → obiekt pozostaje!\n";
echo "WeakMap nie blokuje GC → obiekt i wpis usunięte\n\n";

// --- Praktyczny use case: lazy computed attributes ---
echo "--- Use case: lazy computed properties ---\n";

class Order {
    public function __construct(
        public readonly int   $id,
        public readonly array $items,
    ) {}
}

$totalCache = new WeakMap();

$computeTotal = function(Order $order) use (&$computeTotal, $totalCache): float {
    if (isset($totalCache[$order])) return $totalCache[$order];
    $total = array_sum(array_column($order->items, 'price'));
    $totalCache[$order] = $total;
    return $total;
};

$order = new Order(1, [
    ['name' => 'Laptop',    'price' => 2999.99],
    ['name' => 'Mysz',      'price' => 49.99],
    ['name' => 'Klawiatura','price' => 149.99],
]);

echo "Total (1. wywołanie): " . $computeTotal($order) . " PLN\n";
echo "Total (2. wywołanie, z cache): " . $computeTotal($order) . " PLN\n";
echo "WeakMap cache size: " . count($totalCache) . "\n";
