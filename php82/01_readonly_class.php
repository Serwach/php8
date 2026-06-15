<?php declare(strict_types=1);
// Wymaga: PHP 8.2+

echo "=== PHP 8.2: Readonly Classes ===\n\n";

// readonly class = wszystkie właściwości są automatycznie readonly
// Przed 8.2 — każda właściwość osobno: public readonly string $x
// Po 8.2   — wystarczy readonly przed class

// --- Podstawowa readonly class ---
readonly class Point {
    public function __construct(
        public float $x,
        public float $y,
        public float $z = 0.0,
    ) {}

    public function distanceTo(self $other): float {
        return sqrt(
            ($this->x - $other->x) ** 2 +
            ($this->y - $other->y) ** 2 +
            ($this->z - $other->z) ** 2
        );
    }

    public function translate(float $dx, float $dy, float $dz = 0.0): self {
        return new self($this->x + $dx, $this->y + $dy, $this->z + $dz);
    }

    public function __toString(): string {
        return "({$this->x}, {$this->y}, {$this->z})";
    }
}

$p1 = new Point(0.0, 0.0);
$p2 = new Point(3.0, 4.0);
$p3 = $p1->translate(1.5, 2.5);

echo "P1: $p1\n";
echo "P2: $p2\n";
echo "P3 (P1 + 1.5, 2.5): $p3\n";
echo "Odległość P1→P2: " . $p1->distanceTo($p2) . "\n\n";

// Próba modyfikacji → Fatal Error
try {
    $p1->x = 10.0;
} catch (\Error $e) {
    echo "Oczekiwany błąd: " . $e->getMessage() . "\n\n";
}

// --- DTO z readonly class ---
readonly class CustomerDTO {
    public function __construct(
        public int    $id,
        public string $email,
        public string $firstname,
        public string $lastname,
        public string $phone    = '',
        public bool   $active   = true,
    ) {}

    public function fullName(): string {
        return "{$this->firstname} {$this->lastname}";
    }

    public function withEmail(string $email): self {
        return new self(
            id:        $this->id,
            email:     $email,
            firstname: $this->firstname,
            lastname:  $this->lastname,
            phone:     $this->phone,
            active:    $this->active,
        );
    }
}

$customer = new CustomerDTO(
    id:        1,
    email:     'jan@example.com',
    firstname: 'Jan',
    lastname:  'Kowalski',
    phone:     '+48 123 456 789',
);

echo "Klient: " . $customer->fullName() . " <{$customer->email}>\n";

$updated = $customer->withEmail('jan.kowalski@firma.pl');
echo "Zaktualizowany email: {$updated->email}\n";
echo "Oryginalny email:     {$customer->email} (niezmieniony)\n\n";

// --- Readonly class a dziedziczenie ---
echo "--- Readonly class i dziedziczenie ---\n";
// readonly class może dziedziczyć tylko z readonly class lub po prostu z klasy bez właściwości

readonly class BaseEntity {
    public function __construct(
        public int    $id,
        public string $createdAt,
    ) {}
}

readonly class OrderEntity extends BaseEntity {
    public function __construct(
        int    $id,
        string $createdAt,
        public string $status,
        public float  $total,
    ) {
        parent::__construct($id, $createdAt);
    }
}

$order = new OrderEntity(
    id:        101,
    createdAt: '2025-08-01 12:00:00',
    status:    'processing',
    total:     299.99,
);

echo "Order #{$order->id}: {$order->status} = {$order->total} PLN\n";
echo "Utworzono: {$order->createdAt}\n\n";

// --- Readonly class nie może mieć nietypowalnych właściwości ---
echo "--- Ograniczenia readonly class ---\n";
echo "✓ Wszystkie właściwości muszą mieć typ\n";
echo "✓ Nie może mieć właściwości statycznych (static nie jest readonly)\n";
echo "✓ Klonowanie możliwe (clone tworzy płytką kopię)\n";

$clone = clone $customer;
echo "Clone ma te same wartości: " . ($clone->email === $customer->email ? 'tak' : 'nie') . "\n";
echo "Clone to ten sam obiekt? " . ($clone === $customer ? 'tak' : 'nie') . "\n";
