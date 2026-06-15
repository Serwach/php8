<?php declare(strict_types=1);
// Wymaga: PHP 8.5+

echo "=== PHP 8.5: #[NoDiscard] — Immutable Builders ===\n\n";

// Największe zastosowanie #[NoDiscard]: immutable builder pattern
// Problem: dev zapomina przypisać wynik metody buildera
// Skutek: obiekt "zmodyfikowany" ale zmiany zignorowane — cichy błąd

// --- SearchCriteria Builder ---
echo "--- SearchCriteria Builder z #[NoDiscard] ---\n\n";

class Filter {
    public function __construct(
        public readonly string $field,
        public readonly mixed  $value,
        public readonly string $condition = 'eq',
    ) {}

    public function __toString(): string {
        return "{$this->field} {$this->condition} " . json_encode($this->value);
    }
}

class SortOrder {
    public function __construct(
        public readonly string $field,
        public readonly string $direction = 'ASC',
    ) {}
}

class SearchCriteria {
    private array  $filters    = [];
    private array  $sortOrders = [];
    private int    $pageSize   = 20;
    private int    $currentPage = 1;

    private function __construct() {}

    public static function create(): static {
        return new static();
    }

    #[\NoDiscard('SearchCriteria is immutable — assign the returned instance')]
    public function addFilter(string $field, mixed $value, string $condition = 'eq'): static {
        $clone = clone $this;
        $clone->filters[] = new Filter($field, $value, $condition);
        return $clone;
    }

    #[\NoDiscard('SearchCriteria is immutable — assign the returned instance')]
    public function addSortOrder(string $field, string $direction = 'ASC'): static {
        $clone = clone $this;
        $clone->sortOrders[] = new SortOrder($field, $direction);
        return $clone;
    }

    #[\NoDiscard('SearchCriteria is immutable — assign the returned instance')]
    public function setPageSize(int $size): static {
        $clone = clone $this;
        $clone->pageSize = $size;
        return $clone;
    }

    #[\NoDiscard('SearchCriteria is immutable — assign the returned instance')]
    public function setCurrentPage(int $page): static {
        $clone = clone $this;
        $clone->currentPage = $page;
        return $clone;
    }

    public function getFilters(): array   { return $this->filters; }
    public function getSortOrders(): array { return $this->sortOrders; }
    public function getPageSize(): int    { return $this->pageSize; }
    public function getCurrentPage(): int { return $this->currentPage; }

    public function toSql(): string {
        $where = empty($this->filters)
            ? ''
            : ' WHERE ' . implode(' AND ', array_map(fn($f) => (string)$f, $this->filters));
        $order = empty($this->sortOrders)
            ? ''
            : ' ORDER BY ' . implode(', ', array_map(fn($s) => "{$s->field} {$s->direction}", $this->sortOrders));
        return "SELECT * FROM products$where$order LIMIT {$this->pageSize} OFFSET " . (($this->currentPage - 1) * $this->pageSize);
    }
}

// Zbieramy warningi
$warnings = [];
set_error_handler(function(int $errno, string $errstr) use (&$warnings): bool {
    if ($errno === E_WARNING) { $warnings[] = $errstr; return true; }
    return false;
});

// BŁĘDNY kod — dev zapomina przypisać wyniki
echo "--- BŁĘDNY kod (wyniki ignorowane) ---\n";
$criteria = SearchCriteria::create();
$criteria->addFilter('status', 1);            // ← warning — wynik zgubiony!
$criteria->addSortOrder('price', 'DESC');     // ← warning — wynik zgubiony!
$criteria->setPageSize(50);                   // ← warning — wynik zgubiony!
echo "SQL: " . $criteria->toSql() . "\n";     // SELECT * FROM products LIMIT 20 OFFSET 0 — BRAK FILTRÓW!
echo "Filtry: " . count($criteria->getFilters()) . " (oczekiwano 1!)\n\n";

echo "Warningi złapane (" . count($warnings) . "):\n";
foreach ($warnings as $w) {
    echo "  ⚠️  $w\n";
}
$warnings = [];

// POPRAWNY kod — fluent chaining
echo "\n--- POPRAWNY kod (fluent chaining) ---\n";
$criteria = SearchCriteria::create()
    ->addFilter('status', 1)
    ->addFilter('price', 100, 'gt')
    ->addSortOrder('price', 'DESC')
    ->addSortOrder('name', 'ASC')
    ->setPageSize(50)
    ->setCurrentPage(2);

echo "SQL: " . $criteria->toSql() . "\n";
echo "Filtry:    " . count($criteria->getFilters()) . "\n";
echo "PageSize:  " . $criteria->getPageSize() . "\n";
echo "Page:      " . $criteria->getCurrentPage() . "\n\n";

// Alternatywnie: przypisanie w każdym kroku
echo "--- POPRAWNY kod (krok po kroku) ---\n";
$criteria = SearchCriteria::create();
$criteria = $criteria->addFilter('category_id', 5);
$criteria = $criteria->addFilter('qty', 0, 'gt');
$criteria = $criteria->setPageSize(10);

echo "Filtry: " . count($criteria->getFilters()) . "\n";
foreach ($criteria->getFilters() as $f) {
    echo "  - " . $f . "\n";
}

echo "\nWarningi w poprawnym kodzie: " . count($warnings) . " (zero ✓)\n";

restore_error_handler();
