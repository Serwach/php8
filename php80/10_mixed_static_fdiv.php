<?php declare(strict_types=1);
// Wymaga: PHP 8.0+

echo "=== PHP 8.0: mixed, static return type, fdiv, get_debug_type ===\n\n";

// --- mixed type ---
echo "--- mixed type ---\n";
// mixed = union(int|float|string|bool|array|object|null|resource|never)
// Explicite oznacza "cokolwiek" — lepsza czytelność niż brak adnotacji

function deserialize(mixed $data): mixed {
    if (is_string($data)) {
        $decoded = json_decode($data, true);
        return $decoded !== null ? $decoded : $data;
    }
    return $data;
}

$cases = ['{"a":1}', '42', 42, null, [1,2,3], true];
foreach ($cases as $case) {
    $result = deserialize($case);
    echo "  deserialize(" . json_encode($case) . ") → " . json_encode($result) . " (" . get_debug_type($result) . ")\n";
}

// --- get_debug_type() — lepsza wersja gettype() ---
echo "\n--- get_debug_type() vs gettype() ---\n";

class MyCollection {}
$obj = new MyCollection();

$values = [
    42,
    3.14,
    'hello',
    true,
    null,
    [1, 2, 3],
    new \stdClass(),
    $obj,
    fopen('php://memory', 'r'),
];

foreach ($values as $v) {
    $type1 = gettype($v);
    $type2 = get_debug_type($v);
    $same   = $type1 === $type2 ? '=' : '≠';
    echo sprintf("  gettype=%-10s %s get_debug_type=%s\n", $type1, $same, $type2);
}
// Różnica: gettype(new MyCollection) → "object"
//          get_debug_type(new MyCollection) → "MyCollection" (pełna nazwa klasy!)

// --- static return type — dla Fluent Builder ---
echo "\n--- static return type (Fluent Builder) ---\n";

class QueryBuilder {
    protected array $selects = [];
    protected ?string $table  = null;
    protected array $wheres  = [];
    protected ?int  $limit   = null;

    // static zamiast self — kluczowe dla dziedziczenia!
    public function select(string ...$columns): static {
        $clone = clone $this;
        $clone->selects = array_merge($clone->selects, $columns);
        return $clone;
    }

    public function from(string $table): static {
        $clone = clone $this;
        $clone->table = $table;
        return $clone;
    }

    public function where(string $condition): static {
        $clone = clone $this;
        $clone->wheres[] = $condition;
        return $clone;
    }

    public function limit(int $n): static {
        $clone = clone $this;
        $clone->limit = $n;
        return $clone;
    }

    public function toSql(): string {
        $sel   = empty($this->selects) ? '*' : implode(', ', $this->selects);
        $from  = $this->table ?? '???';
        $where = empty($this->wheres) ? '' : ' WHERE ' . implode(' AND ', $this->wheres);
        $lim   = $this->limit !== null ? " LIMIT {$this->limit}" : '';
        return "SELECT $sel FROM $from$where$lim";
    }
}

// Rozszerzenie — static zapewnia że metody w łańcuchu zwracają CatalogQueryBuilder
class CatalogQueryBuilder extends QueryBuilder {
    public function activeOnly(): static {
        return $this->where('status = 1');
    }
}

$sql1 = (new QueryBuilder())
    ->select('id', 'sku', 'price')
    ->from('catalog_product_entity')
    ->where('price > 100')
    ->where('qty > 0')
    ->limit(20)
    ->toSql();
echo "Query1: $sql1\n";

// Gdyby metody zwracały self, CatalogQueryBuilder->select() zwróciłoby QueryBuilder
// i activeOnly() nie byłoby dostępne. static to naprawia.
$sql2 = (new CatalogQueryBuilder())
    ->select('id', 'name')
    ->from('catalog_product_entity')
    ->activeOnly()      // dostępne dzięki static return type
    ->limit(50)
    ->toSql();
echo "Query2: $sql2\n";

// --- fdiv() — bezpieczne dzielenie ---
echo "\n--- fdiv() ---\n";

// Dzielenie przez 0: normalnie PHP rzuca E_WARNING + zwraca false lub INF
// fdiv() — wynik IEEE 754, bez ostrzeżeń
$cases = [[10, 2], [10, 0], [-5, 0], [0, 0], [INF, INF]];
foreach ($cases as [$a, $b]) {
    $result = fdiv($a, $b);
    echo "  fdiv($a, $b) = $result (" . get_debug_type($result) . ")\n";
}
