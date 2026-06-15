<?php declare(strict_types=1);
// Wymaga: PHP 8.5+

echo "=== PHP 8.5: array_first/last — pełne porównanie z alternatywami ===\n\n";

// Wszystkie sposoby pobrania pierwszego/ostatniego elementu — historycznie i PHP 8.5

$data = ['apple' => 'jabłko', 'banana' => 'banan', 'cherry' => 'wiśnia'];
$list = [10, 20, 30, 40, 50];

echo "=== Pobieranie PIERWSZEGO elementu ===\n\n";

// 1. reset() — modyfikuje wskaźnik!
$first1 = reset($data);
echo "1. reset():                    '$first1' (EFEKT UBOCZNY: modyfikuje wskaźnik)\n";

// 2. current() — pobiera aktualny (po reset tylko pierwszy)
reset($data);
$first2 = current($data);
echo "2. reset()+current():          '$first2'\n";

// 3. array_values()[0] — tworzy nową tablicę!
$first3 = array_values($data)[0] ?? null;
echo "3. array_values()[0]:          '$first3' (NIEEFEKTYWNE: kopiuje tablicę)\n";

// 4. array_slice()[0]
$first4 = array_slice($data, 0, 1, preserve_keys: false)[0] ?? null;
echo "4. array_slice()[0]:           '$first4'\n";

// 5. foreach break
foreach ($data as $first5) { break; }
echo "5. foreach+break:              '$first5'\n";

// 6. iterator_to_array + array_keys
$keys6  = array_keys($data);
$first6 = $data[$keys6[0]] ?? null;
echo "6. array_keys()[0]:            '$first6'\n";

// 7. PHP 8.5 array_first() — CZYSTE, SEMANTYCZNE
$first7 = array_first($data);
echo "7. array_first() [PHP 8.5]:   '$first7' ✓ POLECANE\n\n";

echo "=== Pobieranie OSTATNIEGO elementu ===\n\n";

// 1. end() — modyfikuje wskaźnik!
$last1 = end($data);
echo "1. end():                      '$last1' (EFEKT UBOCZNY)\n";

// 2. array_values() + count-1
$vals  = array_values($data);
$last2 = $vals[count($vals) - 1] ?? null;
echo "2. array_values()[count-1]:    '$last2' (NIEEFEKTYWNE)\n";

// 3. array_slice(-1)
$last3 = array_slice($data, -1)[0] ?? null;
echo "3. array_slice(-1)[0]:         '$last3'\n";

// 4. array_pop (modyfikuje tablicę!)
$copy   = $data;
$last4  = array_pop($copy);
echo "4. array_pop():                '$last4' (DESTRUKTYWNE: usuwa element)\n";

// 5. PHP 8.5 array_last() — CZYSTE, SEMANTYCZNE
$last5 = array_last($data);
echo "5. array_last() [PHP 8.5]:    '$last5' ✓ POLECANE\n\n";

echo "=== Puste tablice ===\n\n";
$empty = [];

echo "reset([]):      " . var_export(reset($empty), true) . " (false — myląca!)\n";
echo "end([]):        " . var_export(end($empty), true) . " (false — myląca!)\n";
echo "array_first([]): " . var_export(array_first($empty), true) . " (null — semantyczne)\n";
echo "array_last([]):  " . var_export(array_last($empty), true) . " (null — semantyczne)\n\n";

// Problem z false: wartość false może być pierwszym PRAWDZIWYM elementem!
$withFalse = [false, true, 'string'];
echo "=== Problem false jako wartość ===\n";
echo "reset([false, true, 'string']): " . var_export(reset($withFalse), true) . " (false = element lub pusta!)\n";
echo "array_first([false, true, 'str']): " . var_export(array_first($withFalse), true) . " (false = element ✓)\n\n";

// Jak odróżnić? Ze starą funkcją trzeba sprawdzać count()
// Z array_first/last: null ZAWSZE oznacza pustą tablicę (false jako wartość = false)

echo "=== Kompleksowy benchmark semantyczny ===\n\n";

$operations = [
    ['name' => 'array_first (PHP 8.5)', 'fn' => fn($a) => array_first($a)],
    ['name' => 'reset',                  'fn' => fn($a) => reset($a)],
    ['name' => 'array_values()[0]',      'fn' => fn($a) => array_values($a)[0] ?? null],
    ['name' => 'array_slice()[0]',       'fn' => fn($a) => array_slice($a, 0, 1)[0] ?? null],
];

$testArrays = [
    'pusta []'             => [],
    'z false'             => [false, 1, 2],
    'z null'              => [null, 1, 2],
    'asocjacyjna'          => ['b' => 2, 'a' => 1, 'c' => 3],
    'duża lista'           => range(1, 100),
];

foreach ($testArrays as $desc => $arr) {
    echo "Tablica: $desc\n";
    foreach ($operations as $op) {
        $result = $op['fn']($arr);
        $display = var_export($result, true);
        echo "  {$op['name']}: $display\n";
    }
    echo "\n";
}

echo "Wniosek:\n";
echo "  - array_first/last zwracają null dla pustej tablicy (spójne z innymi nullable funkcjami)\n";
echo "  - reset/end zwracają false dla pustej tablicy (myli z false jako wartością)\n";
echo "  - array_first/last nie mają efektów ubocznych (nie modyfikują wskaźnika)\n";
echo "  - array_first/last są semantycznie czytelniejsze od reset/end\n";
