<?php declare(strict_types=1);
// Wymaga: PHP 8.3+

echo "=== PHP 8.3: mb_str_pad() ===\n\n";

// str_pad() liczy BAJTY, nie znaki — niepoprawne dla UTF-8
// mb_str_pad() liczy ZNAKI (multibyte-aware) — poprawne dla UTF-8, polskich liter itp.

// Sygnatura identyczna ze str_pad():
// mb_str_pad(string $input, int $length, string $pad_string = ' ',
//            int $pad_type = STR_PAD_RIGHT, ?string $encoding = null): string

// --- Problem z str_pad i UTF-8 ---
echo "--- Problem: str_pad nie rozumie UTF-8 ---\n";

$words = ['PHP', 'Zażółć', 'Hello', 'Привет', 'こんにちは'];
foreach ($words as $word) {
    $padded      = str_pad($word, 12);
    $paddedMb    = mb_str_pad($word, 12);
    $bytLen      = strlen($word);
    $charLen     = mb_strlen($word);

    echo "  '$word' (bytes=$bytLen, chars=$charLen):\n";
    echo "    str_pad:    |$padded| (długość: " . strlen($padded) . " bajtów)\n";
    echo "    mb_str_pad: |$paddedMb| (długość: " . mb_strlen($paddedMb) . " znaków)\n";
}

// --- Wszystkie tryby paddingu ---
echo "\n--- Tryby paddingu ---\n";

$text = 'Zażółć';
$len  = 15;

$right  = mb_str_pad($text, $len);                       // domyślnie STR_PAD_RIGHT
$left   = mb_str_pad($text, $len, ' ', STR_PAD_LEFT);
$both   = mb_str_pad($text, $len, ' ', STR_PAD_BOTH);
$custom = mb_str_pad($text, $len, '─', STR_PAD_BOTH);
$star   = mb_str_pad($text, $len, '*', STR_PAD_LEFT);
$arrow  = mb_str_pad($text, $len, '→', STR_PAD_RIGHT);

echo "  STR_PAD_RIGHT: |$right|\n";
echo "  STR_PAD_LEFT:  |$left|\n";
echo "  STR_PAD_BOTH:  |$both|\n";
echo "  BOTH z '─':    |$custom|\n";
echo "  LEFT z '*':    |$star|\n";
echo "  RIGHT z '→':   |$arrow|\n";

// --- Praktyczne zastosowanie: tabela ASCII ---
echo "\n--- Tabela produktów (UTF-8 safe) ---\n";

$products = [
    ['sku' => 'LAPTOP-X1',   'name' => 'Laptop Pro 15"',        'price' => 2999.99, 'qty' => 5],
    ['sku' => 'MYSZKA-001',  'name' => 'Mysz bezprzewodowa',    'price' => 89.99,   'qty' => 42],
    ['sku' => 'KLAW-MECH',   'name' => 'Klawiatura mechaniczna','price' => 349.99,  'qty' => 12],
    ['sku' => 'ZESTAW-RGB',  'name' => 'Zestaw gamingowy RGB',  'price' => 699.99,  'qty' => 8],
    ['sku' => 'SŁUCH-BT',    'name' => 'Słuchawki Bluetooth',   'price' => 199.99,  'qty' => 20],
];

// Oblicz szerokości kolumn
$colSku   = max(array_map(fn($p) => mb_strlen($p['sku']), $products)) + 2;
$colName  = max(array_map(fn($p) => mb_strlen($p['name']), $products)) + 2;
$colPrice = 10;
$colQty   = 6;

$sep = '┼' . str_repeat('─', $colSku) . '┼' . str_repeat('─', $colName)
     . '┼' . str_repeat('─', $colPrice) . '┼' . str_repeat('─', $colQty) . '┤';

// Nagłówek
echo '┌' . str_repeat('─', $colSku) . '┬' . str_repeat('─', $colName)
   . '┬' . str_repeat('─', $colPrice) . '┬' . str_repeat('─', $colQty) . '┐' . "\n";

echo '│' . mb_str_pad(' SKU', $colSku)
   . '│' . mb_str_pad(' Nazwa', $colName)
   . '│' . mb_str_pad(' Cena', $colPrice)
   . '│' . mb_str_pad(' Qty', $colQty) . '│' . "\n";

echo $sep . "\n";

foreach ($products as $p) {
    $price = number_format($p['price'], 2) . ' PLN';
    echo '│' . mb_str_pad(' ' . $p['sku'], $colSku)
       . '│' . mb_str_pad(' ' . $p['name'], $colName)
       . '│' . mb_str_pad(' ' . $price, $colPrice)
       . '│' . mb_str_pad(' ' . $p['qty'], $colQty) . '│' . "\n";
}

echo '└' . str_repeat('─', $colSku) . '┴' . str_repeat('─', $colName)
   . '┴' . str_repeat('─', $colPrice) . '┴' . str_repeat('─', $colQty) . '┘' . "\n";

// --- Padding z wieloznakowymi pad_string ---
echo "\n--- Wieloznakowy pad_string ---\n";

$title = 'ZAMÓWIENIE #1001';
echo mb_str_pad($title, 40, ' =-= ', STR_PAD_BOTH) . "\n";
echo mb_str_pad('',     40, '═')                   . "\n";

// --- Kodowanie (encoding param) ---
echo "\n--- Kodowanie jawne ---\n";
$utf8   = mb_str_pad('Zażółć', 15, ' ', STR_PAD_BOTH, 'UTF-8');
echo "UTF-8: |$utf8| (chars=" . mb_strlen($utf8) . ")\n";
