<?php declare(strict_types=1);
// Wymaga: PHP 8.5+

echo "=== PHP 8.5: Połączenie wszystkich nowości ===\n\n";

// array_first/last + #[NoDiscard] + exit jako callable
// w kontekście systemu przetwarzania zamówień

// --- Modele ---

class OrderItem {
    public function __construct(
        public readonly string $sku,
        public readonly int    $qty,
        public readonly float  $price,
    ) {}

    public function lineTotal(): float {
        return round($this->qty * $this->price, 2);
    }
}

class Order {
    /** @param OrderItem[] $items */
    public function __construct(
        public readonly int    $id,
        public readonly string $customerId,
        public readonly array  $items,
        public readonly string $status = 'pending',
    ) {}

    #[\NoDiscard('Order is immutable — assign the returned instance')]
    public function withStatus(string $status): self {
        return new self($this->id, $this->customerId, $this->items, $status);
    }

    public function total(): float {
        return round(array_sum(array_map(fn($i) => $i->lineTotal(), $this->items)), 2);
    }
}

// --- Pipeline przetwarzania ---

class OrderProcessor {
    private array $steps     = [];
    private array $errorHandlers = [];

    #[\NoDiscard('OrderProcessor is immutable — assign the returned instance')]
    public function addStep(string $name, callable $step): static {
        $clone = clone $this;
        $clone->steps[$name] = $step;
        return $clone;
    }

    #[\NoDiscard('OrderProcessor is immutable — assign the returned instance')]
    public function onError(callable $handler): static {
        $clone = clone $this;
        $clone->errorHandlers[] = $handler;
        return $clone;
    }

    public function process(Order $order): Order {
        $current = $order;
        foreach ($this->steps as $name => $step) {
            try {
                echo "  [STEP] $name\n";
                $current = $step($current);
            } catch (\Exception $e) {
                echo "  [ERROR] $name: " . $e->getMessage() . "\n";
                foreach ($this->errorHandlers as $handler) {
                    $handler($e, $name);
                }
                throw $e;
            }
        }
        return $current;
    }

    public function firstStep(): ?string {
        return array_first(array_keys($this->steps));
    }

    public function lastStep(): ?string {
        return array_last(array_keys($this->steps));
    }
}

// --- Demonstracja ---

$warnings = [];
set_error_handler(function(int $e, string $m) use (&$warnings): bool {
    if ($e === E_WARNING) { $warnings[] = $m; return true; }
    return false;
});

echo "--- Tworzenie zamówień ---\n";

$orders = [
    new Order(1001, 'CUST-A', [
        new OrderItem('LAPTOP', 1, 2999.99),
        new OrderItem('MOUSE',  2, 49.99),
    ]),
    new Order(1002, 'CUST-B', [
        new OrderItem('MONITOR', 1, 899.99),
    ]),
    new Order(1003, 'CUST-C', []),     // puste zamówienie
    new Order(1004, 'CUST-D', [
        new OrderItem('KEYBOARD', 1, 149.99),
        new OrderItem('HEADSET',  1, 199.99),
    ]),
];

echo "Zamówień: " . count($orders) . "\n\n";

// --- array_first/last na zamówieniach ---
echo "--- array_first/last ---\n";

$firstOrder = array_first($orders);
$lastOrder  = array_last($orders);

echo "Pierwsze zamówienie: #{$firstOrder->id} (klient={$firstOrder->customerId})\n";
echo "Ostatnie zamówienie: #{$lastOrder->id} (klient={$lastOrder->customerId})\n\n";

// Znajdź pierwsze niepuste zamówienie
$firstNonEmpty = array_find($orders, fn(Order $o) => !empty($o->items));
echo "Pierwsze niepuste: #{$firstNonEmpty->id}\n";

$allNonEmpty = array_all($orders, fn(Order $o) => !empty($o->items));
echo "Wszystkie niepuste: " . ($allNonEmpty ? 'tak' : 'nie ✗') . "\n";

$hasEmpty = array_any($orders, fn(Order $o) => empty($o->items));
echo "Jest puste zamówienie: " . ($hasEmpty ? 'tak ⚠️' : 'nie') . "\n\n";

// --- OrderProcessor z #[NoDiscard] ---
echo "--- OrderProcessor pipeline ---\n";

$processor = new OrderProcessor();
$processor = $processor
    ->addStep('validate', function(Order $order): Order {
        if (empty($order->items)) {
            throw new \RuntimeException("Order #{$order->id} has no items");
        }
        return $order;
    })
    ->addStep('calculate', function(Order $order): Order {
        echo "    Total: " . number_format($order->total(), 2) . " PLN\n";
        return $order;
    })
    ->addStep('approve', function(Order $order): Order {
        return $order->withStatus('processing');
    });

echo "Pipeline: " . $processor->firstStep() . " → ... → " . $processor->lastStep() . "\n\n";

// #[NoDiscard]: błędny kod — wynik ignorowany
echo "Błędny kod (wyniki ignorowane):\n";
$processor->addStep('send_email', fn($o) => $o); // ← warning — nie przypisano!
$processor->onError(fn() => null);                 // ← warning — nie przypisano!
echo "Warningów: " . count($warnings) . "\n\n";
$warnings = [];

// Przetwarzanie poprawnych zamówień
echo "--- Przetwarzanie zamówień ---\n";
$validOrders = array_filter($orders, fn(Order $o) => !empty($o->items));

foreach ($validOrders as $order) {
    echo "Order #{$order->id}:\n";
    try {
        $processed = $processor->process($order);
        echo "    Status: {$order->status} → {$processed->status}\n";
    } catch (\Exception $e) {
        echo "    BŁĄD: " . $e->getMessage() . "\n";
    }
}

// --- exit jako callable w handler błędu CLI ---
echo "\n--- exit jako callable ---\n";
$exitFn = exit(...); // PHP 8.5 — exit jest teraz funkcją

$cliErrorHandler = function(\Exception $e, string $step) use ($exitFn): void {
    echo "  Krytyczny błąd w kroku '$step': " . $e->getMessage() . "\n";
    echo "  W prawdziwym CLI: " . get_class($exitFn) . "(1) zakończyłoby proces\n";
    // $exitFn(1); // wywołałoby exit(1) — nie robimy w demo
};

// Przetwarzanie pustego zamówienia — błąd
$emptyOrder = array_find($orders, fn(Order $o) => empty($o->items));
$safeProcessor = $processor->onError($cliErrorHandler);
try {
    $safeProcessor->process($emptyOrder);
} catch (\Exception $e) {
    echo "(Złapano w zewnętrznym try/catch)\n";
}

restore_error_handler();
echo "\n=== Demo PHP 8.5 zakończone ===\n";
