<?php declare(strict_types=1);
// Wymaga: PHP 8.5+

echo "=== PHP 8.5: exit i die jako prawdziwe funkcje ===\n\n";

// Przed PHP 8.5: exit/die były KONSTRUKCJAMI JĘZYKOWYMI (jak echo, return)
// Nie można ich było:
// - Przekazać jako callable
// - Użyć w Closure::fromCallable()
// - Użyć w wyrażeniu (...) czyli first-class callable syntax
//
// PHP 8.5: exit() i die() stają się prawdziwymi funkcjami (wrappery)
// RFC zaakceptowane

// --- Problem przed PHP 8.5 ---
echo "--- Problem (PHP < 8.5) ---\n";

// To NIE działało:
// $handler = exit(...);                    // Fatal: exit jest language construct
// $handler = Closure::fromCallable('exit'); // Fatal: nie callable
// register_shutdown_function(exit(...));    // Fatal
// $handlers = [exit(...)];                 // Fatal

// Obejście w starych wersjach:
$exitWrapper = fn(int $code = 0) => exit($code);
echo "Stary sposób (wrapper): " . get_class(Closure::fromCallable($exitWrapper)) . "\n\n";

// --- PHP 8.5: exit jako callable ---
echo "--- PHP 8.5: exit jako prawdziwa funkcja ---\n";

// Teraz działa:
$exitFn = exit(...);  // Closure wrapping exit()
echo "exit(...) instanceof Closure: " . ($exitFn instanceof \Closure ? 'tak ✓' : 'nie') . "\n\n";

// --- Użycie w register_shutdown_function ---
echo "--- register_shutdown_function z exit(...) ---\n";

// register_shutdown_function(exit(...)); // wywołałoby exit przy shutdown
// Zamiast prawdziwego exit, pokażemy że można przekazać jako callable
function demonstrateCallable(callable $fn): string {
    return "Callable: " . (is_object($fn) ? get_class($fn) : gettype($fn));
}

echo demonstrateCallable(exit(...)) . "\n\n";

// --- Użycie jako handler ---
echo "--- exit jako handler w pipeline ---\n";

class ApplicationBootstrap {
    private array $shutdownHandlers = [];

    public function onFatalError(callable $handler): void {
        $this->shutdownHandlers[] = $handler;
    }

    public function triggerFatalError(string $message): void {
        echo "FATAL: $message\n";
        foreach ($this->shutdownHandlers as $handler) {
            // W prawdziwym kodzie wywołałoby $handler(1)
            echo "Wywołuję handler: " . (is_object($handler) ? get_class($handler) : $handler) . "\n";
        }
        // $handler(1) — wywołałoby exit(1)
    }
}

$app = new ApplicationBootstrap();
$app->onFatalError(exit(...));      // PHP 8.5 — bezpośrednio!
$app->onFatalError(fn($code) => exit($code)); // stary sposób — też działa

$app->triggerFatalError("Database connection failed");

// --- exit i die są równoważne ---
echo "\n--- exit vs die ---\n";
echo "exit === die: są aliasami — identyczne\n";
$exitClosure = exit(...);
$dieClosure  = die(...);
// Oba działają tak samo, die to historyczny alias exit

// --- Przekazywanie kodu wyjścia ---
echo "\n--- Kody wyjścia (demonstracja bez faktycznego exit) ---\n";

$exitCodes = [
    0  => 'Sukces',
    1  => 'Ogólny błąd',
    2  => 'Błąd użycia (nieprawidłowe argumenty)',
    126 => 'Permission denied',
    127 => 'Komenda nie znaleziona',
    130 => 'Script przerwany (Ctrl+C)',
];

// Symulacja — exit(...) z kodem
foreach ($exitCodes as $code => $meaning) {
    echo "  exit($code) → $meaning\n";
}

echo "\n--- exit w array_map (dla demonstracji, nie uruchamiamy) ---\n";

// Możliwość użycia exit w funkcjach wyższego rzędu
// W praktycznym kodzie np.: obsługa błędów CLI

$errorHandler = function(string $error) use ($exitFn): void {
    echo "ERROR: $error\n";
    // $exitFn(1); // wywołałoby exit(1)
};

// Przekazanie exit(...) do systemu obsługi błędów CLI
$handlers = [
    'db_error'   => $errorHandler,
    'force_exit' => exit(...),  // PHP 8.5 ✓
];

echo "Handlery zarejestrowane:\n";
foreach ($handlers as $name => $handler) {
    echo "  $name: " . (is_object($handler) ? get_class($handler) . ' (Closure)' : gettype($handler)) . "\n";
}

echo "\n--- exit z wartością string (PHP akceptuje) ---\n";
// exit() może przyjmować int (kod) lub string (wiadomość do stdout)
// exit(0) → sukces
// exit(1) → błąd
// exit("message\n") → wypisuje string na stdout i kończy (domyślny kod = 0)
echo "exit(0) → normalny koniec procesu (nie wywołujemy w demo)\n";
echo "exit('Błąd konfiguracji') → wypisuje na stdout i kończy\n";
