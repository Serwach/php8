<?php declare(strict_types=1);
// Wymaga: PHP 8.0+

echo "=== PHP 8.0: Named Arguments ===\n\n";

function createProduct(
    string $sku,
    string $name,
    float  $price,
    int    $qty       = 0,
    bool   $active    = true,
    string $category  = 'general',
): array {
    return compact('sku', 'name', 'price', 'qty', 'active', 'category');
}

// Klasycznie — trzeba pamiętać kolejność
$p1 = createProduct('A001', 'Laptop', 2999.00, 10, true, 'electronics');

// Named — czytelne, kolejność dowolna, pomijasz domyślne
$p2 = createProduct(
    sku:      'B002',
    name:     'Mysz bezprzewodowa',
    price:    89.99,
    category: 'accessories',
    // qty=0, active=true — pomijamy, zostają domyślne
);

// Pozycyjne + named (pozycyjne muszą być pierwsze)
$p3 = createProduct('C003', 'Klawiatura', 149.99, qty: 25, category: 'accessories');

echo "P1: " . json_encode($p1, JSON_UNESCAPED_UNICODE) . "\n";
echo "P2: " . json_encode($p2, JSON_UNESCAPED_UNICODE) . "\n";
echo "P3: " . json_encode($p3, JSON_UNESCAPED_UNICODE) . "\n\n";

// Named args w natywnych funkcjach PHP — czytelność ++
$data = [3, 1, 4, 1, 5, 9, 2, 6, 5, 3];

// Stary zapis
$sliced1 = array_slice($data, 2, 4, true);

// Named — wiadomo co robi każdy argument
$sliced2 = array_slice(
    array:         $data,
    offset:        2,
    length:        4,
    preserve_keys: true,
);

echo "array_slice stary:  " . json_encode($sliced1) . "\n";
echo "array_slice named:  " . json_encode($sliced2) . "\n\n";

// Named args przy htmlspecialchars — pomiń środkowe parametry
$html   = '<script>alert("XSS")</script>';
$safe   = htmlspecialchars($html, double_encode: false);
$safeFull = htmlspecialchars(
    string:       $html,
    flags:        ENT_QUOTES | ENT_HTML5,
    encoding:     'UTF-8',
    double_encode: false,
);

echo "Bezpieczny HTML: $safe\n";

// Named args z konstruktorem przez Reflection (przydatne w DI)
class Logger {
    public function __construct(
        public string $channel = 'app',
        public string $level   = 'debug',
        public bool   $bubble  = true,
    ) {}
}

$logger = new Logger(channel: 'orders', level: 'error');
echo "\nLogger: channel={$logger->channel}, level={$logger->level}, bubble=" . ($logger->bubble ? 'true' : 'false') . "\n";
