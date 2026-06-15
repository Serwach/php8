<?php declare(strict_types=1);
// Wymaga: PHP 8.4+

echo "=== PHP 8.4: BcMath\\Number — Precyzja w e-commerce ===\n\n";

// BcMath\Number — obiektowe API dla operacji na liczbach o dowolnej precyzji
// Wcześniej: funkcje bcadd(), bcmul() — szpetne i trudne w użyciu
// PHP 8.4: BcMath\Number z przeciążonymi operatorami arytmetycznymi i porównaniami

// Dlaczego to ważne dla e-commerce?
// float: 0.1 + 0.2 = 0.30000000000000004 (IEEE 754!)
// BcMath\Number: dokładny wynik bez błędów zmiennoprzecinkowych

// --- Problem z float ---
echo "--- Dlaczego float jest problematyczny ---\n";
$a = 0.1 + 0.2;
echo "0.1 + 0.2 (float): $a\n";
echo "=== 0.3? " . (0.1 + 0.2 === 0.3 ? 'tak' : 'nie! (IEEE 754 floating point error)') . "\n\n";

// --- BcMath\Number: podstawowe operacje ---
echo "--- BcMath\\Number: podstawowe operacje ---\n";

$price    = new \BcMath\Number('99.99');
$qty      = new \BcMath\Number('3');
$taxRate  = new \BcMath\Number('0.23');
$shipping = new \BcMath\Number('9.99');

$subtotal  = $price * $qty;        // 299.97 (BcMath\Number)
$taxAmount = $subtotal * $taxRate; // 68.9931
$total     = $subtotal + $taxAmount + $shipping; // 378.9631
$rounded   = $total->round(2);     // 378.96

echo "Cena jedn.:  $price PLN\n";
echo "Qty:         $qty\n";
echo "Subtotal:    $subtotal PLN\n";
echo "VAT 23%:     $taxAmount PLN\n";
echo "Shipping:    $shipping PLN\n";
echo "TOTAL:       $total PLN\n";
echo "Rounded(2):  $rounded PLN\n\n";

// --- Operatory porównania ---
echo "--- Operatory porównania ---\n";
$a = new \BcMath\Number('100.00');
$b = new \BcMath\Number('99.99');
$c = new \BcMath\Number('100.00');

echo "100.00 > 99.99:  " . ($a > $b  ? 'true' : 'false') . "\n";
echo "100.00 < 99.99:  " . ($a < $b  ? 'true' : 'false') . "\n";
echo "100.00 == 100.00:" . ($a == $c  ? 'true' : 'false') . "\n";
echo "100.00 === 100.00:" . ($a === $c ? 'true (same value)' : 'false (different objects)') . "\n\n";

// --- Zaokrąglanie ---
echo "--- round(), ceil(), floor() ---\n";
$n = new \BcMath\Number('2.5678901');
echo "Wartość:       $n\n";
echo "round(2):      " . $n->round(2)  . "\n"; // 2.57
echo "round(4):      " . $n->round(4)  . "\n"; // 2.5679
echo "round(0):      " . $n->round(0)  . "\n"; // 3
echo "floor():       " . $n->floor()   . "\n"; // 2
echo "ceil():        " . $n->ceil()    . "\n\n"; // 3

// --- Dzielenie z precyzją ---
echo "--- Dzielenie (precyzja) ---\n";
$one   = new \BcMath\Number('1');
$three = new \BcMath\Number('3');
$result = $one / $three; // 0.333...

echo "1 / 3 = $result\n";
echo "1 / 3 zaokrąglone(6) = " . $result->round(6) . "\n";
echo "1 / 3 zaokrąglone(2) = " . $result->round(2) . "\n\n";

// --- Praktyczny przykład: koszyk z dokładnymi cenami ---
echo "--- Koszyk zamówienia (dokładne ceny) ---\n";

class CartItem {
    public readonly \BcMath\Number $lineTotal;

    public function __construct(
        public readonly string $sku,
        public readonly \BcMath\Number $unitPrice,
        public readonly \BcMath\Number $qty,
    ) {
        $this->lineTotal = $this->unitPrice * $this->qty;
    }
}

$items = [
    new CartItem('LAPTOP',   new \BcMath\Number('2999.99'), new \BcMath\Number('1')),
    new CartItem('MOUSE',    new \BcMath\Number('49.99'),   new \BcMath\Number('2')),
    new CartItem('KEYBOARD', new \BcMath\Number('149.99'),  new \BcMath\Number('1')),
    new CartItem('CABLE',    new \BcMath\Number('19.99'),   new \BcMath\Number('3')),
];

$zero = new \BcMath\Number('0');
$subtotalCart = array_reduce(
    $items,
    fn(\BcMath\Number $carry, CartItem $item) => $carry + $item->lineTotal,
    $zero
);

$vat          = $subtotalCart * new \BcMath\Number('0.23');
$shippingCost = new \BcMath\Number('9.99');
$grandTotal   = $subtotalCart + $vat + $shippingCost;

echo sprintf("%-12s %8s  %5s  %10s\n", 'SKU', 'Cena', 'Qty', 'Razem');
echo str_repeat('─', 42) . "\n";
foreach ($items as $item) {
    printf("%-12s %8s  %5s  %10s\n",
        $item->sku,
        $item->unitPrice->round(2),
        $item->qty,
        $item->lineTotal->round(2)
    );
}
echo str_repeat('─', 42) . "\n";
printf("%-29s %10s\n", 'Subtotal:', $subtotalCart->round(2));
printf("%-29s %10s\n", 'VAT 23%:', $vat->round(2));
printf("%-29s %10s\n", 'Shipping:', $shippingCost);
echo str_repeat('═', 42) . "\n";
printf("%-29s %10s\n", 'TOTAL:', $grandTotal->round(2));

// --- Waluty i kursy przeliczeniowe ---
echo "\n--- Przeliczenie walut (bez błędów float) ---\n";

$priceInPLN  = new \BcMath\Number('2999.99');
$eurRate     = new \BcMath\Number('4.2350');

$priceInEUR  = ($priceInPLN / $eurRate)->round(2);
$priceBackPLN = ($priceInEUR * $eurRate)->round(2);

echo "Cena PLN:         $priceInPLN\n";
echo "Kurs EUR/PLN:     $eurRate\n";
echo "Cena EUR:         $priceInEUR\n";
echo "Powrót do PLN:    $priceBackPLN\n";
echo "Różnica (błąd):   " . ($priceInPLN - $priceBackPLN) . " PLN\n";
