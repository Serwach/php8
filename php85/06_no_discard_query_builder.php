<?php declare(strict_types=1);
// Wymaga: PHP 8.5+

echo "=== PHP 8.5: #[NoDiscard] — Query Builder ===\n\n";

// Rozbudowany Query Builder z #[NoDiscard] na każdej metodzie modyfikującej
// Wzorzec z Magento / Doctrine / Eloquent

class Expression {
    public function __construct(public readonly string $sql) {}
    public function __toString(): string { return $this->sql; }
}

class QueryBuilder {
    private string  $table      = '';
    private array   $columns    = ['*'];
    private array   $joins      = [];
    private array   $wheres     = [];
    private array   $having     = [];
    private array   $groupBy    = [];
    private array   $orderBy    = [];
    private ?int    $limit      = null;
    private ?int    $offset     = null;
    private bool    $distinct   = false;
    private array   $bindings   = [];

    public static function table(string $table): static {
        $qb = new static();
        $qb->table = $table;
        return $qb;
    }

    #[\NoDiscard('QueryBuilder is immutable')]
    public function select(string ...$columns): static {
        $clone = clone $this;
        $clone->columns = $columns;
        return $clone;
    }

    #[\NoDiscard('QueryBuilder is immutable')]
    public function addSelect(string ...$columns): static {
        $clone = clone $this;
        $clone->columns = array_merge(array_filter($clone->columns, fn($c) => $c !== '*'), $columns);
        return $clone;
    }

    #[\NoDiscard('QueryBuilder is immutable')]
    public function distinct(): static {
        $clone = clone $this;
        $clone->distinct = true;
        return $clone;
    }

    #[\NoDiscard('QueryBuilder is immutable')]
    public function where(string $column, string $operator = '=', mixed $value = null): static {
        // Jeśli 2 argumenty: where('status', 'active') → where('status', '=', 'active')
        if ($value === null && !in_array($operator, ['IS NULL', 'IS NOT NULL'])) {
            [$operator, $value] = ['=', $operator];
        }

        $clone = clone $this;
        if ($value === null) {
            $clone->wheres[] = "$column $operator";
        } else {
            $clone->wheres[]   = "$column $operator ?";
            $clone->bindings[] = $value;
        }
        return $clone;
    }

    #[\NoDiscard('QueryBuilder is immutable')]
    public function whereIn(string $column, array $values): static {
        $clone = clone $this;
        $placeholders    = implode(', ', array_fill(0, count($values), '?'));
        $clone->wheres[] = "$column IN ($placeholders)";
        $clone->bindings = array_merge($clone->bindings, $values);
        return $clone;
    }

    #[\NoDiscard('QueryBuilder is immutable')]
    public function whereBetween(string $column, mixed $min, mixed $max): static {
        $clone = clone $this;
        $clone->wheres[]   = "$column BETWEEN ? AND ?";
        $clone->bindings[] = $min;
        $clone->bindings[] = $max;
        return $clone;
    }

    #[\NoDiscard('QueryBuilder is immutable')]
    public function orderBy(string $column, string $direction = 'ASC'): static {
        $clone = clone $this;
        $clone->orderBy[] = "$column " . strtoupper($direction);
        return $clone;
    }

    #[\NoDiscard('QueryBuilder is immutable')]
    public function groupBy(string ...$columns): static {
        $clone = clone $this;
        $clone->groupBy = array_merge($clone->groupBy, $columns);
        return $clone;
    }

    #[\NoDiscard('QueryBuilder is immutable')]
    public function having(string $condition): static {
        $clone = clone $this;
        $clone->having[] = $condition;
        return $clone;
    }

    #[\NoDiscard('QueryBuilder is immutable')]
    public function limit(int $limit): static {
        $clone = clone $this;
        $clone->limit = $limit;
        return $clone;
    }

    #[\NoDiscard('QueryBuilder is immutable')]
    public function offset(int $offset): static {
        $clone = clone $this;
        $clone->offset = $offset;
        return $clone;
    }

    #[\NoDiscard('QueryBuilder is immutable')]
    public function forPage(int $page, int $perPage = 15): static {
        return $this->limit($perPage)->offset(($page - 1) * $perPage);
    }

    public function toSql(): string {
        $distinct = $this->distinct ? 'DISTINCT ' : '';
        $cols     = implode(', ', $this->columns);
        $sql      = "SELECT {$distinct}{$cols} FROM {$this->table}";

        if (!empty($this->joins)) {
            $sql .= ' ' . implode(' ', $this->joins);
        }
        if (!empty($this->wheres)) {
            $sql .= ' WHERE ' . implode(' AND ', $this->wheres);
        }
        if (!empty($this->groupBy)) {
            $sql .= ' GROUP BY ' . implode(', ', $this->groupBy);
        }
        if (!empty($this->having)) {
            $sql .= ' HAVING ' . implode(' AND ', $this->having);
        }
        if (!empty($this->orderBy)) {
            $sql .= ' ORDER BY ' . implode(', ', $this->orderBy);
        }
        if ($this->limit !== null) {
            $sql .= " LIMIT {$this->limit}";
        }
        if ($this->offset !== null) {
            $sql .= " OFFSET {$this->offset}";
        }

        return $sql;
    }

    public function getBindings(): array { return $this->bindings; }
}

// --- Demonstracja ---
echo "--- Kompleksowe zapytanie ---\n";

$query = QueryBuilder::table('catalog_product_entity')
    ->select('p.id', 'p.sku', 'p.name', 'p.price', 'c.name AS category')
    ->distinct()
    ->where('p.status', 1)
    ->where('p.price', '>', 100.0)
    ->whereBetween('p.qty', 1, 1000)
    ->whereIn('p.category_id', [5, 10, 15])
    ->orderBy('p.price', 'DESC')
    ->orderBy('p.name', 'ASC')
    ->forPage(page: 2, perPage: 20);

echo "SQL:\n" . $query->toSql() . "\n";
echo "\nBindings: " . json_encode($query->getBindings()) . "\n\n";

// --- #[NoDiscard] w działaniu ---
echo "--- #[NoDiscard] w działaniu ---\n";

$warnings = [];
set_error_handler(function(int $errno, string $errstr) use (&$warnings): bool {
    if ($errno === E_WARNING) { $warnings[] = '  ⚠️  ' . $errstr; return true; }
    return false;
});

$base = QueryBuilder::table('products');
$base->where('status', 1);       // ← warning — nie przypisano!
$base->orderBy('price', 'DESC'); // ← warning — nie przypisano!
$base->limit(10);                // ← warning — nie przypisano!

echo "SQL (bez NoDiscard): " . $base->toSql() . "\n";
echo "(Brak WHERE, ORDER, LIMIT — wyniki zignorowane!)\n\n";

echo "Złapane warningi:\n";
echo implode("\n", $warnings) . "\n";

restore_error_handler();
