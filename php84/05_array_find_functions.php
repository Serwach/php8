<?php declare(strict_types=1);
// Wymaga: PHP 8.4+

echo "=== PHP 8.4: array_find, array_find_key, array_any, array_all ===\n\n";

// Nowe funkcje tablicowe PHP 8.4:
// - array_find($array, $callback)     → pierwszy pasujący element lub null
// - array_find_key($array, $callback) → klucz pierwszego pasującego elementu lub null
// - array_any($array, $callback)      → true jeśli KTÓRYKOLWIEK element pasuje
// - array_all($array, $callback)      → true jeśli WSZYSTKIE elementy pasują

// Wszystkie zachowują klucze (nie resortują), nie modyfikują oryginału

// --- Dane testowe ---
$products = [
    ['id' => 1, 'sku' => 'A001', 'name' => 'Laptop Pro',   'price' => 2999.99, 'qty' => 5,  'active' => true],
    ['id' => 2, 'sku' => 'B002', 'name' => 'Mysz BT',      'price' => 89.99,   'qty' => 0,  'active' => true],
    ['id' => 3, 'sku' => 'C003', 'name' => 'Klawiatura',   'price' => 149.99,  'qty' => 15, 'active' => true],
    ['id' => 4, 'sku' => 'D004', 'name' => 'Monitor QHD',  'price' => 899.99,  'qty' => 3,  'active' => false],
    ['id' => 5, 'sku' => 'E005', 'name' => 'Słuchawki BT', 'price' => 199.99,  'qty' => 8,  'active' => true],
    ['id' => 6, 'sku' => 'F006', 'name' => 'Kamera USB',   'price' => 79.99,   'qty' => 0,  'active' => true],
];

// --- array_find() ---
echo "--- array_find() — pierwszy pasujący element ---\n";

// Znajdź pierwszy produkt bez stocku
$outOfStock = array_find($products, fn($p) => $p['qty'] === 0);
echo "Pierwszy out-of-stock: " . ($outOfStock ? $outOfStock['name'] : 'brak') . "\n";

// Znajdź pierwszy aktywny produkt powyżej 1000 PLN
$expensive = array_find($products, fn($p) => $p['active'] && $p['price'] > 1000);
echo "Aktywny > 1000 PLN: " . ($expensive ? $expensive['name'] . ' (' . $expensive['price'] . ')' : 'brak') . "\n";

// Znajdź produkt po SKU
$bySkuFinder = fn(string $sku) => array_find($products, fn($p) => $p['sku'] === $sku);
$found = $bySkuFinder('C003');
echo "Szukam SKU=C003: " . ($found ? $found['name'] : 'brak') . "\n";
$notFound = $bySkuFinder('Z999');
echo "Szukam SKU=Z999: " . ($notFound ? $notFound['name'] : 'brak') . "\n\n";

// --- array_find_key() ---
echo "--- array_find_key() — klucz pierwszego pasującego ---\n";

$key1 = array_find_key($products, fn($p) => $p['qty'] === 0);
echo "Klucz pierwszego out-of-stock: $key1 (SKU=" . $products[$key1]['sku'] . ")\n";

$key2 = array_find_key($products, fn($p) => !$p['active']);
echo "Klucz pierwszego nieaktywnego: " . ($key2 !== null ? "$key2 (SKU=" . $products[$key2]['sku'] . ")" : 'null') . "\n";

$key3 = array_find_key($products, fn($p) => $p['price'] > 5000);
echo "Klucz > 5000 PLN: " . var_export($key3, true) . " (null = nie znaleziono)\n\n";

// --- array_any() ---
echo "--- array_any() — czy którykolwiek pasuje ---\n";

$hasOutOfStock  = array_any($products, fn($p) => $p['qty'] === 0);
$hasInactive    = array_any($products, fn($p) => !$p['active']);
$hasAbove5000   = array_any($products, fn($p) => $p['price'] > 5000);
$hasNegativeQty = array_any($products, fn($p) => $p['qty'] < 0);

