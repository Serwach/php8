<?php declare(strict_types=1);
// Wymaga: PHP 8.0+

echo "=== PHP 8.0: Union Types ===\n\n";

// Funkcja akceptuje int LUB string
function formatIdentifier(int|string $id): string {
    return is_int($id) ? "ID: #$id" : "SKU: $id";
}

// Zwraca float LUB false
function safeDivide(int|float $a, int|float $b): float|false {
    if ($b == 0) return false;
    return $a / $b;
}

echo formatIdentifier(42)      . "\n";  // ID: #42
echo formatIdentifier('A-001') . "\n";  // SKU: A-001

$r1 = safeDivide(10, 3);
$r2 = safeDivide(5, 0);
echo "10/3 = " . ($r1 !== false ? round($r1, 4) : "błąd") . "\n";
echo " 5/0 = " . ($r2 !== false ? $r2 : "błąd dzielenia przez 0") . "\n\n";

// Union types w właściwościach klasy
class OrderLine {
    public function __construct(
        public int|string  $productId,    // ID lub SKU
        public int|float   $qty,          // sztuki lub kilogramy
        public float|null  $customPrice,  // null = użyj ceny katalogowej
    ) {}

    public function display(): string {
        $price = $this->customPrice !== null
            ? number_format($this->customPrice, 2) . " PLN (custom)"
            : "cena katalogowa";

        return sprintf(
            "Produkt %-10s | Qty: %-5s | %s",
            $this->productId,
            $this->qty,
            $price
        );
    }
}

$lines = [
    new OrderLine(1,        2,   null),
    new OrderLine('MOUSE',  5,   39.99),
    new OrderLine('CABLE',  1.5, null),  // 1.5 metra
];

foreach ($lines as $line) {
    echo $line->display() . "\n";
}

echo "\n--- Weryfikacja typów ---\n";
echo "gettype(1):     " . gettype($lines[0]->productId) . "\n";
echo "gettype('MOUSE'): " . gettype($lines[1]->productId) . "\n";
echo "gettype(1.5):   " . gettype($lines[2]->qty) . "\n";
