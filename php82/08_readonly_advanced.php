<?php declare(strict_types=1);
// Wymaga: PHP 8.2+

echo "=== PHP 8.2: Readonly class — zaawansowane wzorce ===\n\n";

// --- Value Objects z readonly class ---
echo "--- Money Value Object ---\n";

readonly class Currency {
    public string $code;
    public string $symbol;
    public int    $decimalPlaces;

    public function __construct(string $code) {
        $currencies = [
            'PLN' => ['symbol' => 'zł', 'decimals' => 2],
            'EUR' => ['symbol' => '€',  'decimals' => 2],
            'USD' => ['symbol' => '$',  'decimals' => 2],
            'JPY' => ['symbol' => '¥',  'decimals' => 0],
        ];

        $code = strtoupper($code);
        if (!isset($currencies[$code])) {
            throw new \InvalidArgumentException("Unknown currency: $code");
        }

        $this->code          = $code;
        $this->symbol        = $currencies[$code]['symbol'];
        $this->decimalPlaces = $currencies[$code]['decimals'];
    }
}

readonly class Money {
    public float    $amount;
    public Currency $currency;

    public function __construct(float $amount, Currency|string $currency) {
        $this->amount   = $amount;
        $this->currency = $currency instanceof Currency ? $currency : new Currency($currency);
    }

    public function add(self $other): self {
        $this->assertSameCurrency($other);
        return new self($this->amount + $other->amount, $this->currency);
    }

    public function subtract(self $other): self {
        $this->assertSameCurrency($other);
        return new self($this->amount - $other->amount, $this->currency);
    }

    public function multiply(float $factor): self {
        return new self($this->amount * $factor, $this->currency);
    }

    public function isGreaterThan(self $other): bool {
        $this->assertSameCurrency($other);
        return $this->amount > $other->amount;
    }

    public function equals(self $other): bool {
        return $this->currency->code === $other->currency->code
            && abs($this->amount - $other->amount) < 0.0001;
    }

    public function format(): string {
        $formatted = number_format($this->amount, $this->currency->decimalPlaces, '.', ' ');
        return "{$formatted} {$this->currency->symbol}";
    }

    private function assertSameCurrency(self $other): void {
        if ($this->currency->code !== $other->currency->code) {
            throw new \RuntimeException(
                "Currency mismatch: {$this->currency->code} ≠ {$other->currency->code}"
            );
        }
    }
}

$price    = new Money(1999.99, 'PLN');
$shipping = new Money(9.99, 'PLN');
$total    = $price->add($shipping);
$discounted = $total->multiply(0.9); // 10% rabat

echo "Cena:     " . $price->format() . "\n";
echo "Wysyłka:  " . $shipping->format() . "\n";
echo "Razem:    " . $total->format() . "\n";
echo "Rabat 10%:" . $discounted->format() . "\n";
echo "Czy total > cena: " . ($total->isGreaterThan($price) ? 'tak' : 'nie') . "\n\n";

// --- Readonly class w kolekcjach i tablicach ---
echo "--- Kolekcja readonly obiektów ---\n";

readonly class OrderItem {
    public function __construct(
        public string $sku,
        public int    $qty,
        public Money  $unitPrice,
    ) {}

    public function lineTotal(): Money {
        return $this->unitPrice->multiply($this->qty);
    }
}

readonly class Order {
    /** @param OrderItem[] $items */
    public function __construct(
        public int    $id,
        public string $customerEmail,
        public array  $items,
    ) {}

    public function grandTotal(): Money {
        $total = new Money(0.0, 'PLN');
        foreach ($this->items as $item) {
            $total = $total->add($item->lineTotal());
        }
        return $total;
    }

    public function itemCount(): int {
        return array_sum(array_map(fn($i) => $i->qty, $this->items));
    }
}

$order = new Order(
    id:            1001,
    customerEmail: 'jan@example.com',
    items:         [
        new OrderItem('LAPTOP', 1, new Money(2999.99, 'PLN')),
        new OrderItem('MOUSE',  2, new Money(49.99, 'PLN')),
        new OrderItem('CABLE',  3, new Money(19.99, 'PLN')),
    ],
);

echo "Zamówienie #{$order->id}:\n";
foreach ($order->items as $item) {
    echo "  {$item->sku} x{$item->qty} @ {$item->unitPrice->format()} = {$item->lineTotal()->format()}\n";
}
echo "  Pozycji: " . $order->itemCount() . "\n";
echo "  TOTAL:   " . $order->grandTotal()->format() . "\n\n";

// --- Readonly class i clone ---
echo "--- Clone readonly class ---\n";
// clone tworzy płytką kopię — wszystkie właściwości skopiowane
// Nie można modyfikować po clonie (8.2) — do tego PHP 8.3

$price1 = new Money(100.0, 'PLN');
$price2 = clone $price1; // płytka kopia

echo "Oryginał: " . $price1->format() . "\n";
echo "Klon:     " . $price2->format() . "\n";
echo "Ten sam obiekt currency: " . ($price1->currency === $price2->currency ? 'tak (shared)' : 'nie') . "\n";

try {
    $price2->amount = 200.0; // Fatal Error — readonly
} catch (\Error $e) {
    echo "Błąd przy próbie modyfikacji klonu: " . $e->getMessage() . "\n";
}
