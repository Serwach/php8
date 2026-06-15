<?php declare(strict_types=1);
// Wymaga: PHP 8.4+

echo "=== PHP 8.4: Podsumowanie — wszystkie nowości razem ===\n\n";

// Łączymy: property hooks, asymmetric visibility, new bez nawiasów,
//          #[Deprecated], array_find/any/all, BcMath\Number

// --- Product z property hooks i asymmetric visibility ---
class Product {
    // Asymmetric visibility — publiczny odczyt, prywatny zapis przez stan wewnętrzny
    public private(set) int $views = 0;
    public private(set) \DateTimeImmutable $lastViewed;

    // Property hook — walidacja i normalizacja
    public string $name {
        set(string $v) {
            $v = trim($v);
            if (mb_strlen($v) < 2) throw new \LengthException("Name too short");
            $this->name = $v;
        }
        get => $this->name;
    }

    // Property hook — walidacja ceny
    public float $price {
        set(float $v) {
            if ($v <= 0) throw new \RangeException("Price must be positive");
            $this->price = round($v, 4);
        }
        get => round($this->price, 2);
    }

    // Virtual property
    public \BcMath\Number $priceWithVat {
        get => (new \BcMath\Number((string)$this->price))
            ->mul(new \BcMath\Number('1.23'))
            ->round(2);
    }

    public string $stockStatus {
        get => match(true) {
            $this->qty === 0 => 'OUT_OF_STOCK',
            $this->qty < 5   => 'LOW_STOCK',
            default          => 'IN_STOCK',
        };
    }

    public function __construct(
        public readonly int    $id,
        string                 $name,
        float                  $price,
        public int             $qty = 0,
    ) {
        $this->name        = $name;
        $this->price       = $price;
        $this->lastViewed  = new \DateTimeImmutable('1970-01-01');
    }

    public function recordView(): void {
        $this->views++;                              // private(set) — OK wewnątrz klasy
        $this->lastViewed = new \DateTimeImmutable(); // private(set) — OK
    }

    #[\Deprecated(message: 'Use $product->price directly', since: '2.0')]
    public function getPrice(): float {
        return $this->price;
    }
}

// --- Builder z new bez nawiasów ---
class ProductSearchBuilder {
    private string $query   = '';
    private float  $minPrice = 0.0;
    private float  $maxPrice = PHP_FLOAT_MAX;
    private int    $limit    = 20;
    private string $sortBy   = 'price';

    public function query(string $q): static          { $this->query    = $q;    return $this; }
    public function minPrice(float $p): static        { $this->minPrice = $p;    return $this; }
    public function maxPrice(float $p): static        { $this->maxPrice = $p;    return $this; }
    public function limit(int $n): static             { $this->limit    = $n;    return $this; }
    public function sortBy(string $field): static     { $this->sortBy   = $field; return $this; }

    /** @param Product[] $products */
    public function execute(array $products): array {
        $results = array_filter($products, fn(Product $p) =>
            $p->price >= $this->minPrice &&
            $p->price <= $this->maxPrice &&
            (empty($this->query) || str_contains(strtolower($p->name), strtolower($this->query)))
        );

        usort($results, fn(Product $a, Product $b) =>
            match($this->sortBy) {
                'price'  => $a->price  <=> $b->price,
                'views'  => $b->views  <=> $a->views,
                default  => $a->name   <=> $b->name,
            }
        );

        return array_slice(array_values($results), 0, $this->limit);
    }
}

// --- Dane testowe ---
$products = [
    new Product(1, 'Laptop Pro 15"',   2999.99, qty: 5),
    new Product(2, 'Mysz bezprzewodowa', 89.99, qty: 0),
    new Product(3, 'Klawiatura mech.',  249.99,  qty: 12),
    new Product(4, 'Monitor QHD 27"',  899.99,  qty: 3),
    new Product(5, 'Słuchawki BT',     199.99,  qty: 8),
    new Product(6, 'Kamera USB HD',     79.99,  qty: 1),
    new Product(7, 'Laptop Gaming',   4499.99,  qty: 2),
];

// Symulacja wyświetleń
$products[0]->recordView(); $products[0]->recordView(); $products[0]->recordView();
$products[3]->recordView(); $products[3]->recordView();
$products[4]->recordView();

// --- array_find/any/all ---
echo "--- Analiza produktów z array_find/any/all ---\n";

$hasOutOfStock = array_any($products, fn($p) => $p->qty === 0);
$allPriced     = array_all($products, fn($p) => $p->price > 0);
$firstCheap    = array_find($products, fn($p) => $p->price < 100.0);
$popularKey    = array_find_key($products, fn($p) => $p->views > 2);

echo "Ma out-of-stock: " . ($hasOutOfStock ? 'tak ⚠️' : 'nie ✓') . "\n";
echo "Wszystkie z ceną: " . ($allPriced ? 'tak ✓' : 'nie') . "\n";
echo "Pierwszy tani (<100): " . ($firstCheap ? $firstCheap->name . ' (' . $firstCheap->price . ' PLN)' : 'brak') . "\n";
echo "Klucz popularnego: " . ($popularKey !== null ? "$popularKey ({$products[$popularKey]->name}, views={$products[$popularKey]->views})" : 'null') . "\n\n";

// --- BcMath totale ---
echo "--- BcMath\\Number: sumy kasy ---\n";
$zero  = new \BcMath\Number('0');
$total = array_reduce(
    $products,
    fn(\BcMath\Number $c, Product $p) => $c + new \BcMath\Number((string)$p->price),
    $zero
);

echo "Łączna wartość katalogu: " . $total->round(2) . " PLN\n";
echo "Z VAT 23%: " . $total->mul(new \BcMath\Number('1.23'))->round(2) . " PLN\n\n";

// --- Builder z new bez nawiasów (PHP 8.4) ---
echo "--- Wyszukiwanie: new bez nawiasów ---\n";

$results = new ProductSearchBuilder()  // ← PHP 8.4: bez nawiasów
    ->minPrice(100.0)
    ->maxPrice(1000.0)
    ->sortBy('price')
    ->execute($products);

echo "Produkty 100-1000 PLN:\n";
foreach ($results as $p) {
    echo "  {$p->name}: {$p->price} PLN (VAT: {$p->priceWithVat}) stock={$p->stockStatus}\n";
}

// --- Deprecated ---
echo "\n--- #[Deprecated] test ---\n";
set_error_handler(fn($e, $msg) => print("  ⚠️  $msg\n") && true);
$products[0]->getPrice();
restore_error_handler();
