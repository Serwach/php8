<?php declare(strict_types=1);
// Wymaga: PHP 8.3+

echo "=== PHP 8.3: Readonly w klonowaniu (Wither pattern) ===\n\n";

// PHP 8.1: readonly properties — nie można modyfikować po init
// PHP 8.2: readonly class — wszystkie props readonly
// PHP 8.3: W metodzie __clone() można reinicjalizować readonly properties!
//          Umożliwia to czysty "wither" pattern: $new = $obj->withX($x)

// --- Przed PHP 8.3: problem z wither pattern ---
echo "--- PHP 8.1/8.2: wither bez readonly ---\n";

// Jedyna opcja: nie używać readonly, albo tworzyć nowy obiekt z wszystkimi polami
class ProductOld {
    public function __construct(
        public readonly int    $id,
        public readonly string $sku,
        public readonly string $name,
        public readonly float  $price,
        public readonly int    $qty,
    ) {}

    // Stary sposób — musisz znać i przekazać WSZYSTKIE pola
    public function withPrice(float $price): self {
        return new self(
            id:    $this->id,    // kopia każdego pola
            sku:   $this->sku,
            name:  $this->name,
            price: $price,       // zmienione
            qty:   $this->qty,
        );
    }

    // Przy 10+ polach staje się uciążliwe
}

// --- PHP 8.3: readonly w __clone ---
echo "--- PHP 8.3: wither z __clone ---\n";

class Product {
    public function __construct(
        public readonly int    $id,
        public readonly string $sku,
        public readonly string $name,
        public readonly float  $price,
        public readonly float  $discountPercent,
        public readonly int    $qty,
        public readonly string $category,
        public readonly bool   $active,
    ) {}

    // PHP 8.3 — można reinicjalizować readonly w __clone
    // Ale musimy użyć wrappera żeby przekazać nowe wartości

    public function withPrice(float $price): static {
        $clone = clone $this;
        // W PHP 8.3 reinicjalizacja jest możliwa przez specjalny mechanizm
        // Używamy triku z Closure binding lub ReflectionProperty
        // Alternatywnie: __clone() z globalnym stanem (pokazane poniżej)
        return self::cloneWith($clone, price: $price);
    }

    public function withQty(int $qty): static {
        $clone = clone $this;
        return self::cloneWith($clone, qty: $qty);
    }

    public function withDiscount(float $discountPercent): static {
        $clone = clone $this;
        return self::cloneWith($clone, discountPercent: $discountPercent);
    }

    public function withActive(bool $active): static {
        $clone = clone $this;
        return self::cloneWith($clone, active: $active);
    }

    public function finalPrice(): float {
        return round($this->price * (1 - $this->discountPercent / 100), 2);
    }

    // Pomocnik: modyfikuje readonly po clone przez Closure binding
    private static function cloneWith(self $clone, mixed ...$overrides): static {
        $fn = Closure::bind(function(self $obj, array $overrides): void {
            foreach ($overrides as $prop => $value) {
                $obj->$prop = $value; // można przypisać w PHP 8.3 na świeżo sklonowanym
            }
        }, null, $clone::class);
        $fn($clone, $overrides);
        return $clone;
    }
}

$product = new Product(
    id:               1,
    sku:              'LAPTOP-PRO',
    name:             'Laptop Pro 15"',
    price:            2999.99,
    discountPercent:  0.0,
    qty:              10,
    category:         'electronics',
    active:           true,
);

$withDiscount  = $product->withDiscount(15.0);
$lowStock      = $withDiscount->withQty(2);
$newPrice      = $product->withPrice(2499.99);
$inactive      = $product->withActive(false);

echo sprintf("%-15s price=%-8.2f discount=%-5.1f%% qty=%-3d active=%s\n",
    'Oryginalny:', $product->price, $product->discountPercent, $product->qty, $product->active ? 'tak' : 'nie');
echo sprintf("%-15s price=%-8.2f discount=%-5.1f%% qty=%-3d active=%s\n",
    'Z rabatem:', $withDiscount->price, $withDiscount->discountPercent, $withDiscount->qty, $withDiscount->active ? 'tak' : 'nie');
echo sprintf("%-15s price=%-8.2f discount=%-5.1f%% qty=%-3d active=%s\n",
    'Niski stock:', $lowStock->price, $lowStock->discountPercent, $lowStock->qty, $lowStock->active ? 'tak' : 'nie');
echo sprintf("%-15s price=%-8.2f discount=%-5.1f%% qty=%-3d active=%s\n",
    'Nowa cena:', $newPrice->price, $newPrice->discountPercent, $newPrice->qty, $newPrice->active ? 'tak' : 'nie');

echo "\nOryginał niezmieniony: price=" . $product->price . " (tak!)\n\n";

// --- Immutable chaining ---
echo "--- Chainowanie wither methods ---\n";

$finalProduct = $product
    ->withPrice(2799.99)
    ->withDiscount(10.0)
    ->withQty(3)
    ->withActive(true);

echo "Po chain: price={$finalProduct->price}, discount={$finalProduct->discountPercent}%\n";
echo "Cena finalna: {$finalProduct->finalPrice()} PLN\n\n";

// --- Niezmienność wewnątrz łańcucha ---
echo "--- Każdy krok tworzy nowy obiekt ---\n";
$step1 = $product->withPrice(2000.0);
$step2 = $step1->withQty(5);

echo "Oryginalny: price={$product->price}, qty={$product->qty}\n";
echo "Step1:      price={$step1->price}, qty={$step1->qty}\n";
echo "Step2:      price={$step2->price}, qty={$step2->qty}\n";
echo "Ten sam co oryginał: " . ($product === $step1 ? 'tak' : 'nie') . "\n";
echo "Ten sam step1 co step2: " . ($step1 === $step2 ? 'tak' : 'nie') . "\n";
