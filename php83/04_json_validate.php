<?php declare(strict_types=1);
// Wymaga: PHP 8.3+

echo "=== PHP 8.3: json_validate() ===\n\n";

// json_validate() — sprawdza poprawność JSON BEZ parsowania
// Szybsze i zużywa mniej pamięci niż json_decode() + sprawdzanie błędu
// Sygnatura: json_validate(string $json, int $depth = 512, int $flags = 0): bool

// --- Porównanie stara vs nowa metoda ---
echo "--- Stara metoda (json_decode + sprawdzanie) ---\n";

function isValidJsonOld(string $json): bool {
    json_decode($json); // parsuje CAŁY JSON do pamięci, nawet jeśli chcemy tylko sprawdzić
    return json_last_error() === JSON_ERROR_NONE;
}

echo "'{\"a\":1}': " . (isValidJsonOld('{"a":1}') ? 'valid' : 'invalid') . "\n";
echo "'not json': " . (isValidJsonOld('not json') ? 'valid' : 'invalid') . "\n\n";

echo "--- PHP 8.3: json_validate() ---\n";

$testCases = [
    '{"name":"Jan","age":30}'        => 'Prawidłowy obiekt',
    '[1,2,3,4,5]'                    => 'Prawidłowa tablica',
    '"hello world"'                  => 'Prawidłowy string',
    '42'                             => 'Prawidłowa liczba',
    'true'                           => 'Prawidłowy bool',
    'null'                           => 'Prawidłowy null',
    ''                               => 'Pusty string',
    'not json at all'                => 'Tekst bez JSON',
    '{"key": value}'                 => 'Brakujące cudzysłowy',
    '{"key": "value"'                => 'Niezamknięty nawias',
    '[1,2,3,]'                       => 'Trailing comma (nieprawidłowy)',
    '{"a":{"b":{"c":1}}}'           => 'Zagnieżdżony obiekt',
    '   {"spaces": "before"}   '    => 'Białe znaki przed/po',
];

foreach ($testCases as $json => $desc) {
    $valid  = json_validate($json);
    $icon   = $valid ? '✓' : '✗';
    $status = $valid ? 'VALID  ' : 'INVALID';
    echo "  $icon $status | $desc\n";
}

// --- Głębokość zagnieżdżenia ---
echo "\n--- Kontrola głębokości zagnieżdżenia ---\n";

$deepJson    = json_encode(['a' => ['b' => ['c' => ['d' => ['e' => 1]]]]]);
$tooDeepJson = json_encode(array_fill(0, 600, 1)); // zagnieżdżona 600 razy

echo "JSON z głębokością 5:\n";
echo "  depth=3: " . (json_validate($deepJson, depth: 3) ? 'valid' : 'INVALID') . "\n";
echo "  depth=5: " . (json_validate($deepJson, depth: 5) ? 'valid' : 'INVALID') . "\n";
echo "  depth=6: " . (json_validate($deepJson, depth: 6) ? 'valid' : 'INVALID') . "\n\n";

// --- Praktyczne zastosowanie: walidacja API payload ---
echo "--- Walidacja API payload ---\n";

class ApiRequest {
    private string $body;

    public function __construct(string $rawBody) {
        $this->body = $rawBody;
    }

    public function validate(): array {
        // KROK 1: json_validate — szybkie sprawdzenie struktury
        if (!json_validate($this->body)) {
            return ['valid' => false, 'error' => 'Nieprawidłowy JSON'];
        }

        // KROK 2: dopiero teraz parsuj (mamy pewność że JSON jest poprawny)
        $data = json_decode($this->body, true);

        // KROK 3: walidacja biznesowa
        if (!isset($data['order_id'])) {
            return ['valid' => false, 'error' => "Brak pola 'order_id'"];
        }
        if (!is_int($data['order_id']) || $data['order_id'] <= 0) {
            return ['valid' => false, 'error' => "'order_id' musi być dodatnią liczbą całkowitą"];
        }
        if (!isset($data['items']) || !is_array($data['items'])) {
            return ['valid' => false, 'error' => "Brak lub nieprawidłowe 'items'"];
        }

        return ['valid' => true, 'data' => $data];
    }
}

$payloads = [
    '{"order_id": 1001, "items": [{"sku": "A001", "qty": 2}]}',
    '{"order_id": -5, "items": []}',
    '{"items": [{"sku": "B002"}]}',
    'definitely not json {{{',
    '{"order_id": 42}',
];

foreach ($payloads as $payload) {
    $req    = new ApiRequest($payload);
    $result = $req->validate();
    $icon   = $result['valid'] ? '✓' : '✗';
    echo "  $icon " . substr($payload, 0, 50) . (strlen($payload) > 50 ? '...' : '') . "\n";
    if (!$result['valid']) {
        echo "    → Błąd: {$result['error']}\n";
    }
}

// --- Porównanie wydajności (na dużym payload) ---
echo "\n--- Symulacja: walidacja dużego payloadu ---\n";
$bigArray   = array_fill(0, 100, ['id' => 1, 'name' => 'test', 'value' => 3.14]);
$bigJson    = json_encode($bigArray);
$invalidBig = substr($bigJson, 0, -10); // uszkodzony

echo "Duży JSON (" . strlen($bigJson) . " bajtów):\n";
echo "  json_validate(): " . (json_validate($bigJson) ? 'valid' : 'invalid') . "\n";
echo "  json_validate (uszkodzony): " . (json_validate($invalidBig) ? 'valid' : 'invalid') . "\n";
echo "\n  Zaletą json_validate() jest brak alokacji pamięci na zdekodowany obiekt PHP.\n";
echo "  Przy dużych payloadach to znacząca oszczędność RAM.\n";
