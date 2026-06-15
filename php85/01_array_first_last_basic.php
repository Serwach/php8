<?php declare(strict_types=1);
// Wymaga: PHP 8.5+

echo "=== PHP 8.5: array_first() i array_last() — podstawy ===\n\n";

// array_first() i array_last() — pobierają pierwszy/ostatni element tablicy
// BEZ modyfikowania wewnętrznego wskaźnika tablicy
// RFC zaakceptowane: https://wiki.php.net/rfc/array_first_last

// Problem z reset() i end():
// - Modyfikują wewnętrzny wskaźnik tablicy (efekt uboczny!)
// - while + current() może przestać działać po reset() w pętli
// - Niespójne zachowanie gdy tablica jest pusta

// --- Porównanie ze starymi funkcjami ---
echo "--- reset() vs array_first() ---\n";

$numbers = [10, 20, 30, 40, 50];

// STARY sposób — reset() modyfikuje wskaźnik
$old = reset($numbers); // wskaźnik przesunięty na początek!
echo "reset():        $old\n";

// PHP 8.5 — array_first() — czyste, bez efektów ubocznych
$first = array_first($numbers);
$last  = array_last($numbers);
echo "array_first():  $first\n";
echo "array_last():   $last\n\n";

// --- Brak efektów ubocznych ---
echo "--- Brak efektów ubocznych ---\n";

$items = [100, 200, 300, 400, 500];

// Problem ze starym kodem: reset/end w środku iteracji psuje foreach/while
echo "Iteracja z pominięciem wewnętrznego wskaźnika:\n";
foreach ($items as $key => $value) {
    if ($key === 2) {
        $firstInLoop = array_first($items); // BEZPIECZNE — nie psuje foreach
        $lastInLoop  = array_last($items);
        echo "  W iteracji key=$key: first=$firstInLoop, last=$lastInLoop\n";
    }
}

// Natomiast reset() w środku pętli while(list...) psuje iterację:
// while ([$k, $v] = each($items)) { reset($items); } ← niebezpieczne

// --- Przypadki brzegowe ---
echo "\n--- Przypadki brzegowe ---\n";

// Pusta tablica → null (nie false jak reset()/end())
$empty = [];
$firstEmpty = array_first($empty);
$lastEmpty  = array_last($empty);
echo "Pusta tablica:\n";
echo "  array_first(): " . var_export($firstEmpty, true) . "\n";
echo "  array_last():  " . var_export($lastEmpty, true) . "\n\n";

// Porównanie: reset([]) zwraca false (myląca wartość!)
echo "  reset([]):  " . var_export(reset($empty), true) . " (false — myli z pierwszym false-value)\n\n";

// Tablica z jednym elementem
$single = ['only'];
echo "Tablica z jednym elementem:\n";
echo "  array_first(): " . array_first($single) . "\n";
echo "  array_last():  " . array_last($single) . "\n\n";

// Tablica z null jako wartością
$withNull = [null, 'środek', null];
$fn = array_first($withNull);
$ln = array_last($withNull);
echo "Tablica z null jako wartością:\n";
echo "  array_first(): " . var_export($fn, true) . "\n";
echo "  array_last():  " . var_export($ln, true) . "\n\n";

// --- Tablice asocjacyjne i z nieciągłymi kluczami ---
echo "--- Tablice asocjacyjne ---\n";

$assoc = ['third' => 3, 'first' => 1, 'second' => 2];
echo "Asocjacyjna ['third'=>3, 'first'=>1, 'second'=>2]:\n";
echo "  array_first(): " . array_first($assoc) . " (wartość, nie klucz!)\n";
echo "  array_last():  " . array_last($assoc) . "\n\n";

$gapped = [5 => 'pięć', 2 => 'dwa', 8 => 'osiem'];
echo "Z nieciągłymi kluczami [5=>'pięć', 2=>'dwa', 8=>'osiem']:\n";
echo "  array_first(): " . array_first($gapped) . " (kolejność insert, nie sort kluczy)\n";
echo "  array_last():  " . array_last($gapped) . "\n\n";

// --- Tablice obiektów ---
echo "--- Tablice obiektów ---\n";

class Task {
    public function __construct(
        public readonly string $name,
        public readonly int    $priority,
    ) {}

    public function __toString(): string { return "{$this->name}(pri={$this->priority})"; }
}

$tasks = [
    new Task('Low priority task',  1),
    new Task('Medium task',        5),
    new Task('High priority',     10),
];

echo "Pierwsza: " . array_first($tasks) . "\n";
echo "Ostatnia: " . array_last($tasks) . "\n\n";

// Sortowanie + array_first/last
usort($tasks, fn($a, $b) => $b->priority <=> $a->priority);
echo "Po sort (desc priority):\n";
echo "  Najważniejsza: " . array_first($tasks) . "\n";
echo "  Najmniej ważna: " . array_last($tasks) . "\n";
