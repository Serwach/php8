<?php declare(strict_types=1);
// Wymaga: PHP 8.5+

echo "=== PHP 8.5: Kompleksowe demo wszystkich nowości ===\n\n";

// Łączy: array_first/last + #[NoDiscard] + exit jako callable
// Kontekst: system obsługi koszyka zakupowego + checkout pipeline

// ============================================================
// MODELE DOMENOWE
// ============================================================

readonly class Money {
    public function __construct(
        public float  $amount,
        public string $currency = 'PLN',
    ) {}

    #[\NoDiscard('Money is immutable — assign the result')]
    public function add(self $other): self {
        return new self(round($this->amount + $other->amount, 2), $this->currency);
    }

    #[\NoDiscard('Money is immutable — assign the result')]
    public function multiply(float $factor): self {
        return new self(round($this->amount * $factor, 2), $this->currency);
    }

    public function isZero(): bool { return $this->amount === 0.0; }
    public function format(): string {
        return number_format($this->amount, 2, '.', ' ') . ' ' . $this->currency;
    }
    public function __toString(): string { return $this->format(); }
}

readonly class CartItem {
    public function __construct(
        public string $sku,
        public string $name,
        public int    $qty,
        public Money  $unitPrice,
    ) {}

    public function lineTotal(): Money {
        return $this->unitPrice->multiply($this->qty);
    }
}

class Cart {
    private array $items    = [];
    private array $coupons  = [];

    #[\NoDiscard('Cart is immutable — assign the returned instance')]
    public function addItem(CartItem $item): static {
        $clone = clone $this;
        $clone->items[$item->sku] = $item;
        return $clone;
    }

    #[\NoDiscard('Cart is immutable — assign the returned instance')]
    public function removeItem(string $sku): static {
        $clone = clone $this;
        unset($clone->items[$sku]);
        return $clone;
    }

    #[\NoDiscard('Cart is immutable — assign the returned instance')]
    public function applyCoupon(string $code, float $discountPct): static {
        $clone = clone $this;
        $clone->coupons[$code] = $discountPct;
        return $clone;
    }

    public function items(): array   { return $this->items; }
    public function coupons(): array { return $this->coupons; }
    public function isEmpty(): bool  { return empty($this->items); }

    public function subtotal(): Money {
        $total = 0.0;
        foreach ($this->items as $item) {
            $total += $item->lineTotal()->amount;
        }
        return new Money(round($total, 2));
    }

    public function totalDiscount(): float {
        return array_sum($this->coupons);
    }

    public function total(): Money {
        $sub  = $this->subtotal()->amount;
        $disc = $sub * ($this->totalDiscount() / 100);
        return new Money(round($sub - $disc, 2));
    }
}

// ============================================================
// CHECKOUT PIPELINE z #[NoDiscard]
// ============================================================

class CheckoutResult {
    public function __construct(
        public readonly bool   $success,
        public readonly string $orderId,
        public readonly string $message,
    ) {}
}

class CheckoutPipeline {
    private array $steps        = [];
    private array $onErrorHooks = [];

    #[\NoDiscard('CheckoutPipeline is immutable — assign the returned instance')]
    public function pipe(string $name, callable $step): static {
        $clone = clone $this;
        $clone->steps[$name] = $step;
        return $clone;
    }

    #[\NoDiscard('CheckoutPipeline is immutable — assign the returned instance')]
    public function onError(callable $handler): static {
        $clone = clone $this;
        $clone->onErrorHooks[] = $handler;
        return $clone;
    }

    public function run(Cart $cart): CheckoutResult {
        $ctx = ['cart' => $cart, 'orderId' => null];

        foreach ($this->steps as $name => $step) {
            try {
                echo "  [STEP] $name\n";
                $ctx = $step($ctx);
            } catch (\Throwable $e) {
                foreach ($this->onErrorHooks as $hook) {
                    $hook($e, $name);
                }
                return new CheckoutResult(false, '', $e->getMessage());
            }
        }

        return new CheckoutResult(true, $ctx['orderId'] ?? 'ORD-000', 'OK');
    }

