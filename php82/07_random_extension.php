<?php declare(strict_types=1);
// Wymaga: PHP 8.2+

echo "=== PHP 8.2: Random Extension (nowe obiektowe API) ===\n\n";

// PHP 8.2 wprowadza namespace \Random\ z:
// - Randomizer — główna klasa do generowania liczb losowych
// - Engine\Mt19937 — Mersenne Twister (szybki, deterministyczny)
// - Engine\Xoshiro256StarStar — nowoczesny, szybki generator
// - Engine\SecureRandom — CSPRNG (kryptograficznie bezpieczny, domyślny)
// - Engine\PcgOneseq128XslRr64 — jeszcze jeden szybki generator

// --- Porównanie silników ---
echo "--- Silniki generatora ---\n";

$engines = [
    'Mt19937 (seed=42, deterministyczny)' => new \Random\Engine\Mt19937(42),
    'Xoshiro256StarStar (szybki)'          => new \Random\Engine\Xoshiro256StarStar(),
    'SecureRandom (CSPRNG, krypto)'        => new \Random\Engine\SecureRandom(),
];

foreach ($engines as $name => $engine) {
    $rng  = new \Random\Randomizer($engine);
    $vals = array_map(fn() => $rng->getInt(1, 100), range(1, 5));
    echo "  $name:\n    " . implode(', ', $vals) . "\n";
}

// --- Deterministyczny generator (seed) ---
echo "\n--- Deterministyczny (seed=123) — zawsze ten sam wynik ---\n";
for ($run = 1; $run <= 3; $run++) {
    $rng  = new \Random\Randomizer(new \Random\Engine\Mt19937(123));
    $vals = array_map(fn() => $rng->getInt(1, 10), range(1, 5));
    echo "  Run $run: " . implode(', ', $vals) . "\n";
}
// Wszystkie trzy rundy dają identyczny wynik!

// --- getInt, getFloat, getBytes ---
echo "\n--- Metody Randomizer ---\n";
$rng = new \Random\Randomizer();

// Losowa liczba całkowita
$int = $rng->getInt(1, 1000);
echo "getInt(1, 1000):    $int\n";

// Losowe bajty (przydatne do tokenów)
$bytes = $rng->getBytes(16);
$token = bin2hex($bytes);
echo "getBytes(16) hex:   $token\n";

// --- pickArrayKeys + shuffleArray ---
echo "\n--- pickArrayKeys i shuffleArray ---\n";

$products = [
    'LAPTOP'   => 2999.99,
    'MOUSE'    => 49.99,
    'KEYBOARD' => 149.99,
    'MONITOR'  => 899.99,
    'HEADSET'  => 199.99,
    'WEBCAM'   => 79.99,
];

// Losuj 3 klucze (bez powtórzeń)
$randomKeys = $rng->pickArrayKeys($products, 3);
echo "Losowe 3 produkty:\n";
foreach ($randomKeys as $key) {
    echo "  $key: " . number_format($products[$key], 2) . " PLN\n";
}

// Przelosuj tablicę (nie modyfikuje oryginału)
$shuffled = $rng->shuffleArray(array_keys($products));
echo "Kolejność po shuffle: " . implode(', ', $shuffled) . "\n";

// --- shuffleBytes ---
echo "\n--- shuffleBytes (szyfr Cezara jako demo) ---\n";
$alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
$seeded   = new \Random\Randomizer(new \Random\Engine\Mt19937(999));
$shuffled = $seeded->shuffleBytes($alphabet);
echo "Oryginał:  $alphabet\n";
echo "Shuffled:  $shuffled\n";

// --- Praktyczny use case: kod weryfikacyjny ---
echo "\n--- Generowanie tokenów i kodów ---\n";

function generateSecureToken(int $length = 32): string {
    $rng   = new \Random\Randomizer();
    $bytes = $rng->getBytes((int)ceil($length / 2));
    return substr(bin2hex($bytes), 0, $length);
}

function generateNumericCode(int $digits = 6): string {
    $rng  = new \Random\Randomizer();
    $code = '';
    for ($i = 0; $i < $digits; $i++) {
        $code .= $rng->getInt(0, 9);
    }
    return $code;
}

function generatePassword(int $length = 16): string {
    $charset = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*';
    $rng     = new \Random\Randomizer();
    $indices = $rng->pickArrayKeys(str_split($charset), $length);
    return implode('', array_map(fn($i) => $charset[$i], $indices));
}

echo "Secure token (32):  " . generateSecureToken(32) . "\n";
echo "Numeric code (6):   " . generateNumericCode(6) . "\n";
echo "Hasło (16):         " . generatePassword(16) . "\n";

// --- Losowość w testach (deterministyczna) ---
echo "\n--- Testy z deterministycznym seedem ---\n";

function simulateLottery(int $seed, int $count = 6, int $max = 49): array {
    $rng     = new \Random\Randomizer(new \Random\Engine\Mt19937($seed));
    $numbers = [];
    while (count($numbers) < $count) {
        $n = $rng->getInt(1, $max);
        if (!in_array($n, $numbers)) {
            $numbers[] = $n;
        }
    }
    sort($numbers);
    return $numbers;
}

// Zawsze ten sam wynik dla tego samego seeda
$draw1 = simulateLottery(seed: 42);
$draw2 = simulateLottery(seed: 42);
$draw3 = simulateLottery(seed: 99);

echo "Seed 42 (run 1): " . implode(', ', $draw1) . "\n";
echo "Seed 42 (run 2): " . implode(', ', $draw2) . " (identyczne — deterministyczne)\n";
echo "Seed 99:         " . implode(', ', $draw3) . " (inny seed = inne liczby)\n";
