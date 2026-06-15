<?php declare(strict_types=1);
// Wymaga: PHP 8.2+

echo "=== PHP 8.2: Standalone null, false, true jako typy ===\n\n";

// PHP 8.2 — null, false, true mogą być SAMODZIELNYM typem (nie tylko w union)
// Przed 8.2: false/true mogły być tylko w union (int|false, string|null)
// Po 8.2: funkcja może mieć return type: null, false lub true

// --- null jako standalone return type ---
echo "--- null jako standalone type ---\n";

// Przydatne gdy nadpisujesz metodę z interfejsu i zawężasz typ
interface Cache {
    public function get(string $key): mixed;
}

// NullCache zawsze zwraca null — zawężamy typ zwrotny
class NullCache implements Cache {
    public function get(string $key): null {
        return null; // zawsze null — prawidłowy kontrakt null <: mixed
    }

    public function set(string $key, mixed $value): null {
        // Null object pattern — nie robi nic, zwraca null
        return null;
    }
}

$nullCache = new NullCache();
$result = $nullCache->get('any_key');
echo "NullCache->get(): " . var_export($result, true) . "\n";

// --- false jako standalone return type ---
echo "\n--- false jako standalone type ---\n";

// Wzorzec: klasa która zawsze "nie ma" — zwraca false na wszystko
interface Repository {
    public function find(int $id): array|false;
}

class EmptyRepository implements Repository {
    public function find(int $id): false {
        // Ta implementacja zawsze zwraca false (nic nie znaleziono)
        return false;
    }

    public function exists(int $id): false {
        return false;
    }
}

$emptyRepo = new EmptyRepository();
$found = $emptyRepo->find(42);
echo "EmptyRepo->find(42): " . var_export($found, true) . "\n";

// Weryfikacja — false nie jest null i nie jest 0
echo "false === null: " . var_export(false === null, true) . "\n";
echo "false === 0:    " . var_export(false === 0, true) . "\n";
echo "false == 0:     " . var_export(false == 0, true) . " (luźne porównanie!)\n\n";

// --- true jako standalone return type ---
echo "--- true jako standalone type ---\n";

// Przydatne gdy metoda zawsze się udaje (nie ma przypadku failure)
interface Validator {
    public function validate(mixed $value): bool;
}

// AlwaysValid — każda wartość jest zawsze prawidłowa
class AlwaysValidValidator implements Validator {
    public function validate(mixed $value): true {
        return true; // zawsze true — można zawęzić bool → true
    }
}

// AlwaysInvalid — każda wartość jest zawsze nieprawidłowa
class AlwaysInvalidValidator implements Validator {
    public function validate(mixed $value): false {
        return false;
    }
}

$alwaysValid   = new AlwaysValidValidator();
$alwaysInvalid = new AlwaysInvalidValidator();

$testValues = ['hello', 42, null, [], new \stdClass()];
foreach ($testValues as $val) {
    $type   = get_debug_type($val);
    $valid  = $alwaysValid->validate($val);
    $invalid = $alwaysInvalid->validate($val);
    echo "  [$type] always_valid=" . var_export($valid, true)
        . ", always_invalid=" . var_export($invalid, true) . "\n";
}

// --- Praktyczny przykład: opcjonalny cache ---
echo "\n--- Praktyczny przykład: Null Object Pattern ---\n";

interface Logger {
    public function info(string $message): null; // zawsze null (nie zwraca wartości)
    public function isEnabled(): bool;
}

class ConsoleLogger implements Logger {
    public function info(string $message): null {
        echo "  [INFO] $message\n";
        return null;
    }

    public function isEnabled(): true { // zawsze true — logger jest zawsze aktywny
        return true;
    }
}

class NullLogger implements Logger {
    public function info(string $message): null {
        return null; // nic nie robi
    }

    public function isEnabled(): false { // zawsze false — logger wyłączony
        return false;
    }
}

function processOrder(int $orderId, Logger $logger): void {
    if ($logger->isEnabled()) {
        $logger->info("Processing order #$orderId");
    }
    // ... logika biznesowa
    $logger->info("Order #$orderId completed");
}

echo "Z ConsoleLogger:\n";
processOrder(1001, new ConsoleLogger());

echo "\nZ NullLogger:\n";
processOrder(1002, new NullLogger());
echo "  (brak wyjścia — NullLogger nie loguje)\n";

// --- Standalone types i LSP ---
echo "\n--- Standalone types a Liskov Substitution ---\n";
// Podtyp może ZAWĘZIĆ typ zwrotny (LSP: covariance)
// bool → true lub false
// mixed → null
// mixed → false

echo "bool  → true  (zawężenie) ✓\n";
echo "bool  → false (zawężenie) ✓\n";
echo "mixed → null  (zawężenie) ✓\n";
echo "mixed → false (zawężenie) ✓\n";
echo "true  → bool  (rozszerzenie) ✗ naruszenie LSP\n";
