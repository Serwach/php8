<?php declare(strict_types=1);
// Wymaga: PHP 8.3+

echo "=== PHP 8.3: Typed Class Constants ===\n\n";

// PHP 8.3 — stałe klas mogą mieć typy
// Silnik PHP weryfikuje typ przy przypisaniu (compile time)
// Działa w klasach, interfejsach, trait-ach, enumach

// --- Podstawowe typy stałych ---
echo "--- Podstawowe typed constants ---\n";

class Config {
    public const    string VERSION      = '2.4.8';
    public const    string APP_NAME     = 'MyShop';
    public const    float  TAX_RATE     = 0.23;
    public const    int    MAX_QTY      = 10_000;
    public const    int    SESSION_TTL  = 86_400;
    public const    bool   DEBUG        = false;
    protected const string DB_PREFIX    = 'shop_';
    private const   string SECRET_SALT  = 'random_salt_here';

    public static function info(): string {
        return self::APP_NAME . ' v' . self::VERSION . ' (debug=' . (self::DEBUG ? 'on' : 'off') . ')';
    }
}

echo "Version:   " . Config::VERSION . "\n";
echo "Tax rate:  " . Config::TAX_RATE . "\n";
echo "Max qty:   " . number_format(Config::MAX_QTY) . "\n";
echo "Info:      " . Config::info() . "\n\n";

// --- Typed constants w interfejsach ---
echo "--- Typed constants w interfejsach ---\n";

interface OrderStatusInterface {
    public const string PENDING    = 'pending';
    public const string PROCESSING = 'processing';
    public const string SHIPPED    = 'shipped';
    public const string COMPLETE   = 'complete';
    public const string CANCELED   = 'canceled';
}

interface PricingInterface {
    public const float DEFAULT_TAX   = 0.23;
    public const float REDUCED_TAX   = 0.08;
    public const float ZERO_TAX      = 0.00;
    public const int   PRECISION     = 4;
}

class Order implements OrderStatusInterface {
    private string $status = self::PENDING;

    public function transition(string $newStatus): void {
        $valid = [self::PENDING, self::PROCESSING, self::SHIPPED, self::COMPLETE, self::CANCELED];
        if (!in_array($newStatus, $valid, true)) {
            throw new \InvalidArgumentException("Invalid status: $newStatus");
        }
        $this->status = $newStatus;
    }

    public function getStatus(): string { return $this->status; }
}

$order = new Order();
echo "Status:    " . $order->getStatus() . "\n";
$order->transition(Order::PROCESSING);
echo "Status:    " . $order->getStatus() . "\n\n";

// --- Typed constants w traitach ---
echo "--- Typed constants w traitach ---\n";

trait HasCacheConfig {
    public const int    CACHE_TTL_SHORT  = 300;
    public const int    CACHE_TTL_MEDIUM = 3600;
    public const int    CACHE_TTL_LONG   = 86400;
    public const string CACHE_PREFIX     = 'default_';
}

class ProductCache {
    use HasCacheConfig;

    // Można nadpisać stałą z traitu w klasie
    public const string CACHE_PREFIX = 'product_'; // override
}

echo "TTL short:  " . ProductCache::CACHE_TTL_SHORT . "s\n";
echo "TTL medium: " . ProductCache::CACHE_TTL_MEDIUM . "s\n";
echo "Prefix:     " . ProductCache::CACHE_PREFIX . "\n\n";

// --- Typed constants w enumach ---
echo "--- Typed constants w enumach ---\n";

enum Currency: string {
    case PLN = 'PLN';
    case EUR = 'EUR';
    case USD = 'USD';

    public const int    DEFAULT_PRECISION = 2;
    public const string DEFAULT_CURRENCY  = 'PLN';
    public const float  EUR_TO_PLN_RATE   = 4.25;

    public function symbol(): string {
        return match($this) {
            self::PLN => 'zł',
            self::EUR => '€',
            self::USD => '$',
        };
    }
}

echo "Default currency: " . Currency::DEFAULT_CURRENCY . "\n";
echo "Precision:        " . Currency::DEFAULT_PRECISION . "\n";
echo "EUR→PLN rate:     " . Currency::EUR_TO_PLN_RATE . "\n";
foreach (Currency::cases() as $c) {
    echo "  {$c->name}: {$c->symbol()}\n";
}

// --- Type safety: PHP sprawdza typ ---
echo "\n--- Type safety (weryfikacja przez silnik) ---\n";
echo "Typ VERSION:  " . gettype(Config::VERSION) . " (oczekiwany: string) ✓\n";
echo "Typ TAX_RATE: " . gettype(Config::TAX_RATE) . " (oczekiwany: double=float) ✓\n";
echo "Typ MAX_QTY:  " . gettype(Config::MAX_QTY) . " (oczekiwany: integer) ✓\n";
echo "Typ DEBUG:    " . gettype(Config::DEBUG) . " (oczekiwany: boolean) ✓\n";

// Próba przypisania złego typu POWODUJE fatal error przy kompilacji:
// class Bad { public const int WRONG = 'string'; } // Fatal: string jest nie-int
echo "\nZły typ w stałej: Fatal Error przy kompilacji (nie można przechwycić try/catch)\n";
