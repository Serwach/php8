<?php declare(strict_types=1);
// Wymaga: PHP 8.1+

echo "=== PHP 8.1: never return type ===\n\n";

// `never` — funkcja/metoda NIGDY nie zwraca sterowania:
// - zawsze rzuca wyjątek, LUB
// - wywołuje exit()/die()
// Analiza statyczna (PHPStan, Psalm) może dzięki temu wykryć nieosiągalny kod

// --- Podstawowe użycie ---
echo "--- Guard functions z never ---\n";

function throwNotFound(string $entity, int $id): never {
    throw new \RuntimeException("$entity with ID=$id not found");
}

function throwAccessDenied(string $action): never {
    throw new \RuntimeException("Access denied for action: $action");
}

function throwInvalidArgument(string $message): never {
    throw new \InvalidArgumentException($message);
}

// Bez never — analiza statyczna nie wie czy $product może być null po if
// Z never — wie, że po throwNotFound() kod nie kontynuuje
function findProduct(int $id): array {
    $products = [1 => ['id' => 1, 'name' => 'Laptop'], 2 => ['id' => 2, 'name' => 'Mouse']];
    return $products[$id] ?? throwNotFound('Product', $id);
    // Bez never analiza statyczna myśli, że można tu dostać null|array
    // Z never wie, że funkcja albo zwraca array, albo rzuca wyjątek
}

foreach ([1, 2, 99] as $id) {
    try {
        $p = findProduct($id);
        echo "Znaleziono: {$p['name']}\n";
    } catch (\RuntimeException $e) {
        echo "Błąd: " . $e->getMessage() . "\n";
    }
}

// --- never w match bez default ---
echo "\n--- never w match ---\n";

function getStatusLabel(string $status): string {
    return match($status) {
        'pending'    => 'Oczekuje',
        'processing' => 'W realizacji',
        'complete'   => 'Zakończone',
        default      => throwInvalidArgument("Unknown status: $status"),
        // Bez never: analiza nie wie że default nigdy nie zwraca stringa
        // Z never: match zawsze zwraca string (albo rzuca wyjątek)
    };
}

foreach (['pending', 'complete', 'unknown'] as $s) {
    try {
        echo "$s → " . getStatusLabel($s) . "\n";
    } catch (\InvalidArgumentException $e) {
        echo "$s → BŁĄD: " . $e->getMessage() . "\n";
    }
}

// --- never w klasach abstrakcyjnych ---
echo "\n--- never w klasach abstrakcyjnych ---\n";

abstract class AbstractCommand {
    protected function fail(string $reason): never {
        throw new \RuntimeException("Command failed: $reason");
    }

    abstract public function execute(): void;
}

class ValidatedCommand extends AbstractCommand {
    public function __construct(private array $data) {}

    public function execute(): void {
        if (empty($this->data['name'])) {
            $this->fail("'name' field is required"); // wywołanie never z klasy bazowej
        }
        echo "Command executed: " . $this->data['name'] . "\n";
    }
}

$cmd1 = new ValidatedCommand(['name' => 'CreateOrder']);
$cmd2 = new ValidatedCommand([]);

$cmd1->execute();

try {
    $cmd2->execute();
} catch (\RuntimeException $e) {
    echo "Złapano: " . $e->getMessage() . "\n";
}

// --- Różnica never vs void ---
echo "\n--- never vs void vs brak deklaracji ---\n";

// void  — funkcja wraca (może używać return;), ale nic nie zwraca
// never — funkcja NIGDY nie wraca (zawsze wyjątek lub exit)
// brak  — może zwrócić cokolwiek lub nic (niejawne null)

function doNothing(): void {
    // return;  ← dozwolone
    // return 42; ← NIE dozwolone
}

function exitApp(int $code = 0): never {
    // return; ← NIE dozwolone (static analysis error)
    echo "Wyjście z kodem $code\n";
    // exit($code); ← uncomment żeby naprawdę wyjść
    throw new \RuntimeException("Symulacja exit($code)");
}

doNothing(); // OK, wraca normalnie
echo "Po doNothing() — osiągalne\n";

try {
    exitApp(1);
} catch (\RuntimeException $e) {
    // W prawdziwym kodzie exit() — nie wraca
}
echo "Po exitApp() w try/catch — osiągalne (wyjątek złapany)\n";

// --- Praktyczny pattern: assertion function ---
echo "\n--- Assertion z never ---\n";

function assertNotNull(mixed $value, string $message = 'Value cannot be null'): never|mixed {
    // W PHP 8.1+ można łączyć never z union tylko przez analizę statyczną
    // W praktyce: jeśli not null → zwróć, jeśli null → rzuć
    if ($value === null) {
        throw new \AssertionError($message);
    }
    return $value;
}

$config = ['db_host' => 'localhost', 'db_name' => null];

try {
    $host = assertNotNull($config['db_host'], 'db_host is required');
    echo "DB Host: $host\n";

    $name = assertNotNull($config['db_name'], 'db_name is required');
    echo "DB Name: $name\n";
} catch (\AssertionError $e) {
    echo "Assertion failed: " . $e->getMessage() . "\n";
}
