<?php declare(strict_types=1);
// Wymaga: PHP 8.1+

echo "=== PHP 8.1: array_is_list() ===\n\n";

// Lista = tablica z sekwencyjnymi kluczami 0, 1, 2, ... bez przerw i w tej kolejności
// Przed PHP 8.1 nie było dobrego sposobu na sprawdzenie tego

// --- Podstawowe przypadki ---
echo "--- Definicja listy ---\n";

$cases = [
    [[1, 2, 3],            "sekwencyjne int keys",         true],
    [['a', 'b', 'c'],      "sekwencyjne, wartości string",  true],
    [[],                   "pusta tablica",                 true],
    [[0 => 'x', 1 => 'y'], "explicite klucze 0,1",         true],
    [['a' => 1, 'b' => 2], "klucze asocjacyjne",           false],
    [[1 => 'a', 0 => 'b'], "zły porządek kluczy",          false],
    [[0 => 'a', 2 => 'b'], "przerwa w kluczach",           false],
    [[0, 1, 2, 5 => 'x'],  "przerwa — brak klucza 3,4",   false],
];

foreach ($cases as [$arr, $desc, $expected]) {
    $result = array_is_list($arr);
    $match  = $result === $expected ? '✓' : '✗';
    echo sprintf("  %s %-36s → %s\n", $match, $desc, $result ? 'lista' : 'nie-lista');
}

// --- Praktyczny przykład: API response ---
echo "\n--- API Response: list vs map ---\n";

function formatResponse(mixed $data): array {
    if (!is_array($data)) {
        return ['type' => 'scalar', 'value' => $data];
    }

    if (array_is_list($data)) {
        return ['type' => 'list', 'count' => count($data), 'items' => $data];
    }

    return ['type' => 'map', 'keys' => array_keys($data), 'data' => $data];
}

$list = ['LAPTOP', 'MOUSE', 'KEYBOARD'];
$map  = ['id' => 1, 'sku' => 'A001', 'price' => 99.99];
$num  = 42;

foreach ([$list, $map, $num] as $input) {
    $resp = formatResponse($input);
    echo "  " . json_encode($input) . "\n  → type={$resp['type']}\n\n";
}

// --- Użycie z JSON ---
echo "--- JSON decode: list vs object ---\n";
// json_encode listy → JSON array [...]
// json_encode mapy   → JSON object {...}

$phpList = [1, 2, 3];
$phpMap  = ['a' => 1, 'b' => 2];

echo "Lista → JSON: " . json_encode($phpList) . "\n";
echo "Mapa  → JSON: " . json_encode($phpMap) . "\n";

// Po json_decode skąd wiem co dostałem?
$decoded1 = json_decode('[1,2,3]', true);
$decoded2 = json_decode('{"a":1,"b":2}', true);

echo "Zdekodowana lista: " . (array_is_list($decoded1) ? "lista ✓" : "mapa") . "\n";
echo "Zdekodowana mapa:  " . (array_is_list($decoded2) ? "lista" : "mapa ✓") . "\n\n";

// --- Serializacja z różnymi formatami ---
echo "--- Serializer który wygeneruje poprawny JSON ---\n";

function toJson(mixed $value, int $depth = 0): string {
    $indent = str_repeat('  ', $depth);

    if (!is_array($value)) {
        return json_encode($value);
    }

    if (array_is_list($value)) {
        // JSON array
        $items = array_map(fn($v) => toJson($v, $depth + 1), $value);
        return "[\n$indent  " . implode(",\n$indent  ", $items) . "\n$indent]";
    } else {
        // JSON object
        $pairs = [];
        foreach ($value as $k => $v) {
            $pairs[] = json_encode($k) . ': ' . toJson($v, $depth + 1);
        }
        return "{\n$indent  " . implode(",\n$indent  ", $pairs) . "\n$indent}";
    }
}

$data = [
    'order' => [
        'id'     => 123,
        'status' => 'processing',
        'items'  => [
            ['sku' => 'A001', 'qty' => 2],
            ['sku' => 'B002', 'qty' => 1],
        ],
        'tags'   => ['express', 'fragile'],
    ],
];

echo toJson($data) . "\n";
