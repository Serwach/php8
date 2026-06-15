<?php declare(strict_types=1);
// Wymaga: PHP 8.4+

echo "=== PHP 8.4: Asymmetric Visibility ===\n\n";

// Asymmetric visibility = różna widoczność dla odczytu i zapisu
// Składnia: public private(set)  — publiczny odczyt, prywatny zapis
//           public protected(set) — publiczny odczyt, chroniony zapis
//           protected private(set) — chroniony odczyt, prywatny zapis

// Przed PHP 8.4: readonly (inicjalizacja tylko raz) albo getter + prywatna prop
// PHP 8.4: można czytać publicznie, zapisywać wewnętrznie (wielokrotnie!)

// --- Podstawowa demonstracja ---
echo "--- public private(set) ---\n";

class Order {
    // Można czytać wszędzie, zapisywać tylko w tej klasie
    public private(set) string $status = 'pending';
    public private(set) int    $revision = 0;
    public private(set) string $lastModified;

    private array $statusHistory = [];

    public function __construct(
        public readonly int $id,
    ) {
        $this->lastModified = date('Y-m-d H:i:s');
    }

    public function approve(): void {
        $this->transition('processing');
    }

    public function ship(): void {
        $this->transition('shipped');
    }

    public function complete(): void {
        $this->transition('complete');
    }

    private function transition(string $newStatus): void {
        $this->statusHistory[] = ['from' => $this->status, 'to' => $newStatus, 'at' => date('H:i:s')];
        $this->status       = $newStatus;      // OK — wewnątrz klasy
        $this->revision++;                     // OK — wewnątrz klasy
        $this->lastModified = date('Y-m-d H:i:s'); // OK
    }

    public function getHistory(): array { return $this->statusHistory; }
}

$order = new Order(1001);
echo "Status: {$order->status}, revision={$order->revision}\n";

$order->approve();
echo "Status: {$order->status}, revision={$order->revision}\n";

$order->ship();
echo "Status: {$order->status}, revision={$order->revision}\n";

// Odczyt publiczny — OK
echo "LastModified: {$order->lastModified}\n\n";

// Próba zapisu z zewnątrz → Fatal Error
try {
    $order->status = 'canceled';
} catch (\Error $e) {
    echo "Błąd zapisu z zewnątrz: " . $e->getMessage() . "\n\n";
}

// --- public protected(set) — dziedziczenie ---
echo "--- public protected(set) — dziedziczenie ---\n";

class BaseModel {
    public protected(set) int    $id = 0;
    public protected(set) string $createdAt = '';

    public function __construct() {
        $this->createdAt = date('Y-m-d H:i:s');
    }
}

class Product extends BaseModel {
    public protected(set) float  $price = 0.0;
    public protected(set) string $sku   = '';

    public function __construct(
        int    $id,
        string $sku,
        float  $price,
    ) {
        parent::__construct();
        $this->id    = $id;    // OK — protected(set) dostępne w podklasie
        $this->sku   = $sku;
        $this->price = $price;
    }

    public function applyDiscount(float $percent): void {
        $this->price = round($this->price * (1 - $percent / 100), 2); // OK
    }
}

$product = new Product(1, 'LAPTOP-X1', 2999.99);
echo "ID:    {$product->id}\n";        // OK — odczyt publiczny
echo "SKU:   {$product->sku}\n";       // OK
echo "Price: {$product->price}\n";     // OK

$product->applyDiscount(15);
echo "Po rabacie 15%: {$product->price}\n\n";

// Próba zapisu z zewnątrz → Fatal Error
try {
    $product->price = 1.0;
} catch (\Error $e) {
    echo "Błąd: " . $e->getMessage() . "\n\n";
}

// --- Porównanie: readonly vs asymmetric visibility ---
echo "--- readonly vs asymmetric visibility ---\n\n";

echo "readonly:\n";
echo "  + Inicjalizacja tylko RAZ (w konstruktorze)\n";
echo "  + Gwarancja niemutowalności\n";
echo "  - Nie można zmienić po init (nawet wewnątrz klasy)\n\n";

echo "public private(set):\n";
echo "  + Można zmieniać wewnątrz klasy (wielokrotnie)\n";
echo "  + Publiczny odczyt bez gettera\n";
echo "  - Nie gwarantuje niemutowalności\n\n";

// Demonstracja różnicy
class WithReadonly {
    public function __construct(
        public readonly string $status = 'pending',
    ) {}
    // Nie można zmienić $status nawet wewnątrz klasy po __construct!
}

class WithAsymmetric {
    public private(set) string $status = 'pending';
    public function advance(): void { $this->status = 'processing'; } // OK
    public function complete(): void { $this->status = 'complete'; }  // OK — wielokrotna zmiana
}

$wr = new WithReadonly();
echo "readonly status: {$wr->status}\n";

$wa = new WithAsymmetric();
echo "asymmetric status: {$wa->status}\n";
$wa->advance();
echo "asymmetric status: {$wa->status}\n";
$wa->complete();
echo "asymmetric status: {$wa->status}\n";

// Można też łączyć property hooks z asymmetric visibility
echo "\n--- Property hook + asymmetric visibility ---\n";

class Counter {
    public private(set) int $value = 0 {
        set {
            if ($value < 0) throw new \InvalidArgumentException("Counter cannot be negative");
            $this->value = $value;
        }
    }

    public function increment(int $by = 1): void { $this->value += $by; }
    public function decrement(int $by = 1): void { $this->value -= $by; }
    public function reset(): void { $this->value = 0; }
}

$counter = new Counter();
echo "Start: {$counter->value}\n";
$counter->increment(5);
echo "Po increment(5): {$counter->value}\n";
$counter->decrement(2);
echo "Po decrement(2): {$counter->value}\n";
$counter->reset();
echo "Po reset(): {$counter->value}\n";
