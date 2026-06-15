<?php declare(strict_types=1);
// Wymaga: PHP 8.1+

echo "=== PHP 8.1: First-Class Callable Syntax ===\n\n";

// Składnia: someFunction(...)  → zwraca Closure
// Przed 8.1: Closure::fromCallable('strlen') lub fn($s) => strlen($s)

// --- Funkcje wbudowane ---
echo "--- Funkcje wbudowane jako Closure ---\n";

$strlen  = strlen(...);
$trim    = trim(...);
$strtoupper = strtoupper(...);
$intval  = intval(...);

$words = ['  PHP  ', 'Magento ', ' Symfony', '  Laravel '];
$clean = array_map($trim, $words);
$upper = array_map($strtoupper, $clean);

echo "Oryginalne: " . json_encode($words) . "\n";
echo "Po trim:    " . json_encode($clean) . "\n";
echo "Po upper:   " . json_encode($upper) . "\n\n";

// Veryfikacja — to jest naprawdę Closure
echo "strlen(...) instanceof Closure: " . ($strlen instanceof \Closure ? 'tak' : 'nie') . "\n";
echo "strlen('hello') przez Closure: " . $strlen('hello') . "\n\n";

// --- Metody instancji ---
echo "--- Metody instancji ---\n";

class PriceFormatter {
    public function __construct(private string $currency = 'PLN') {}

    public function format(float $price): string {
        return number_format($price, 2) . ' ' . $this->currency;
    }

    public function isAbove(float $threshold, float $price): bool {
        return $price > $threshold;
    }
}

$formatter = new PriceFormatter('EUR');
$format    = $formatter->format(...);     // Closure z kontekstem $formatter

$prices = [9.99, 49.99, 149.99, 299.99, 999.99];
$formatted = array_map($format, $prices);
echo "Ceny EUR: " . implode(', ', $formatted) . "\n\n";

// --- Metody statyczne ---
echo "--- Metody statyczne ---\n";

class Validator {
    public static function isPositive(float $n): bool { return $n > 0; }
    public static function isInteger(float $n): bool  { return floor($n) === $n; }
    public static function isPercentage(float $n): bool { return $n >= 0 && $n <= 100; }
}

$isPositive = Validator::isPositive(...);
$isInteger  = Validator::isInteger(...);
$isPercent  = Validator::isPercentage(...);

$numbers = [-5.0, 0.0, 3.7, 25.0, 100.0, 150.0];
echo sprintf("%-8s %-12s %-12s %-12s\n", 'Liczba', 'isPositive', 'isInteger', 'isPercent');
foreach ($numbers as $n) {
    echo sprintf(
        "%-8.1f %-12s %-12s %-12s\n",
        $n,
        $isPositive($n) ? 'tak' : 'nie',
        $isInteger($n)  ? 'tak' : 'nie',
        $isPercent($n)  ? 'tak' : 'nie',
    );
}

// --- Pipeline / compose pattern ---
echo "\n--- Pipeline z first-class callables ---\n";

function pipe(mixed $value, callable ...$fns): mixed {
    foreach ($fns as $fn) {
        $value = $fn($value);
    }
    return $value;
}

$process = fn(string $input) => pipe(
    $input,
    trim(...),
    strtolower(...),
    fn($s) => str_replace(' ', '-', $s),  // slug
    fn($s) => preg_replace('/[^a-z0-9-]/', '', $s),
);

$inputs = ['  Hello World!  ', ' PHP 8.1 NEW FEATURES ', 'Magento 2.4 Rocks!!!'];
foreach ($inputs as $input) {
    echo "  '{$input}' → '" . $process($input) . "'\n";
}

// --- Użycie z usort, array_filter, array_reduce ---
echo "\n--- usort + array_filter z callable ---\n";

class Product {
    public function __construct(
        public readonly string $name,
        public readonly float  $price,
        public readonly bool   $active,
    ) {}

    public function isActive(): bool { return $this->active; }
}

$products = [
    new Product('Laptop', 2999.99, true),
    new Product('Phone',  999.99,  false),
    new Product('Tablet', 1499.99, true),
    new Product('Mouse',  49.99,   true),
    new Product('Monitor',799.99,  false),
];

// Filtr przez metodę instancji (nie działa dla każdego obiektu osobno — tu przykład koncepcyjny)
$compareByPrice = fn(Product $a, Product $b) => $a->price <=> $b->price;
$activeProducts = array_filter($products, fn($p) => $p->isActive());

usort($activeProducts, $compareByPrice);

echo "Aktywne produkty (sortowane po cenie):\n";
foreach ($activeProducts as $p) {
    echo "  {$p->name}: " . number_format($p->price, 2) . " PLN\n";
}

// Total przez array_reduce
$total = array_reduce(
    $activeProducts,
    fn(float $carry, Product $p) => $carry + $p->price,
    0.0
);
echo "Łączna wartość: " . number_format($total, 2) . " PLN\n";
