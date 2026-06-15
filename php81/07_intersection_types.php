<?php declare(strict_types=1);
// Wymaga: PHP 8.1+

echo "=== PHP 8.1: Intersection Types ===\n\n";

// Intersection type (A&B) — obiekt MUSI implementować oba interfejsy jednocześnie
// Różnica od Union (A|B): Union = jedno lub drugie, Intersection = oba naraz

// --- Definicja interfejsów ---

interface Countable2 {
    public function count(): int;
}

interface Serializable2 {
    public function serialize(): string;
    public function unserialize(string $data): void;
}

interface Stringable2 {
    public function __toString(): string;
}

interface Filterable {
    /** @return static */
    public function filter(callable $predicate): static;
}

// --- Klasa implementująca wiele interfejsów ---
class ProductCollection implements Countable2, Serializable2, Stringable2, Filterable {
    private array $items;

    public function __construct(array $items = []) {
        $this->items = $items;
    }

    public function count(): int { return count($this->items); }

    public function serialize(): string { return json_encode($this->items); }
    public function unserialize(string $data): void { $this->items = json_decode($data, true); }

    public function __toString(): string {
        return 'ProductCollection(' . $this->count() . ' items)';
    }

    public function filter(callable $predicate): static {
        return new static(array_values(array_filter($this->items, $predicate)));
    }

    public function getItems(): array { return $this->items; }
}

// --- Funkcje z intersection types ---

// Wymaga Countable2 ORAZ Serializable2
function backup(Countable2&Serializable2 $collection): string {
    echo "  Tworzę backup " . $collection->count() . " elementów\n";
    return $collection->serialize();
}

// Wymaga Stringable2 ORAZ Countable2
function describe(Stringable2&Countable2 $collection): void {
    echo "  Kolekcja: $collection (count={$collection->count()})\n";
}

// Wymaga trzech interfejsów jednocześnie
function processAndBackup(
    Countable2&Serializable2&Stringable2 $collection
): string {
    describe($collection);
    return backup($collection);
}

$collection = new ProductCollection([
    ['sku' => 'A001', 'price' => 99.99],
    ['sku' => 'B002', 'price' => 49.99],
    ['sku' => 'C003', 'price' => 199.99],
    ['sku' => 'D004', 'price' => 29.99],
]);

echo "--- Intersection types w działaniu ---\n";
$serialized = processAndBackup($collection);
echo "  Backup: $serialized\n\n";

// --- Filtrowanie z intersection type ---
echo "--- Filterable&Countable2 ---\n";

function filterAndCount(Filterable&Countable2 $col, callable $fn): void {
    $before   = $col->count();
    $filtered = $col->filter($fn);
    $after    = $filtered->count();
    echo "  Przed: $before, Po filtrowaniu: $after\n";
}

filterAndCount($collection, fn($p) => $p['price'] > 50);

// --- Porównanie Union vs Intersection ---
echo "\n--- Union vs Intersection ---\n";

function withUnion(Countable2|Serializable2 $obj): string {
    // Mamy dostęp tylko do metod WSPÓLNYCH dla obu (czyli żadnych w tym przykładzie)
    // lub musimy sprawdzać instanceof
    if ($obj instanceof Countable2)     return "ma count: "     . $obj->count();
    if ($obj instanceof Serializable2)  return "ma serialize: " . $obj->serialize();
    return "nieznany";
}

function withIntersection(Countable2&Serializable2 $obj): string {
    // Mamy dostęp do obu interfejsów bez sprawdzania instanceof
    return "count=" . $obj->count() . ", serialized=" . substr($obj->serialize(), 0, 20) . "...";
}

echo "Union:        " . withUnion($collection) . "\n";
echo "Intersection: " . withIntersection($collection) . "\n\n";

// --- Intersection w typach zwrotnych ---
echo "--- Intersection w return type ---\n";

interface Repository {
    public function findAll(): array;
}

interface Cacheable {
    public function getCacheKey(): string;
    public function getTtl(): int;
}

class CachedProductRepository implements Repository, Cacheable {
    public function findAll(): array       { return [['sku' => 'TEST']]; }
    public function getCacheKey(): string  { return 'products_all'; }
    public function getTtl(): int          { return 3600; }
}

// Zwracamy obiekt który jest ZARÓWNO Repository jak i Cacheable
function createCachedRepository(): Repository&Cacheable {
    return new CachedProductRepository();
}

$repo = createCachedRepository();
echo "Repository: " . count($repo->findAll()) . " elementów\n";
echo "Cache key:  " . $repo->getCacheKey() . " (TTL: " . $repo->getTtl() . "s)\n";
