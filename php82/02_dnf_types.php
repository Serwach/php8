<?php declare(strict_types=1);
// Wymaga: PHP 8.2+

echo "=== PHP 8.2: DNF Types (Disjunctive Normal Form) ===\n\n";

// DNF = (A&B)|C lub null
// Pozwala łączyć Intersection types wewnątrz Union types
// Przed 8.2: albo Union (A|B), albo Intersection (A&B) — nie razem

// --- Interfejsy do przykładów ---

interface Loggable {
    public function toLog(): string;
}

interface Cacheable {
    public function getCacheKey(): string;
    public function getTtl(): int;
}

interface Identifiable {
    public function getId(): int;
}

// --- Klasy implementujące różne kombinacje ---

class Product implements Loggable, Cacheable, Identifiable {
    public function __construct(
        private int    $id,
        private string $sku,
        private float  $price,
    ) {}

    public function getId(): int          { return $this->id; }
    public function toLog(): string       { return "Product[{$this->id}:{$this->sku}]"; }
    public function getCacheKey(): string { return "product_{$this->id}"; }
    public function getTtl(): int         { return 3600; }
    public function getPrice(): float     { return $this->price; }
}

class Category implements Loggable, Cacheable, Identifiable {
    public function __construct(
        private int    $id,
        private string $name,
    ) {}

    public function getId(): int          { return $this->id; }
    public function toLog(): string       { return "Category[{$this->id}:{$this->name}]"; }
    public function getCacheKey(): string { return "category_{$this->id}"; }
    public function getTtl(): int         { return 7200; }
    public function getName(): string     { return $this->name; }
}

class GuestUser implements Loggable {
    public function toLog(): string { return "Guest"; }
}

// --- Funkcje z DNF types ---
echo "--- (Loggable&Cacheable)|null ---\n";

// Parametr musi być (Loggable ORAZ Cacheable) LUB null
function cacheAndLog((Loggable&Cacheable)|null $entity): void {
    if ($entity === null) {
        echo "  [NULL entity — pomijam]\n";
        return;
    }
    // Mamy dostęp do metod Loggable I Cacheable bez instanceof
    echo "  Log: " . $entity->toLog() . "\n";
    echo "  Cache: key={$entity->getCacheKey()}, ttl={$entity->getTtl()}s\n";
}

$product  = new Product(1, 'LAPTOP', 2999.99);
$category = new Category(5, 'Electronics');
$guest    = new GuestUser();

cacheAndLog($product);
cacheAndLog($category);
cacheAndLog(null);

// GuestUser implementuje tylko Loggable (bez Cacheable) → błąd typów (wykryty statycznie)
// cacheAndLog($guest); // TypeError!

// --- DNF w return type ---
echo "\n--- DNF w return type ---\n";

function findCacheableEntity(string $type, int $id): (Loggable&Cacheable&Identifiable)|null {
    return match($type) {
        'product'  => new Product($id, "SKU-{$id}", $id * 10.0),
        'category' => new Category($id, "Category-{$id}"),
        default    => null,
    };
}

foreach (['product', 'category', 'unknown'] as $type) {
    $entity = findCacheableEntity($type, 42);
    if ($entity !== null) {
        echo "  $type #{$entity->getId()}: " . $entity->toLog() . "\n";
    } else {
        echo "  $type: nie znaleziono\n";
    }
}

// --- DNF z wieloma wariantami ---
echo "\n--- (A&B)|(A&C)|null ---\n";

interface Printable {
    public function print(): string;
}

interface Exportable {
    public function export(): array;
}

class Report implements Loggable, Printable {
    public function __construct(private string $title) {}
    public function toLog(): string    { return "Report[$this->title]"; }
    public function print(): string    { return "=== $this->title ==="; }
}

class Invoice implements Loggable, Exportable {
    public function __construct(private int $number) {}
    public function toLog(): string    { return "Invoice[$this->number]"; }
    public function export(): array    { return ['number' => $this->number]; }
}

// Akceptuje: (Loggable i Printable) lub (Loggable i Exportable) lub null
function processDocument((Loggable&Printable)|(Loggable&Exportable)|null $doc): void {
    if ($doc === null) { echo "  [brak dokumentu]\n"; return; }
    echo "  Log: " . $doc->toLog() . "\n";

    if ($doc instanceof Printable) {
        echo "  Print: " . $doc->print() . "\n";
    }
    if ($doc instanceof Exportable) {
        echo "  Export: " . json_encode($doc->export()) . "\n";
    }
}

processDocument(new Report("Raport Q3 2025"));
processDocument(new Invoice(12345));
processDocument(null);

// --- DNF w właściwościach klasy ---
echo "\n--- DNF w właściwościach ---\n";

class Container {
    private (Loggable&Cacheable)|null $entity = null;

    public function set((Loggable&Cacheable)|null $entity): void {
        $this->entity = $entity;
    }

    public function describe(): string {
        return $this->entity?->toLog() ?? 'empty';
    }
}

$container = new Container();
echo "Przed: " . $container->describe() . "\n";
$container->set($product);
echo "Po: " . $container->describe() . "\n";
