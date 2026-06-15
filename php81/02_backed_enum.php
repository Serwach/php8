<?php declare(strict_types=1);
// Wymaga: PHP 8.1+

echo "=== PHP 8.1: Backed Enum (z wartością int lub string) ===\n\n";

// Backed enum — każdy case ma przypisaną wartość (int lub string)
// Przydatne przy mapowaniu DB, API, konfiguracjach

enum OrderStatus: string {
    case Pending    = 'pending';
    case Processing = 'processing';
    case Shipped    = 'shipped';
    case Delivered  = 'delivered';
    case Canceled   = 'canceled';
    case Refunded   = 'refunded';

    public function label(): string {
        return match($this) {
            self::Pending    => 'Oczekuje na płatność',
            self::Processing => 'W realizacji',
            self::Shipped    => 'Wysłane',
            self::Delivered  => 'Dostarczone',
            self::Canceled   => 'Anulowane',
            self::Refunded   => 'Zwrócone',
        };
    }

    public function isFinal(): bool {
        return match($this) {
            self::Delivered, self::Canceled, self::Refunded => true,
            default                                          => false,
        };
    }

    // Dozwolone przejścia stanów
    /** @return self[] */
    public function allowedTransitions(): array {
        return match($this) {
            self::Pending    => [self::Processing, self::Canceled],
            self::Processing => [self::Shipped, self::Canceled],
            self::Shipped    => [self::Delivered],
            self::Delivered  => [self::Refunded],
            self::Canceled,
            self::Refunded   => [],  // stany finalne — brak przejść
        };
    }

    public function canTransitionTo(self $newStatus): bool {
        return in_array($newStatus, $this->allowedTransitions(), strict: true);
    }
}

echo "--- OrderStatus (string backed) ---\n";
foreach (OrderStatus::cases() as $status) {
    $final = $status->isFinal() ? '[FINALNY]' : '';
    echo sprintf("  %-11s = '%-12s' → %s %s\n",
        $status->name, $status->value, $status->label(), $final);
}

echo "\n--- from() i tryFrom() ---\n";
// from() — zwraca case lub rzuca ValueError
$s1 = OrderStatus::from('processing');
echo "from('processing') → {$s1->name}\n";

// tryFrom() — zwraca case lub null (bez wyjątku)
$s2 = OrderStatus::tryFrom('unknown');
echo "tryFrom('unknown') → " . ($s2?->name ?? 'null') . "\n";

try {
    OrderStatus::from('invalid');
} catch (\ValueError $e) {
    echo "from('invalid') rzuca: " . $e->getMessage() . "\n";
}

// --- Maszyna stanów ---
echo "\n--- Maszyna stanów OrderStatus ---\n";

function transition(OrderStatus $current, OrderStatus $target): string {
    if ($current->canTransitionTo($target)) {
        return "OK: {$current->name} → {$target->name}";
    }
    return "BŁĄD: nie można przejść z {$current->name} do {$target->name}";
}

echo transition(OrderStatus::Pending,    OrderStatus::Processing) . "\n";
echo transition(OrderStatus::Processing, OrderStatus::Shipped)     . "\n";
echo transition(OrderStatus::Shipped,    OrderStatus::Canceled)    . "\n"; // błąd
echo transition(OrderStatus::Delivered,  OrderStatus::Refunded)    . "\n";

// --- Int backed enum ---
echo "\n--- Priority (int backed) ---\n";

enum Priority: int {
    case Low    = 1;
    case Normal = 5;
    case High   = 10;
    case Critical = 100;

    public function label(): string {
        return match($this) {
            self::Low      => 'Niski',
            self::Normal   => 'Normalny',
            self::High     => 'Wysoki',
            self::Critical => 'Krytyczny',
        };
    }

    public function isHigherThan(self $other): bool {
        return $this->value > $other->value;
    }
}

foreach (Priority::cases() as $p) {
    echo "  {$p->name} (value={$p->value}) → {$p->label()}\n";
}

$p1 = Priority::High;
$p2 = Priority::Normal;
echo "\nHigh > Normal: " . ($p1->isHigherThan($p2) ? 'tak' : 'nie') . "\n";

// Backed enum w array i sortowanie
echo "\n--- Sortowanie zadań wg priorytetu ---\n";
$tasks = [
    ['name' => 'Aktualizacja docs',  'priority' => Priority::Low],
    ['name' => 'Naprawa buga #42',   'priority' => Priority::Critical],
    ['name' => 'Code review',        'priority' => Priority::Normal],
    ['name' => 'Deploy hotfix',      'priority' => Priority::High],
];

usort($tasks, fn($a, $b) => $b['priority']->value <=> $a['priority']->value);
foreach ($tasks as $task) {
    echo "  [{$task['priority']->label()}] {$task['name']}\n";
}

// Backed enum jako klucz tablicy (przez ->value)
echo "\n--- Enum jako klucz w konfiguracji ---\n";
$config = [
    OrderStatus::Pending->value    => ['color' => 'yellow', 'icon' => '⏳'],
    OrderStatus::Processing->value => ['color' => 'blue',   'icon' => '⚙️'],
    OrderStatus::Shipped->value    => ['color' => 'purple', 'icon' => '📦'],
    OrderStatus::Delivered->value  => ['color' => 'green',  'icon' => '✅'],
    OrderStatus::Canceled->value   => ['color' => 'red',    'icon' => '❌'],
];

$current = OrderStatus::Shipped;
$cfg = $config[$current->value];
echo "Status '{$current->label()}': kolor={$cfg['color']}, ikona={$cfg['icon']}\n";
