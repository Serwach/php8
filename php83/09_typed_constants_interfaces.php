<?php declare(strict_types=1);
// Wymaga: PHP 8.3+

echo "=== PHP 8.3: Typed constants w interfejsach i dziedziczeniu ===\n\n";

// Rozbudowany przykład: typed constants w całej hierarchii klas

// --- Interfejsy z typed constants ---
interface EntityInterface {
    public const string TABLE_NAME  = '';
    public const string PRIMARY_KEY = 'id';
    public const int    CACHE_TTL   = 3600;
}

interface ProductInterface extends EntityInterface {
    public const string TABLE_NAME  = 'catalog_product_entity';
    public const int    CACHE_TTL   = 1800;  // produkty cachowane 30min
    public const float  MIN_PRICE   = 0.01;
    public const float  MAX_PRICE   = 999_999.99;
    public const int    MAX_SKU_LEN = 64;
}

interface OrderInterface extends EntityInterface {
    public const string TABLE_NAME = 'sales_order';
    public const int    CACHE_TTL  = 300;   // zamówienia cachowane 5min

    // Stałe statusów
    public const string STATUS_PENDING    = 'pending';
    public const string STATUS_PROCESSING = 'processing';
    public const string STATUS_COMPLETE   = 'complete';
    public const string STATUS_CANCELED   = 'canceled';

    /** @return string[] */
    public const array  FINAL_STATUSES = [self::STATUS_COMPLETE, self::STATUS_CANCELED];
}

// --- Trait z typed constants ---
trait HasAuditLog {
    public const string AUDIT_CREATED  = 'created';
    public const string AUDIT_UPDATED  = 'updated';
    public const string AUDIT_DELETED  = 'deleted';
    public const int    AUDIT_LOG_DAYS = 90;

    private array $auditLog = [];

    protected function audit(string $action, array $data = []): void {
        $this->auditLog[] = [
            'action'    => $action,
            'timestamp' => date('Y-m-d H:i:s'),
            'data'      => $data,
        ];
    }

    public function getAuditLog(): array { return $this->auditLog; }
}

// --- Implementacja ---
abstract class AbstractEntity implements EntityInterface {
    abstract public function getId(): int;
    abstract public function toArray(): array;

    public function getCacheKey(): string {
        return static::TABLE_NAME . '_' . $this->getId();
    }

    public function getCacheTtl(): int {
        return static::CACHE_TTL;
    }
}

class Product extends AbstractEntity implements ProductInterface {
    use HasAuditLog;

    // Typed constant w klasie (może nadpisać interfejs)
    public const int CACHE_TTL = 900; // produkty cachowane 15min (nadpisuje interfejs 1800)

    public function __construct(
        private int    $id,
        private string $sku,
        private float  $price,
        private string $name,
    ) {
        $this->validate();
        $this->audit(self::AUDIT_CREATED, ['sku' => $sku, 'price' => $price]);
    }

    private function validate(): void {
        if (strlen($this->sku) > self::MAX_SKU_LEN) {
            throw new \InvalidArgumentException("SKU za długi (max " . self::MAX_SKU_LEN . ")");
        }
        if ($this->price < self::MIN_PRICE || $this->price > self::MAX_PRICE) {
            throw new \RangeException(
                "Cena poza zakresem [" . self::MIN_PRICE . ", " . self::MAX_PRICE . "]"
            );
        }
    }

    public function updatePrice(float $newPrice): void {
        $old = $this->price;
        $this->price = $newPrice;
        $this->validate();
        $this->audit(self::AUDIT_UPDATED, ['old_price' => $old, 'new_price' => $newPrice]);
    }

    public function getId(): int     { return $this->id; }
    public function getSku(): string { return $this->sku; }
    public function getPrice(): float { return $this->price; }

    public function toArray(): array {
        return ['id' => $this->id, 'sku' => $this->sku, 'price' => $this->price, 'name' => $this->name];
    }
}

class Order extends AbstractEntity implements OrderInterface {
    use HasAuditLog;

    private string $status;

    public function __construct(
        private int    $id,
        private int    $customerId,
        private float  $total,
    ) {
        $this->status = self::STATUS_PENDING;
        $this->audit(self::AUDIT_CREATED, ['customer_id' => $customerId]);
    }

    public function transition(string $newStatus): void {
        if (in_array($this->status, self::FINAL_STATUSES, strict: true)) {
            throw new \RuntimeException("Nie można zmienić statusu finalnego: {$this->status}");
        }
        $old = $this->status;
        $this->status = $newStatus;
        $this->audit(self::AUDIT_UPDATED, ['old_status' => $old, 'new_status' => $newStatus]);
    }

    public function isFinal(): bool {
        return in_array($this->status, self::FINAL_STATUSES, strict: true);
    }

    public function getId(): int      { return $this->id; }
    public function getStatus(): string { return $this->status; }

    public function toArray(): array {
        return ['id' => $this->id, 'customer_id' => $this->customerId,
                'status' => $this->status, 'total' => $this->total];
    }
}

// --- Demonstracja ---
echo "--- Stałe klas ---\n";
echo "Product::TABLE_NAME:   '" . Product::TABLE_NAME . "'\n";
echo "Product::CACHE_TTL:    " . Product::CACHE_TTL . "s (nadpisane z " . ProductInterface::CACHE_TTL . "s)\n";
echo "Product::MIN_PRICE:    " . Product::MIN_PRICE . "\n";
echo "Product::MAX_SKU_LEN:  " . Product::MAX_SKU_LEN . "\n";
echo "Product::AUDIT_CREATED: '" . Product::AUDIT_CREATED . "'\n\n";

echo "Order::TABLE_NAME:  '" . Order::TABLE_NAME . "'\n";
echo "Order::FINAL_STATUSES: " . json_encode(Order::FINAL_STATUSES) . "\n\n";

echo "--- Produkt ---\n";
$product = new Product(1, 'LAPTOP-X1', 2999.99, 'Laptop Pro');
echo "Cache key: " . $product->getCacheKey() . ", TTL=" . $product->getCacheTtl() . "s\n";
$product->updatePrice(2499.99);
echo "Log: " . count($product->getAuditLog()) . " wpisów\n";
foreach ($product->getAuditLog() as $log) {
    echo "  [{$log['action']}] " . json_encode($log['data']) . "\n";
}

echo "\n--- Zamówienie ---\n";
$order = new Order(101, 42, 3299.99);
echo "Status: " . $order->getStatus() . "\n";
$order->transition(Order::STATUS_PROCESSING);
echo "Status: " . $order->getStatus() . "\n";
$order->transition(Order::STATUS_COMPLETE);
echo "Status: " . $order->getStatus() . " (finalny: " . ($order->isFinal() ? 'tak' : 'nie') . ")\n";

try {
    $order->transition(Order::STATUS_CANCELED);
} catch (\RuntimeException $e) {
    echo "Błąd: " . $e->getMessage() . "\n";
}
