<?php declare(strict_types=1);
// Wymaga: PHP 8.5+

echo "=== PHP 8.5: array_first() i array_last() — zaawansowane ===\n\n";

// Zaawansowane przypadki użycia: paginacja, pipeline, zagnieżdżone tablice

// --- Paginacja z array_first/last ---
echo "--- Paginacja ---\n";

class Paginator {
    private array $items;
    private int   $perPage;
    private int   $currentPage;

    public function __construct(array $items, int $perPage = 10) {
        $this->items       = array_values($items);
        $this->perPage     = $perPage;
        $this->currentPage = 1;
    }

    public function page(int $page): static {
        $clone = clone $this;
        $clone->currentPage = $page;
        return $clone;
    }

    public function getItems(): array {
        $offset = ($this->currentPage - 1) * $this->perPage;
        return array_slice($this->items, $offset, $this->perPage);
    }

    public function totalPages(): int {
        return (int)ceil(count($this->items) / $this->perPage);
    }

    // array_first/last do pobrania pierwszego/ostatniego elementu bieżącej strony
    public function firstItem(): mixed {
        return array_first($this->getItems());
    }

    public function lastItem(): mixed {
        return array_last($this->getItems());
    }

    public function hasFirstPage(): bool { return $this->currentPage === 1; }
    public function hasLastPage(): bool  { return $this->currentPage === $this->totalPages(); }
}

$data = range(1, 27);
$pager = new Paginator($data, perPage: 10);

for ($page = 1; $page <= $pager->totalPages(); $page++) {
    $p = $pager->page($page);
    echo "  Strona $page/{$pager->totalPages()}: first=" . $p->firstItem() . ", last=" . $p->lastItem()
        . " [" . implode(',', $p->getItems()) . "]\n";
}

// --- Pipeline z array_first/last ---
echo "\n--- Pipeline: przetwarzanie kroków ---\n";

class Pipeline {
    private array $stages = [];
    private mixed $payload;

    public function __construct(mixed $payload) {
        $this->payload = $payload;
    }

    public function pipe(callable ...$stages): static {
        $clone = clone $this;
        $clone->stages = array_merge($clone->stages, $stages);
        return $clone;
    }

    public function run(): mixed {
        return array_reduce(
            $this->stages,
            fn($carry, $stage) => $stage($carry),
            $this->payload
        );
    }

    public function firstStage(): callable|null {
        return array_first($this->stages);
    }

    public function lastStage(): callable|null {
        return array_last($this->stages);
    }

    public function stageCount(): int {
        return count($this->stages);
    }
}

$pipeline = new Pipeline('  Hello, World!  ')
    ->pipe(
        trim(...),
        strtolower(...),
        fn($s) => str_replace(',', '', $s),
        fn($s) => str_replace(' ', '-', $s),
        fn($s) => preg_replace('/[^a-z0-9-]/', '', $s),
    );

echo "Etapów: " . $pipeline->stageCount() . "\n";
echo "Wynik: " . $pipeline->run() . "\n\n";

// --- Zagnieżdżone tablice ---
echo "--- Zagnieżdżone struktury ---\n";

$tree = [
    'root' => [
        'children' => [
            ['name' => 'Alpha', 'value' => 10],
            ['name' => 'Beta',  'value' => 20],
            ['name' => 'Gamma', 'value' => 30],
        ],
    ],
];

$children = $tree['root']['children'];
$first    = array_first($children);
$last     = array_last($children);

echo "Pierwsze dziecko: {$first['name']} (value={$first['value']})\n";
echo "Ostatnie dziecko: {$last['name']}  (value={$last['value']})\n\n";

// --- Kolejka (Queue) z array_first/last ---
echo "--- Queue pattern ---\n";

class Queue {
    private array $items = [];

    public function enqueue(mixed $item): void {
        $this->items[] = $item;
    }

    public function dequeue(): mixed {
        if (empty($this->items)) return null;
        $first = array_first($this->items);
        array_shift($this->items); // usuń pierwszy
        return $first;
    }

    public function peek(): mixed {
        return array_first($this->items);
    }

    public function peekLast(): mixed {
        return array_last($this->items);
    }

    public function isEmpty(): bool {
        return empty($this->items);
    }

    public function size(): int {
        return count($this->items);
    }
}

$queue = new Queue();
foreach (['task-1', 'task-2', 'task-3', 'task-4'] as $task) {
    $queue->enqueue($task);
    echo "  Enqueue '$task' — peek: " . $queue->peek() . ", peekLast: " . $queue->peekLast() . "\n";
}

echo "\nPrzetwarzanie kolejki:\n";
while (!$queue->isEmpty()) {
    $task = $queue->dequeue();
    $next = $queue->peek();
    echo "  Dequeue '$task', następny: " . ($next ?? 'koniec') . "\n";
}

// --- Porównanie wydajności z reset/end ---
echo "\n--- Uwagi o wydajności ---\n";
echo "array_first() / array_last() vs reset() / end():\n";
echo "  - Identyczna złożoność O(1)\n";
echo "  - array_first/last są 'pure functions' — brak efektów ubocznych\n";
echo "  - reset/end modyfikują iterator (efekt uboczny — potencjalnie niebezpieczne)\n";
echo "  - array_first/last zwracają null dla pustej tablicy (czytelniejsze niż false)\n";
