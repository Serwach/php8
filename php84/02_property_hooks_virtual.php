<?php declare(strict_types=1);
// Wymaga: PHP 8.4+

echo "=== PHP 8.4: Property Hooks — Virtual Properties ===\n\n";

// Virtual property = właściwość z TYLKO get hook, BEZ backing value
// Obliczana dynamicznie przy każdym odczycie — nie zajmuje pamięci
// Nie można zapisać (brak set hook)

// --- Podstawowe virtual properties ---
echo "--- Virtual properties obliczane dynamicznie ---\n";

class Order {
    private array $items = [];

    public function __construct(
        public readonly int    $id,
        public readonly string $customerId,
    ) {}

    public function addItem(string $sku, int $qty, float $price): void {
        $this->items[] = compact('sku', 'qty', 'price');
    }

    // Virtual property — obliczana z items, brak backing value
    public float $subtotal {
        get {
            return array_sum(array_map(fn($i) => $i['qty'] * $i['price'], $this->items));
        }
    }

    public float $tax {
        get => $this->subtotal * 0.23;
    }

    public float $total {
        get => $this->subtotal + $this->tax;
    }

    public int $itemCount {
        get => array_sum(array_column($this->items, 'qty'));
    }

    public bool $isEmpty {
        get => empty($this->items);
    }

    public ?string $mostExpensiveItemSku {
        get {
            if (empty($this->items)) return null;
            $sorted = $this->items;
            usort($sorted, fn($a, $b) => $b['price'] <=> $a['price']);
            return $sorted[0]['sku'];
        }
    }
}

$order = new Order(1001, 'customer-42');
echo "Puste zamówienie:\n";
echo "  isEmpty:   " . ($order->isEmpty ? 'tak' : 'nie') . "\n";
echo "  subtotal:  {$order->subtotal}\n";
echo "  itemCount: {$order->itemCount}\n\n";

$order->addItem('LAPTOP',   1, 2999.99);
$order->addItem('MOUSE',    2, 49.99);
$order->addItem('KEYBOARD', 1, 149.99);

echo "Po dodaniu produktów:\n";
echo "  isEmpty:   " . ($order->isEmpty ? 'tak' : 'nie') . "\n";
echo "  itemCount: {$order->itemCount} szt.\n";
echo "  subtotal:  " . number_format($order->subtotal, 2) . " PLN\n";
echo "  tax:       " . number_format($order->tax, 2) . " PLN\n";
echo "  total:     " . number_format($order->total, 2) . " PLN\n";
echo "  najdroższy: {$order->mostExpensiveItemSku}\n\n";

// Właściwości virtual odświeżają się automatycznie
$order->addItem('MONITOR', 1, 899.99);
echo "Po dodaniu monitora:\n";
echo "  total:     " . number_format($order->total, 2) . " PLN\n";
echo "  najdroższy: {$order->mostExpensiveItemSku}\n\n";

// --- Virtual property w value object ---
echo "--- Virtual property w Value Object ---\n";

class DateRange {
    public function __construct(
        public readonly \DateTimeImmutable $start,
        public readonly \DateTimeImmutable $end,
    ) {
        if ($start > $end) {
            throw new \InvalidArgumentException("Start must be before end");
        }
    }

    public int $days {
        get => $this->start->diff($this->end)->days;
    }

    public bool $isInPast {
        get => $this->end < new \DateTimeImmutable();
    }

    public bool $isInFuture {
        get => $this->start > new \DateTimeImmutable();
    }

    public bool $isActive {
        get {
            $now = new \DateTimeImmutable();
            return $now >= $this->start && $now <= $this->end;
        }
    }

    public string $formatted {
        get => $this->start->format('d.m.Y') . ' — ' . $this->end->format('d.m.Y');
    }
}

$past   = new DateRange(new \DateTimeImmutable('2024-01-01'), new \DateTimeImmutable('2024-12-31'));
$future = new DateRange(new \DateTimeImmutable('2026-01-01'), new \DateTimeImmutable('2026-12-31'));

echo "Miniony zakres: {$past->formatted}\n";
echo "  days={$past->days}, isInPast=" . ($past->isInPast ? 'tak' : 'nie') . ", isActive=" . ($past->isActive ? 'tak' : 'nie') . "\n\n";

echo "Przyszły zakres: {$future->formatted}\n";
echo "  days={$future->days}, isInFuture=" . ($future->isInFuture ? 'tak' : 'nie') . ", isActive=" . ($future->isActive ? 'tak' : 'nie') . "\n\n";

// --- Virtual property w interfejsie ---
echo "--- Virtual property w interfejsie ---\n";

interface HasDisplayName {
    public string $displayName { get; }  // wymaga implementacji get hook
}

class User implements HasDisplayName {
    public function __construct(
        public readonly string $firstName,
        public readonly string $lastName,
        public readonly string $email,
    ) {}

    public string $displayName {
        get => "{$this->firstName} {$this->lastName} <{$this->email}>";
    }
}

class Company implements HasDisplayName {
    public function __construct(
        public readonly string $name,
        public readonly string $taxId,
    ) {}

    public string $displayName {
        get => "{$this->name} (NIP: {$this->taxId})";
    }
}

function greet(HasDisplayName $entity): void {
    echo "  Witaj: " . $entity->displayName . "\n";
}

greet(new User('Jan', 'Kowalski', 'jan@example.com'));
greet(new Company('Acme Corp', '123-456-78-90'));