echo "Ma out-of-stock:    " . ($hasOutOfStock ? 'tak ⚠️' : 'nie ✓') . "\n";
echo "Ma nieaktywne:      " . ($hasInactive   ? 'tak ⚠️' : 'nie ✓') . "\n";
echo "Ma ceny > 5000 PLN: " . ($hasAbove5000  ? 'tak' : 'nie') . "\n";
echo "Ma ujemne qty:      " . ($hasNegativeQty ? 'tak ⚠️' : 'nie ✓') . "\n\n";

// --- array_all() ---
echo "--- array_all() — czy wszystkie pasują ---\n";

$allActive     = array_all($products, fn($p) => $p['active']);
$allHavePrice  = array_all($products, fn($p) => $p['price'] > 0);
$allInStock    = array_all($products, fn($p) => $p['qty'] > 0);
$allHaveSku    = array_all($products, fn($p) => !empty($p['sku']));

echo "Wszystkie aktywne:     " . ($allActive    ? 'tak' : 'nie ✗') . "\n";
echo "Wszystkie mają cenę>0: " . ($allHavePrice ? 'tak ✓' : 'nie') . "\n";
echo "Wszystkie na stanie:   " . ($allInStock   ? 'tak' : 'nie ✗') . "\n";
echo "Wszystkie mają SKU:    " . ($allHaveSku   ? 'tak ✓' : 'nie') . "\n\n";

// --- Stara metoda vs nowe funkcje ---
echo "--- Stary sposób vs nowe funkcje ---\n";

// STARY: array_filter + reset
$oldFind = reset(array_filter($products, fn($p) => $p['qty'] === 0)) ?: null;

// NOWY: array_find
$newFind = array_find($products, fn($p) => $p['qty'] === 0);

echo "Stary (reset+filter): " . ($oldFind ? $oldFind['sku'] : 'null') . "\n";
echo "Nowy (array_find):    " . ($newFind ? $newFind['sku'] : 'null') . "\n\n";

// STARY: count(array_filter) > 0
$oldAny = count(array_filter($products, fn($p) => $p['price'] > 1000)) > 0;

// NOWY: array_any
$newAny = array_any($products, fn($p) => $p['price'] > 1000);

echo "Stary (count>0): " . ($oldAny ? 'true' : 'false') . "\n";
echo "Nowy (array_any): " . ($newAny ? 'true' : 'false') . "\n\n";

// --- Praktyczny przykład: walidacja koszyka ---
echo "--- Walidacja koszyka ---\n";

function validateCart(array $items): array {
    $errors = [];

    if (!array_any($items, fn($i) => $i['qty'] > 0)) {
        $errors[] = "Koszyk jest pusty";
    }

    if (array_any($items, fn($i) => $i['price'] <= 0)) {
        $invalidItem = array_find($items, fn($i) => $i['price'] <= 0);
        $errors[] = "Produkt '{$invalidItem['sku']}' ma nieprawidłową cenę";
    }

    if (!array_all($items, fn($i) => !empty($i['sku']))) {
        $errors[] = "Wszystkie pozycje muszą mieć SKU";
    }

    return $errors;
}

$cart    = [['sku' => 'A001', 'qty' => 2, 'price' => 99.99], ['sku' => 'B002', 'qty' => 1, 'price' => 49.99]];
$badCart = [['sku' => 'A001', 'qty' => 1, 'price' => -5.0],  ['sku' => '',    'qty' => 0, 'price' => 0.0]];

$errors1 = validateCart($cart);
echo "Koszyk poprawny: " . (empty($errors1) ? 'tak ✓' : "błędy: " . implode(', ', $errors1)) . "\n";

$errors2 = validateCart($badCart);
echo "Koszyk błędny:\n";
foreach ($errors2 as $e) echo "  - $e\n";
