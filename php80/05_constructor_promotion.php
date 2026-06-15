<?php declare(strict_types=1);
// Wymaga: PHP 8.0+

echo "=== PHP 8.0: Constructor Property Promotion ===\n\n";

// --- PRZED PHP 8.0 --- ~25 linii boilerplate
class ProductDTOOld {
    public int    $id;
    public string $sku;
    public string $name;
    public float  $price;
    public int    $qty;
    public bool   $active;

    public function __construct(
        int    $id,
        string $sku,
        string $name,
        float  $price,
        int    $qty    = 0,
        bool   $active = true,
    ) {
        $this->id     = $id;
        $this->sku    = $sku;
        $this->name   = $name;
        $this->price  = $price;
        $this->qty    = $qty;
        $this->active = $active;
    }
}

// --- PHP 8.0 --- te same właściwości, 8 linii
class ProductDTO {
    public function __construct(
        public int    $id,
        public string $sku,
        public string $name,
        public float  $price,
        public int    $qty    = 0,
        public bool   $active = true,
    ) {}
}

// readonly + promotion (PHP 8.1 umożliwia readonly w promoted)
// W PHP 8.0 można używać public/protected/private
class Money {
    public function __construct(
        private float  $amount,
        private string $currency = 'PLN',
    ) {
        if ($amount < 0) {
            throw new \InvalidArgumentException("Amount cannot be negative: $amount");
        }
    }

    public function getAmount(): float  { return $this->amount; }
    public function getCurrency(): string { return $this->currency; }
    public function __toString(): string  { return number_format($this->amount, 2) . " {$this->currency}"; }

    public function add(Money $other): self {
        if ($this->currency !== $other->currency) {
            throw new \RuntimeException("Currency mismatch: {$this->currency} vs {$other->currency}");
        }
        return new self($this->amount + $other->amount, $this->currency);
    }
}

// Mieszanie promoted z niepromoted parametrami
class OrderService {
    private string $defaultStatus;

    public function __construct(
        private readonly \stdClass $repository,    // promoted, prywatne
        private readonly \stdClass $eventDispatcher, // promoted, prywatne
        string $defaultStatus = 'pending',           // zwykły param — musi być przypisany ręcznie
    ) {
        $this->defaultStatus = $defaultStatus; // ręczne przypisanie
    }
}

// Demonstracja
$p1 = new ProductDTO(1, 'LAPTOP-X1', 'Laptop Pro 15', 3499.99, qty: 5);
$p2 = new ProductDTO(2, 'MOUSE-001', 'Mysz optyczna', 49.99);

echo "P1: #{$p1->id} | {$p1->sku} | {$p1->name} | {$p1->price} PLN | qty={$p1->qty} | active=" . ($p1->active ? 'tak' : 'nie') . "\n";
echo "P2: #{$p2->id} | {$p2->sku} | {$p2->name} | {$p2->price} PLN | qty={$p2->qty} | active=" . ($p2->active ? 'tak' : 'nie') . "\n\n";

$price1 = new Money(99.99);
$price2 = new Money(50.01);
$total  = $price1->add($price2);
echo "Cena 1: $price1\n";
echo "Cena 2: $price2\n";
echo "Suma:   $total\n\n";

// Walidacja w konstruktorze z promocją
try {
    $invalid = new Money(-10.0);
} catch (\InvalidArgumentException $e) {
    echo "Błąd (oczekiwany): " . $e->getMessage() . "\n";
}

// Reflection — promoted props są widoczne jako normalne właściwości
$ref   = new \ReflectionClass(ProductDTO::class);
$props = array_map(fn($p) => $p->getName(), $ref->getProperties());
echo "\nWłaściwości ProductDTO: " . implode(', ', $props) . "\n";
