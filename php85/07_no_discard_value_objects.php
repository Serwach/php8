<?php declare(strict_types=1);
// Wymaga: PHP 8.5+

echo "=== PHP 8.5: #[NoDiscard] — Value Objects i Pure Functions ===\n\n";

// #[NoDiscard] idealnie pasuje do:
// 1. Value Objects (Money, Email, DateRange) — niemutowalne, "with" methods
// 2. Pure functions — bez efektów ubocznych, wynik musi być użyty
// 3. Klasy konfiguracyjne (pipeline config, request builder)

$warnings = [];
set_error_handler(function(int $errno, string $errstr) use (&$warnings): bool {
    if ($errno === E_WARNING) {
        echo "  ⚠️  " . $errstr . "\n";
        $warnings[] = $errstr;
        return true;
    }
    return false;
});

// --- Money Value Object z #[NoDiscard] ---
echo "--- Money Value Object ---\n\n";

readonly class Money {
    public function __construct(
        public float  $amount,
        public string $currency = 'PLN',
    ) {
        if ($amount < 0) throw new \InvalidArgumentException("Amount cannot be negative");
    }

    #[\NoDiscard('Money is immutable — assign the returned instance')]
    public function add(self $other): self {
        $this->assertSameCurrency($other);
        return new self($this->amount + $other->amount, $this->currency);
    }

    #[\NoDiscard('Money is immutable — assign the returned instance')]
    public function subtract(self $other): self {
        $this->assertSameCurrency($other);
        return new self(max(0, $this->amount - $other->amount), $this->currency);
    }

    #[\NoDiscard('Money is immutable — assign the returned instance')]
    public function multiply(float $factor): self {
        return new self(round($this->amount * $factor, 4), $this->currency);
    }

    #[\NoDiscard('Money is immutable — assign the returned instance')]
    public function round(int $precision = 2): self {
        return new self(round($this->amount, $precision), $this->currency);
    }

    #[\NoDiscard('Money is immutable — assign the returned instance')]
    public function withCurrency(string $currency, float $rate): self {
        return new self(round($this->amount * $rate, 2), $currency);
    }

    private function assertSameCurrency(self $other): void {
        if ($this->currency !== $other->currency) {
            throw new \RuntimeException("Currency mismatch: {$this->currency} ≠ {$other->currency}");
        }
    }

    public function format(): string {
        return number_format($this->amount, 2) . ' ' . $this->currency;
    }

    public function __toString(): string { return $this->format(); }
}

// Poprawne użycie
$price    = new Money(99.99);
$shipping = new Money(9.99);
$total    = $price->add($shipping)->multiply(1.23)->round(2);
echo "Total: $total\n\n";

// Błędne użycie (wyniki ignorowane)
echo "Błędne użycie (warningi):\n";
$price->add($shipping);       // ← warning
$total->multiply(0.9);        // ← warning
$total->round(0);             // ← warning
$warnings = [];
echo "\n";

// --- DateRange Value Object ---
echo "--- DateRange Value Object ---\n\n";

class DateRange {
    public function __construct(
        public readonly \DateTimeImmutable $start,
        public readonly \DateTimeImmutable $end,
    ) {
        if ($start > $end) throw new \InvalidArgumentException("Start must be before end");
    }

    #[\NoDiscard('DateRange is immutable — assign the returned instance')]
    public function shiftBy(\DateInterval $interval): self {
        return new self($this->start->add($interval), $this->end->add($interval));
    }

    #[\NoDiscard('DateRange is immutable — assign the returned instance')]
    public function extendEnd(\DateInterval $interval): self {
        return new self($this->start, $this->end->add($interval));
    }

    #[\NoDiscard('DateRange is immutable — assign the returned instance')]
    public function withStart(\DateTimeImmutable $newStart): self {
        return new self($newStart, $this->end);
    }

    public function overlaps(self $other): bool {
        return $this->start <= $other->end && $this->end >= $other->start;
    }

    public function contains(\DateTimeImmutable $date): bool {
        return $date >= $this->start && $date <= $this->end;
    }

    public function days(): int {
        return (int)$this->start->diff($this->end)->days;
    }

    public function __toString(): string {
        return $this->start->format('Y-m-d') . ' — ' . $this->end->format('Y-m-d') . ' (' . $this->days() . ' dni)';
    }
}

$promo = new DateRange(
    new \DateTimeImmutable('2025-08-01'),
    new \DateTimeImmutable('2025-08-31'),
);
echo "Promocja: $promo\n";

$extended = $promo->extendEnd(new \DateInterval('P14D')); // przedłuż o 14 dni
echo "Przedłużona: $extended\n\n";

// Błędne — wynik shiftBy ignorowany
echo "Błędne użycie:\n";
$promo->shiftBy(new \DateInterval('P1M')); // ← warning
$warnings = [];
echo "\n";

// --- Pure functions z #[NoDiscard] ---
echo "--- Pure functions ---\n\n";

#[\NoDiscard('Pure function — the result must be used')]
function computeDiscountedPrice(float $basePrice, float $discountPercent, float $taxRate = 0.23): float {
    $discounted = $basePrice * (1 - $discountPercent / 100);
    return round($discounted * (1 + $taxRate), 2);
}

#[\NoDiscard]
function generateOrderNumber(string $prefix = 'ORD'): string {
    return $prefix . '-' . date('Ymd') . '-' . str_pad((string)mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
}

$finalPrice = computeDiscountedPrice(basePrice: 199.99, discountPercent: 15.0, taxRate: 0.23);
echo "Cena po rabacie i VAT: $finalPrice PLN\n";

$orderNum = generateOrderNumber('SHOP');
echo "Numer zamówienia: $orderNum\n\n";

// Ignorowanie — wyniki zgubione
echo "Błędne wywołania:\n";
computeDiscountedPrice(99.99, 10.0); // ← warning
generateOrderNumber();               // ← warning

restore_error_handler();
echo "\n[Demo zakończone]\n";