    public function firstStep(): ?string { return array_first(array_keys($this->steps)); }
    public function lastStep(): ?string  { return array_last(array_keys($this->steps)); }
    public function stepCount(): int     { return count($this->steps); }
}

// ============================================================
// DEMONSTRACJA
// ============================================================

$warnings = [];
set_error_handler(function(int $errno, string $errstr) use (&$warnings): bool {
    if ($errno === E_WARNING) { $warnings[] = $errstr; return true; }
    return false;
});

// --- 1. Budowanie koszyka ---
echo "=== 1. Budowanie koszyka (Cart z #[NoDiscard]) ===\n\n";

$cart = new Cart();
$cart = $cart
    ->addItem(new CartItem('LAPTOP-15',  'Laptop 15"',    1, new Money(3499.00)))
    ->addItem(new CartItem('MOUSE-WIRE', 'Mysz USB',      2, new Money(49.99)))
    ->addItem(new CartItem('BAG-17',     'Torba 17"',     1, new Money(129.99)))
    ->applyCoupon('SAVE10', 10.0);

echo "Pozycje w koszyku: " . count($cart->items()) . "\n";
foreach ($cart->items() as $item) {
    printf("  %-20s qty=%-2d jednostka=%-12s razem=%s\n",
        $item->sku, $item->qty,
        $item->unitPrice->format(),
        $item->lineTotal()->format()
    );
}
echo "Rabat kuponowy:  " . $cart->totalDiscount() . "%\n";
echo "Kwota brutto:    " . $cart->subtotal() . "\n";
echo "Do zapłaty:      " . $cart->total() . "\n\n";

// --- array_first / array_last na koszyku ---
echo "=== 2. array_first / array_last ===\n\n";

$items       = array_values($cart->items());
$firstItem   = array_first($items);
$lastItem    = array_last($items);

echo "Pierwsza pozycja:   {$firstItem->sku} ({$firstItem->lineTotal()})\n";
echo "Ostatnia pozycja:   {$lastItem->sku} ({$lastItem->lineTotal()})\n";

// Droższa niż 1000 PLN
$expensive = array_find($items, fn(CartItem $i) => $i->lineTotal()->amount > 1000);
echo "Droga pozycja (>1000):  " . ($expensive?->sku ?? 'brak') . "\n";

$allAffordable = array_all($items, fn(CartItem $i) => $i->lineTotal()->amount < 10000);
echo "Wszystkie <10000:   " . ($allAffordable ? 'tak' : 'nie') . "\n\n";

// Koszyk pusty edge case
$empty = new Cart();
echo "Pierwszy element pustego koszyka: " . var_export(array_first(array_values($empty->items())), true) . "\n\n";

// --- #[NoDiscard] — błędne użycie ---
echo "=== 3. #[NoDiscard] — pułapki ===\n\n";

$buggyCart = new Cart();
$buggyCart->addItem(new CartItem('SKU-X', 'Produkt X', 1, new Money(99.0))); // ← warning
$buggyCart->applyCoupon('HOLIDAY', 5.0);                                     // ← warning

echo "Pozycje po 'dodaniu' (błąd): " . count($buggyCart->items()) . " (oczekiwano 1, jest 0!)\n";

$buggyMoney = new Money(500.0);
$buggyMoney->add(new Money(100.0));     // ← warning
$buggyMoney->multiply(1.23);            // ← warning

echo "Kwota po 'dodaniu' (błąd):   {$buggyMoney->format()} (500 zł, nie 600!)\n";
echo "\nZłapane warningi #[NoDiscard]: " . count($warnings) . "\n";
foreach ($warnings as $w) {
    echo "  ⚠️  $w\n";
}
$warnings = [];
echo "\n";

// --- Checkout pipeline ---
echo "=== 4. Checkout pipeline ===\n\n";

$exitFn = exit(...); // PHP 8.5 — exit jako callable

