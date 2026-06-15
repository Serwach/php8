<?php declare(strict_types=1);
// Wymaga: PHP 8.0+

echo "=== PHP 8.0: Attributes (natywne adnotacje) ===\n\n";

// --- Definicja własnych atrybutów ---

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD)]
class Cacheable {
    public function __construct(
        public readonly int    $ttl     = 3600,
        public readonly string $prefix  = '',
    ) {}
}

#[Attribute(Attribute::TARGET_METHOD)]
class Deprecated {
    public function __construct(
        public readonly string $reason      = '',
        public readonly string $replacement = '',
    ) {}
}

#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
class Validate {
    public function __construct(
        public readonly string $rule    = 'required',
        public readonly string $message = '',
    ) {}
}

#[Attribute(Attribute::TARGET_CLASS)]
class ApiResource {
    public function __construct(
        public readonly string $path    = '',
        public readonly string $version = 'v1',
    ) {}
}

// --- Klasy z atrybutami ---

#[ApiResource(path: '/products', version: 'v2')]
#[Cacheable(ttl: 1800, prefix: 'product_')]
class ProductController {

    #[Cacheable(ttl: 60)]
    public function getList(
        #[Validate(rule: 'integer|min:1')] int $page = 1,
        #[Validate(rule: 'integer|min:1|max:100')] int $limit = 20,
    ): array {
        return [];
    }

    #[Deprecated(reason: 'Za wolne', replacement: 'getById()')]
    public function loadProduct(int $id): ?array {
        return null;
    }

    public function getById(int $id): ?array {
        return ['id' => $id, 'sku' => 'TEST'];
    }
}

// --- Odczyt atrybutów przez Reflection ---

echo "--- Atrybuty klasy ProductController ---\n";
$refClass = new \ReflectionClass(ProductController::class);

foreach ($refClass->getAttributes() as $attr) {
    $instance = $attr->newInstance();
    echo "  [{$attr->getName()}]";
    if ($instance instanceof ApiResource) {
        echo " path={$instance->path}, version={$instance->version}";
    }
    if ($instance instanceof Cacheable) {
        echo " ttl={$instance->ttl}, prefix='{$instance->prefix}'";
    }
    echo "\n";
}

echo "\n--- Atrybuty metod ---\n";
foreach ($refClass->getMethods() as $method) {
    $attrs = $method->getAttributes();
    if (empty($attrs)) continue;

    echo "  {$method->getName()}():\n";
    foreach ($attrs as $attr) {
        $instance = $attr->newInstance();
        echo "    [{$attr->getName()}]";
        if ($instance instanceof Cacheable) {
            echo " ttl={$instance->ttl}";
        }
        if ($instance instanceof Deprecated) {
            echo " reason='{$instance->reason}' → użyj: {$instance->replacement}";
        }
        echo "\n";
    }
}

echo "\n--- Atrybuty parametrów getList() ---\n";
$getList = $refClass->getMethod('getList');
foreach ($getList->getParameters() as $param) {
    foreach ($param->getAttributes(Validate::class) as $attr) {
        $validate = $attr->newInstance();
        echo "  \${$param->getName()}: rule='{$validate->rule}'\n";
    }
}

// --- Praktyczny przykład: auto-cache middleware ---
echo "\n--- Symulacja: cache middleware sprawdzający atrybut ---\n";
function resolveCache(\ReflectionMethod $method): ?Cacheable {
    $attrs = $method->getAttributes(Cacheable::class);
    return !empty($attrs) ? $attrs[0]->newInstance() : null;
}

$methods = ['getList', 'loadProduct', 'getById'];
foreach ($methods as $methodName) {
    $m     = $refClass->getMethod($methodName);
    $cache = resolveCache($m);
    echo "  $methodName(): " . ($cache ? "cache TTL={$cache->ttl}s" : "brak cache") . "\n";
}
