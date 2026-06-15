<?php declare(strict_types=1);
// Wymaga: PHP 8.1+

echo "=== PHP 8.1: new w wartościach domyślnych ===\n\n";

// PHP 8.1 pozwala używać `new ClassName()` jako domyślnej wartości:
// - parametrów funkcji/metod
// - właściwości klas
// - stałych (#[Attribute] etc.)

// --- Przed PHP 8.1 ---
class Logger {
    public function log(string $message): void {
        echo "  [LOG] $message\n";
    }
}

class FormatterOld {
    public function format(string $s): string {
        return strtoupper($s);
    }
}

// Stary sposób — null + lazy init
class ServiceOld {
    private ?Logger $logger    = null;
    private ?FormatterOld $fmt = null;

    public function __construct(?Logger $logger = null, ?FormatterOld $fmt = null) {
        $this->logger = $logger ?? new Logger();
        $this->fmt    = $fmt    ?? new FormatterOld();
    }
}

// --- PHP 8.1 — new w domyślnej wartości parametru ---
class Formatter {
    public function __construct(
        private string $prefix = '',
        private bool   $upper  = false,
    ) {}

    public function format(string $s): string {
        $result = $this->prefix ? "{$this->prefix}: $s" : $s;
        return $this->upper ? strtoupper($result) : $result;
    }
}

class Cache {
    private array $data = [];

    public function get(string $key): mixed           { return $this->data[$key] ?? null; }
    public function set(string $key, mixed $value): void { $this->data[$key] = $value; }
    public function has(string $key): bool            { return isset($this->data[$key]); }
    public function stats(): string                   { return count($this->data) . " wpisów"; }
}

class ProductService {
    public function __construct(
        private Logger    $logger    = new Logger(),           // new w domyślnej wartości!
        private Formatter $formatter = new Formatter('[INFO]', upper: false),
        private Cache     $cache     = new Cache(),
    ) {}

    public function process(string $productSku): string {
        if ($this->cache->has($productSku)) {
            $cached = $this->cache->get($productSku);
            $this->logger->log("Cache hit: $productSku");
            return $cached;
        }

        $result = $this->formatter->format("Przetworzono: $productSku");
        $this->cache->set($productSku, $result);
        $this->logger->log("Cache miss, przetworzone: $productSku");
        return $result;
    }

    public function cacheStats(): string {
        return $this->cache->stats();
    }
}

echo "--- Użycie z domyślnymi zależnościami ---\n";
$service = new ProductService(); // wszystkie dependencje auto-tworzone

echo $service->process('LAPTOP-X1') . "\n";
echo $service->process('MOUSE-001') . "\n";
echo $service->process('LAPTOP-X1') . "\n"; // z cache
echo "Cache: " . $service->cacheStats() . "\n\n";

echo "--- Użycie z custom zależnościami ---\n";
$customService = new ProductService(
    formatter: new Formatter('PROD', upper: true),
);
echo $customService->process('TABLET-001') . "\n\n";

// --- new w właściwościach klasy ---
class OrderProcessor {
    // Właściwość z domyślną wartością new (PHP 8.1)
    private Logger $logger = new Logger();
    private array  $processed = [];

    public function process(int $orderId): void {
        $this->logger->log("Processing order #$orderId");
        $this->processed[] = $orderId;
    }

    public function getProcessed(): array { return $this->processed; }
}

echo "--- new w właściwości klasy ---\n";
$processor = new OrderProcessor();
$processor->process(1001);
$processor->process(1002);
echo "Przetworzone: " . implode(', ', $processor->getProcessed()) . "\n\n";

// --- new w stałych atrybutów (#[Attribute]) ---
// PHP 8.1 pozwala też używać new w wyrażeniach stałych atrybutów

#[\Attribute(\Attribute::TARGET_METHOD)]
class Route {
    public function __construct(
        public readonly string $path,
        public readonly string $method = 'GET',
    ) {}
}

class ProductController {
    #[Route('/products')]
    public function index(): void {}

    #[Route('/products', method: 'POST')]
    public function store(): void {}
}

echo "--- Atrybuty z new ---\n";
$ref = new \ReflectionClass(ProductController::class);
foreach ($ref->getMethods() as $method) {
    foreach ($method->getAttributes(Route::class) as $attr) {
        $route = $attr->newInstance();
        echo "  {$method->getName()}(): [{$route->method}] {$route->path}\n";
    }
}
