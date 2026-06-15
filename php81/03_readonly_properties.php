<?php declare(strict_types=1);
// Wymaga: PHP 8.1+

echo "=== PHP 8.1: Readonly Properties ===\n\n";

// readonly — można ustawić TYLKO RAZ (w konstruktorze lub przy deklaracji)
// Po ustawieniu: każda próba nadpisania → Fatal Error
// Wymaga jawnego typowania

class Money {
    public readonly float  $amount;
    public readonly string $currency;

    public function __construct(float $amount, string $currency = 'PLN') {
        if ($amount < 0) {
            throw new \InvalidArgumentException("Amount cannot be negative");
        }
        $this->amount   = round($amount, 4); // jedyne przypisanie
        $this->currency = strtoupper($currency);
    }

    public function add(self $other): self {
        if ($this->currency !== $other->currency) {
            throw new \RuntimeException("Currency mismatch: {$this->currency} ≠ {$other->currency}");
        }
        return new self($this->amount + $other->amount, $this->currency);
    }

    public function multiply(float $factor): self {
        return new self($this->amount * $factor, $this->currency);
    }

    public function __toString(): string {
        return number_format($this->amount, 2) . ' ' . $this->currency;
    }
}

$price = new Money(99.99, 'PLN');
$tax   = $price->multiply(0.23);
$gross = $price->add($tax);

echo "Netto:    $price\n";
echo "VAT 23%:  $tax\n";
echo "Brutto:   $gross\n\n";

// Próba modyfikacji → Fatal Error
echo "--- Ochrona przed modyfikacją ---\n";
try {
    $price->amount = 1.0; // Fatal Error: Cannot modify readonly property
} catch (\Error $e) {
    echo "Oczekiwany błąd: " . $e->getMessage() . "\n";
}

// --- Readonly + constructor promotion (PHP 8.1) ---
echo "\n--- Readonly + constructor promotion ---\n";

class ProductDTO {
    public function __construct(
        public readonly int    $id,
        public readonly string $sku,
        public readonly string $name,
        public readonly float  $price,
        public readonly int    $qty   = 0,
    ) {}

    public function withPrice(float $newPrice): self {
        // Nie możemy zmodyfikować — tworzymy nowy obiekt
        return new self(
            id:    $this->id,
            sku:   $this->sku,
            name:  $this->name,
            price: $newPrice,
            qty:   $this->qty,
        );
    }
}

$dto  = new ProductDTO(1, 'LAPTOP-X1', 'Laptop Pro', 2999.00, qty: 5);
$dto2 = $dto->withPrice(2499.00); // nowy obiekt, stary niezmieniony

echo "Oryginalny: #{$dto->id} {$dto->sku} {$dto->price} PLN\n";
echo "Z rabatem:  #{$dto2->id} {$dto2->sku} {$dto2->price} PLN\n";
echo "Ten sam obiekt? " . ($dto === $dto2 ? 'tak' : 'nie') . "\n\n";

// --- Readonly w Value Objects ---
class EmailAddress {
    public readonly string $value;
    public readonly string $domain;
    public readonly string $local;

    public function __construct(string $email) {
        $email = strtolower(trim($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException("Invalid email: $email");
        }
        $this->value  = $email;
        [$this->local, $this->domain] = explode('@', $email);
    }

    public function isBusinessEmail(): bool {
        $freeProviders = ['gmail.com', 'yahoo.com', 'wp.pl', 'onet.pl', 'interia.pl'];
        return !in_array($this->domain, $freeProviders, true);
    }
}

$emails = [
    'jan.kowalski@firma.pl',
    'Anna.Nowak@Gmail.Com',
    'contact@magento-shop.com',
];

echo "--- EmailAddress Value Object ---\n";
foreach ($emails as $raw) {
    try {
        $email = new EmailAddress($raw);
        $biz   = $email->isBusinessEmail() ? 'firmowy' : 'prywatny';
        echo "  {$email->value}  (local={$email->local}, domain={$email->domain}, typ=$biz)\n";
    } catch (\InvalidArgumentException $e) {
        echo "  '$raw' → BŁĄD: " . $e->getMessage() . "\n";
    }
}

try {
    new EmailAddress('not-an-email');
} catch (\InvalidArgumentException $e) {
    echo "  'not-an-email' → BŁĄD: " . $e->getMessage() . "\n";
}

// --- Readonly uniemożliwia klonowanie z modyfikacją (PHP 8.1) ---
echo "\n--- Uwaga: readonly blokuje modyfikację w __clone (PHP 8.1) ---\n";
echo "  (W PHP 8.3 dodano możliwość reinicjalizacji readonly w __clone)\n";

class ImmutablePoint {
    public function __construct(
        public readonly float $x,
        public readonly float $y,
    ) {}

    public function translate(float $dx, float $dy): self {
        return new self($this->x + $dx, $this->y + $dy); // zawsze nowy obiekt
    }
}

$p1 = new ImmutablePoint(1.0, 2.0);
$p2 = $p1->translate(3.0, 4.0);

echo "P1: ({$p1->x}, {$p1->y})\n";
echo "P2: ({$p2->x}, {$p2->y})\n";
echo "P1 niezmienione: ({$p1->x}, {$p1->y})\n";
