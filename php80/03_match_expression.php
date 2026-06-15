<?php declare(strict_types=1);
// Wymaga: PHP 8.0+

echo "=== PHP 8.0: Match Expression ===\n\n";

// switch vs match — kluczowe różnice:
// 1. match używa ===  (strict), switch używa == (loose)
// 2. match zwraca wartość
// 3. match rzuca UnhandledMatchError przy braku pasującego case (bez default)
// 4. match nie ma "fall-through" — nie potrzebuje break
// 5. match może mieć wiele wartości w jednym arm (przecinek)

$status = 'processing';

// switch — luźne typy, ryzyko fall-through
switch ($status) {
    case 'pending':
        $label = 'Oczekuje'; break;
    case 'processing':
        $label = 'W realizacji'; break;
    case 'complete':
        $label = 'Zakończone'; break;
    default:
        $label = 'Nieznany';
}
echo "switch: $label\n";

// match — ścisłe typy, zwraca wartość
$label = match($status) {
    'pending'               => 'Oczekuje',
    'processing'            => 'W realizacji',
    'complete', 'completed' => 'Zakończone',  // wiele wartości → jeden wynik
    'canceled', 'cancelled' => 'Anulowane',
    default                 => throw new \UnexpectedValueException("Nieznany status: $status"),
};
echo "match:  $label\n\n";

// Demonstracja strict comparison — switch vs match
$value = 0;
echo "--- Strict comparison (value = 0) ---\n";

// switch: "0" == 0 jest TRUE (loose)
switch ($value) {
    case '0': echo "switch: dopasował '0' (string) do 0 (int) — loose ==\n"; break;
    case 0:   echo "switch: dopasował 0 (int)\n"; break;
}

// match: 0 === '0' jest FALSE
$result = match($value) {
    '0'  => "string '0'",
    0    => "int 0",          // ← to pasuje
    null => "null",
};
echo "match:  dopasował — $result\n\n";

// Match z wyrażeniami warunkowymi (match(true))
$price = 349.99;
$tier  = match(true) {
    $price < 50    => 'Budżetowy',
    $price < 200   => 'Średni',
    $price < 500   => 'Premium',
    $price < 2000  => 'High-end',
    default        => 'Luksusowy',
};
echo "Cena $price PLN → tier: $tier\n\n";

// Match zwracający złożone wartości
$httpCode = 404;
['text' => $text, 'color' => $color] = match($httpCode) {
    200, 201 => ['text' => 'OK',           'color' => 'green'],
    301, 302 => ['text' => 'Redirect',     'color' => 'blue'],
    400      => ['text' => 'Bad Request',  'color' => 'yellow'],
    401      => ['text' => 'Unauthorized', 'color' => 'orange'],
    403      => ['text' => 'Forbidden',    'color' => 'red'],
    404      => ['text' => 'Not Found',    'color' => 'red'],
    500      => ['text' => 'Server Error', 'color' => 'red'],
    default  => ['text' => 'Unknown',      'color' => 'gray'],
};
echo "HTTP $httpCode: $text (kolor: $color)\n";

// UnhandledMatchError — demonstracja
try {
    $x = match('nieznane') {
        'a' => 1,
        'b' => 2,
        // brak default!
    };
} catch (\UnhandledMatchError $e) {
    echo "\nUnhandledMatchError: " . $e->getMessage() . "\n";
}
