<?php declare(strict_types=1);
// Wymaga: PHP 8.3+

echo "=== PHP 8.3: #[Override] Attribute ===\n\n";

// #[Override] — kompilator sprawdza czy metoda faktycznie nadpisuje metodę z rodzica/interfejsu
// Bez niego: możesz się pomylić w nazwie metody i PHP milcząco stworzy nową metodę zamiast nadpisać

// --- Problem który #[Override] rozwiązuje ---
echo "--- Problem: cicha literówka bez #[Override] ---\n";

abstract class AbstractLogger {
    abstract public function log(string $level, string $message): void;
    public function info(string $message): void  { $this->log('INFO', $message); }
    public function error(string $message): void { $this->log('ERROR', $message); }
    public function warning(string $message): void { $this->log('WARNING', $message); }
}

// BEZ #[Override] — błąd niezauważony!
class BuggyLogger extends AbstractLogger {
    private array $logs = [];

    // Literówka: "1og" zamiast "log" — PHP nie ostrzega!
    public function l0g(string $level, string $message): void { // 0 zamiast o
        $this->logs[] = "[$level] $message";
    }

    // To POWINNA być override, ale nie nadpisuje niczego
    public function log(string $level, string $message): void {
        // Jeśli zapomnisz tej metody — l0g() jest bezużyteczne i log() nie istnieje
        $this->l0g($level, $message);
    }

    public function getLogs(): array { return $this->logs; }
}

// Z #[Override] — błąd wykryty przy kompilacji
class ConsoleLogger extends AbstractLogger {
    private array $logs = [];

    #[\Override]
    public function log(string $level, string $message): void {
        $this->logs[] = "[$level] $message";
        echo "  [CONSOLE] [$level] $message\n";
    }

    // Ta adnotacja oznacza "musi nadpisywać metodę z rodzica"
    #[\Override]
    public function info(string $message): void {
        $this->log('INFO', "[info] $message");
    }

    public function getLogs(): array { return $this->logs; }
}

$logger = new ConsoleLogger();
$logger->info("System uruchomiony");
$logger->error("Coś poszło nie tak");
$logger->warning("Niski poziom zasobów");
echo "Zapisano logów: " . count($logger->getLogs()) . "\n\n";

// --- #[Override] z interfejsem ---
echo "--- #[Override] z interfejsem ---\n";

interface PaymentProcessorInterface {
    public function charge(float $amount, string $currency): bool;
    public function refund(string $transactionId): bool;
    public function getLastError(): ?string;
}

class StripeProcessor implements PaymentProcessorInterface {
    private ?string $lastError = null;

    #[\Override]
    public function charge(float $amount, string $currency): bool {
        echo "  [Stripe] charging $amount $currency\n";
        if ($amount <= 0) {
            $this->lastError = "Amount must be positive";
            return false;
        }
        $this->lastError = null;
        return true;
    }

    #[\Override]
    public function refund(string $transactionId): bool {
        echo "  [Stripe] refunding $transactionId\n";
        return true;
    }

    #[\Override]
    public function getLastError(): ?string {
        return $this->lastError;
    }
}

$stripe = new StripeProcessor();
$ok     = $stripe->charge(99.99, 'PLN');
echo "  Wynik: " . ($ok ? 'sukces' : 'błąd: ' . $stripe->getLastError()) . "\n";

$fail   = $stripe->charge(-5.0, 'PLN');
echo "  Wynik: " . ($fail ? 'sukces' : 'błąd: ' . $stripe->getLastError()) . "\n\n";

// --- Demonstracja błędu z #[Override] ---
echo "--- Co się stanie bez poprawnej nadpisania ---\n";
echo "  Gdybyś napisał 'cahrge' zamiast 'charge' z #[Override],\n";
echo "  PHP rzuciłby Fatal Error:\n";
echo "  'Cannot use #[Override]: MyClass::cahrge does not override any method'\n\n";

// --- Wielopoziomowe dziedziczenie ---
echo "--- #[Override] w wielopoziomowym dziedziczeniu ---\n";

class BaseRepository {
    public function find(int $id): ?array {
        return null;
    }

    public function findAll(): array {
        return [];
    }

    protected function buildQuery(string $table): string {
        return "SELECT * FROM $table";
    }
}

class ProductRepository extends BaseRepository {
    #[\Override]
    public function find(int $id): ?array {
        return ['id' => $id, 'sku' => "SKU-$id"];
    }

    #[\Override]
    public function findAll(): array {
        return [['id' => 1], ['id' => 2], ['id' => 3]];
    }

    #[\Override]
    protected function buildQuery(string $table): string {
        return parent::buildQuery($table) . " WHERE is_active = 1";
    }
}

class CachedProductRepository extends ProductRepository {
    private array $cache = [];

    #[\Override]
    public function find(int $id): ?array {
        if (!isset($this->cache[$id])) {
            $this->cache[$id] = parent::find($id);
            echo "  [cache MISS] product #$id\n";
        } else {
            echo "  [cache HIT]  product #$id\n";
        }
        return $this->cache[$id];
    }
}

$repo = new CachedProductRepository();
$repo->find(1); // miss
$repo->find(2); // miss
$repo->find(1); // hit
$all = $repo->findAll();
echo "  findAll: " . count($all) . " produktów\n";
