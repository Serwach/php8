<?php declare(strict_types=1);
// Wymaga: PHP 8.3+

echo "=== PHP 8.3: Rozszerzone gc_status() ===\n\n";

// gc_status() przed 8.3 zwracało: runs, collected, threshold, roots
// gc_status() w PHP 8.3+ zwraca DODATKOWO: running, protected, full, buffer_size,
//             application_time, collector_time, destructor_time, free_time

// --- Struktura gc_status() ---
echo "--- Pola gc_status() ---\n";
$initial = gc_status();

$fields = [
    'runs'             => 'Liczba uruchomień GC',
    'collected'        => 'Zebrane cykle',
    'threshold'        => 'Próg uruchomienia GC (liczba rootów)',
    'roots'            => 'Aktualna liczba korzeni w buforze',
    'running'          => '[8.3] Czy GC aktualnie działa',
    'protected'        => '[8.3] Czy GC jest chroniony (w trakcie destrukcji)',
    'full'             => '[8.3] Czy ostatni run był pełnym cyklem',
    'buffer_size'      => '[8.3] Rozmiar bufora rootów (bajty)',
    'application_time' => '[8.3] Czas w aplikacji (sekundy)',
    'collector_time'   => '[8.3] Czas w GC (sekundy)',
    'destructor_time'  => '[8.3] Czas w destruktorach (sekundy)',
    'free_time'        => '[8.3] Czas zwalniania pamięci (sekundy)',
];

foreach ($fields as $field => $desc) {
    $value = $initial[$field] ?? '(nieobecne)';
    $display = is_float($value) ? number_format($value, 6) : var_export($value, true);
    echo sprintf("  %-20s = %-15s  # %s\n", $field, $display, $desc);
}

// --- Demonstracja GC w działaniu ---
echo "\n--- Tworzenie cykli referencyjnych dla GC ---\n";

class Node {
    public ?self $next = null;
    public ?self $prev = null;
    public string $data;

    public function __construct(string $data) {
        $this->data = $data;
    }

    public function __destruct() {
        // echo "  [GC] Usunięto node: {$this->data}\n"; // odkomentuj dla verbose
    }
}

$before = gc_status();
echo "Przed tworzeniem cykli:\n";
echo "  runs=" . $before['runs'] . " collected=" . $before['collected']
   . " roots=" . $before['roots'] . "\n\n";

// Tworzenie cykli referencyjnych
$nodes = [];
for ($i = 0; $i < 5; $i++) {
    $a = new Node("node-A-$i");
    $b = new Node("node-B-$i");
    // Cykl: $a → $b → $a — bez GC nigdy nie zostaną uwolnione
    $a->next = $b;
    $b->prev = $a;
    $nodes[] = $a; // trzymamy referencję
}

$midStats = gc_status();
echo "Po stworzeniu 10 węzłów z cyklami:\n";
echo "  roots=" . $midStats['roots'] . "\n";

// Usuń wszystkie referencje zewnętrzne — cykle zostają w pamięci
unset($nodes, $a, $b);

$afterUnset = gc_status();
echo "Po unset() — roots w buforze GC:\n";
echo "  roots=" . $afterUnset['roots'] . "\n\n";

// Wymuszamy kolekcję
echo "Wymuszam gc_collect_cycles()...\n";
$collected = gc_collect_cycles();
$afterGc   = gc_status();

echo "Zebrane cykle: $collected\n";
echo "Po GC:\n";
echo "  runs="      . $afterGc['runs'] . "\n";
echo "  collected=" . $afterGc['collected'] . "\n";
echo "  roots="     . $afterGc['roots'] . "\n";
echo "  running="   . ($afterGc['running'] ? 'true' : 'false') . "\n";
echo "  full="      . ($afterGc['full'] ? 'true' : 'false') . "\n";

// --- Mierzenie czasu GC ---
echo "\n--- Pomiar czasu GC ---\n";

$t1 = gc_status();

// Tworzenie dużej liczby cykli
$objs = [];
for ($i = 0; $i < 200; $i++) {
    $a = new Node("bulk-$i-a");
    $b = new Node("bulk-$i-b");
    $a->next = $b;
    $b->prev = $a;
    $objs[] = $a;
}
unset($objs, $a, $b);

gc_collect_cycles();
$t2 = gc_status();

$gcTime  = $t2['collector_time'] - $t1['collector_time'];
$appTime = $t2['application_time'] - $t1['application_time'];

echo "Czas GC:          " . number_format($gcTime * 1000, 3) . " ms\n";
echo "Czas aplikacji:   " . number_format($appTime * 1000, 3) . " ms\n";
echo "Łącznie zebrano:  " . $t2['collected'] . " cykli\n";
echo "Łącznie uruchomień: " . $t2['runs'] . "\n\n";

// --- gc_disable() / gc_enable() ---
echo "--- gc_disable() i gc_enable() ---\n";
echo "GC aktywny: " . (gc_enabled() ? 'tak' : 'nie') . "\n";
gc_disable();
echo "Po gc_disable(): " . (gc_enabled() ? 'tak' : 'nie') . "\n";
gc_enable();
echo "Po gc_enable():  " . (gc_enabled() ? 'tak' : 'nie') . "\n";