$pipeline = new CheckoutPipeline();
$pipeline = $pipeline
    ->pipe('validate_cart', function(array $ctx): array {
        if ($ctx['cart']->isEmpty()) {
            throw new \RuntimeException("Koszyk jest pusty");
        }
        echo "    Pozycji: " . count($ctx['cart']->items()) . " ✓\n";
        return $ctx;
    })
    ->pipe('check_stock', function(array $ctx): array {
        // uproszczone — w realu API magazynowe
        $items = array_values($ctx['cart']->items());
        $first = array_first($items);
        echo "    Weryfikacja od: {$first->sku}\n";
        $last = array_last($items);
        echo "    Weryfikacja do: {$last->sku}\n";
        return $ctx;
    })
    ->pipe('calculate_total', function(array $ctx): array {
        $total = $ctx['cart']->total();
        echo "    Łączna kwota: {$total}\n";
        return $ctx;
    })
    ->pipe('create_order', function(array $ctx): array {
        $ctx['orderId'] = 'ORD-' . date('Ymd') . '-' . mt_rand(1000, 9999);
        echo "    Zamówienie: {$ctx['orderId']}\n";
        return $ctx;
    })
    ->onError(function(\Throwable $e, string $step): void {
        echo "  [BŁĄD] krok '$step': " . $e->getMessage() . "\n";
        // W prawdziwym CLI: $exitFn(1) zakończyłoby proces
        echo "  [INFO] exit(1) byłoby wywołane: " . get_class($exitFn) . "\n";
    });

echo "Pipeline: " . $pipeline->firstStep() . " → ... → " . $pipeline->lastStep()
    . " (" . $pipeline->stepCount() . " kroków)\n\n";

// Pomyślny checkout
echo "--- Checkout: koszyk z pozycjami ---\n";
$result = $pipeline->run($cart);
echo "Wynik: " . ($result->success ? "✓ SUKCES" : "✗ BŁĄD") . "\n";
echo "OrderID: {$result->orderId}\n\n";

// Nieudany checkout — pusty koszyk
echo "--- Checkout: pusty koszyk ---\n";
$result2 = $pipeline->run(new Cart());
echo "Wynik: " . ($result2->success ? "✓ SUKCES" : "✗ BŁĄD") . "\n";
echo "Powód: {$result2->message}\n\n";

// --- exit jako callable w szczegółach ---
echo "=== 5. exit(...) jako callable ===\n\n";

$handlers = [
    'log'  => fn(\Throwable $e) => error_log($e->getMessage()),
    'exit' => exit(...),
    'noop' => fn(\Throwable $e) => null,
];

$first = array_first(array_values($handlers));
$last  = array_last(array_values($handlers));

echo "Pierwszy handler: " . get_class($first) . "\n";
echo "Ostatni handler:  " . get_class($last) . "\n";
echo "exit jest callable: " . (is_callable($handlers['exit']) ? 'tak ✓' : 'nie') . "\n";
echo "exit klasa:         " . get_class($handlers['exit']) . "\n\n";

// Przekazywanie exit do zarejestrowanego obsługiwacza
function registerShutdownHandler(callable $fn, int $code = 0): string {
    return "Zarejestrowano: " . get_class($fn) . " z kodem $code";
}

echo registerShutdownHandler(exit(...), 1) . "\n\n";

// --- Podsumowanie PHP 8.5 ---
echo "=== Podsumowanie PHP 8.5 ===\n\n";

$features = [
    ['feature' => 'array_first()',   'benefit' => 'Czysty, semantyczny dostęp do pierwszego elementu; null dla pustej tablicy'],
    ['feature' => 'array_last()',    'benefit' => 'Czysty, semantyczny dostęp do ostatniego elementu; null dla pustej tablicy'],
    ['feature' => 'exit jako fn',    'benefit' => 'exit/die są teraz callable — można je przekazywać jako first-class function'],
    ['feature' => '#[NoDiscard]',    'benefit' => 'E_WARNING gdy wynik ignorowany — chroni immutable builders i value objects'],
];

$first = array_first($features);
$last  = array_last($features);

echo "Nowości PHP 8.5 (" . count($features) . " cechy):\n";
foreach ($features as $f) {
    printf("  %-20s — %s\n", $f['feature'], $f['benefit']);
}
echo "\nPierwsza cecha: {$first['feature']}\n";
echo "Ostatnia cecha: {$last['feature']}\n";

restore_error_handler();
echo "\n=== Demo PHP 8.5 zakończone ===\n";
