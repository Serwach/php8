<?php declare(strict_types=1);
// Wymaga: PHP 8.4+

echo "=== PHP 8.4: new bez nawiasów + #[Deprecated] ===\n\n";

// --- new bez nawiasów w chainowaniu ---
echo "--- new bez nawiasów ---\n\n";

// Przed PHP 8.4 — wymagane nawiasy
// (new MyBuilder())->setName('test')->build()

// PHP 8.4 — bez nawiasów gdy brak argumentów konstruktora
// new MyBuilder()->setName('test')->build()

class QueryBuilder {
    private string  $table   = '';
    private array   $selects = ['*'];
    private array   $wheres  = [];
    private array   $orders  = [];
    private ?int    $limit   = null;
    private ?int    $offset  = null;

    public function from(string $table): static {
        $this->table = $table;
        return $this;
    }

    public function select(string ...$columns): static {
        $this->selects = $columns;
        return $this;
    }

    public function where(string $condition): static {
        $this->wheres[] = $condition;
        return $this;
    }

    public function orderBy(string $column, string $dir = 'ASC'): static {
        $this->orders[] = "$column $dir";
        return $this;
    }

    public function limit(int $n): static {
        $this->limit = $n;
        return $this;
    }

    public function offset(int $n): static {
        $this->offset = $n;
        return $this;
    }

    public function build(): string {
        $sel    = implode(', ', $this->selects);
        $where  = empty($this->wheres) ? '' : ' WHERE ' . implode(' AND ', $this->wheres);
        $order  = empty($this->orders) ? '' : ' ORDER BY ' . implode(', ', $this->orders);
        $lim    = $this->limit  !== null ? " LIMIT {$this->limit}"   : '';
        $off    = $this->offset !== null ? " OFFSET {$this->offset}" : '';
        return "SELECT $sel FROM {$this->table}{$where}{$order}{$lim}{$off}";
    }
}

// PHP 8.4: new QueryBuilder() → new QueryBuilder (bez nawiasów gdy brak args)
$sql = new QueryBuilder()
    ->from('catalog_product_entity')
    ->select('id', 'sku', 'name', 'price')
    ->where('status = 1')
    ->where('price > 100')
    ->orderBy('price', 'DESC')
    ->limit(20)
    ->build();

echo "SQL: $sql\n\n";

// new z argumentami — nadal wymagają nawiasów
class NamedQueryBuilder {
    public function __construct(private string $prefix = '') {}

    public function buildSelect(string $table): string {
        return "SELECT * FROM {$this->prefix}{$table}";
    }
}

// new NamedQueryBuilder('shop_')  — musi mieć nawiasy bo ma argumenty
$q = new NamedQueryBuilder('shop_')->buildSelect('orders');
echo "Named: $q\n\n";

// --- #[Deprecated] attribute ---
echo "--- #[Deprecated] attribute ---\n\n";

// PHP 8.4 — natywny atrybut, generuje E_DEPRECATED przy wywołaniu
// message: opis dlaczego i co użyć zamiast
// since:   od której wersji jest deprecated

class ProductService {

    #[\Deprecated(
        message: 'Use getProductById() instead — getProduct() will be removed in v3.0',
        since:   '2.5'
    )]
    public function getProduct(int $id): ?array {
        return $this->getProductById($id);
    }

    public function getProductById(int $id): ?array {
        $db = [1 => ['id' => 1, 'sku' => 'A001', 'price' => 99.99]];
        return $db[$id] ?? null;
    }

    #[\Deprecated(
        message: 'Use PriceCalculator::withTax() instead',
        since:   '2.3'
    )]
    public function calculatePriceWithVAT(float $net): float {
        return $net * 1.23;
    }

    #[\Deprecated(message: 'Use bulk import API', since: '2.0')]
    public static function importFromCsv(string $path): array {
        return [];
    }
}

// Przechwytuj E_DEPRECATED żeby pokazać komunikat
set_error_handler(function(int $errno, string $errstr): bool {
    if ($errno === E_DEPRECATED) {
        echo "  ⚠️  E_DEPRECATED: $errstr\n";
        return true;
    }
    return false;
});

$service = new ProductService();

echo "Wywołanie getProductById() (nowa metoda):\n";
$product = $service->getProductById(1);
echo "  Wynik: " . json_encode($product) . "\n\n";

echo "Wywołanie getProduct() (deprecated):\n";
$product2 = $service->getProduct(1);
echo "  Wynik: " . json_encode($product2) . "\n\n";

echo "Wywołanie calculatePriceWithVAT() (deprecated):\n";
$price = $service->calculatePriceWithVAT(100.0);
echo "  Wynik: $price\n\n";

echo "Wywołanie importFromCsv() (deprecated statyczna):\n";
$result = ProductService::importFromCsv('products.csv');
echo "  Wynik: " . json_encode($result) . "\n\n";

restore_error_handler();

// --- Deprecated w interfejsach i klasach abstrakcyjnych ---
echo "--- Deprecated w hierachii klas ---\n";

interface LegacyPaymentInterface {
    #[\Deprecated(message: 'Use PaymentGatewayInterface instead', since: '1.5')]
    public function pay(float $amount): bool;
}

abstract class AbstractPayment implements LegacyPaymentInterface {
    #[\Deprecated(message: 'Use pay() only for backwards compatibility', since: '1.5')]
    public function pay(float $amount): bool {
        return $this->processPayment($amount);
    }

    abstract protected function processPayment(float $amount): bool;
}

echo "Atrybuty deprecated widoczne w Reflection:\n";
$ref   = new \ReflectionClass(ProductService::class);
foreach ($ref->getMethods() as $method) {
    $deprecatedAttrs = $method->getAttributes(\Deprecated::class);
    foreach ($deprecatedAttrs as $attr) {
        $dep = $attr->newInstance();
        echo "  {$method->getName()}(): since={$dep->since}, message='{$dep->message}'\n";
    }
}
