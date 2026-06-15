<?php declare(strict_types=1);
// Wymaga: PHP 8.4+

echo "=== PHP 8.4: Lazy Objects ===\n\n";

// Lazy Objects — obiekt tworzony dopiero przy pierwszym dostępie do właściwości/metody
// Natywne wsparcie przez ReflectionClass (bez bibliotek proxy jak Doctrine Proxy)
// Dwa tryby:
// - Lazy Ghost: opakowuje tę samą klasę, inicjalizuje się przy pierwszym dostępie
// - Lazy Proxy: deleguje do osobnej instancji (tworzonej leniwie)

// --- Klasy do demonstracji ---

class HeavyService {
    private bool $initialized = false;
    private array $data       = [];
    private float $initTime;

    public function __construct(string $config = 'default') {
        echo "  [HeavyService] KONSTRUKTOR wywołany (config=$config) — kosztowna inicjalizacja!\n";
        // Symulacja kosztownej operacji (w realu: połączenie DB, ładowanie cache, itp.)
        usleep(1000); // 1ms
        $this->data        = ['config' => $config, 'loaded_at' => date('H:i:s')];
        $this->initialized = true;
        $this->initTime    = microtime(true);
    }

    public function process(string $input): string {
        return "Processed[$input] by HeavyService(config={$this->data['config']})";
    }

    public function isInitialized(): bool {
        return $this->initialized;
    }
}

// --- Lazy Ghost Object ---
echo "--- Lazy Ghost Object ---\n";
echo "(Obiekt nie jest tworzony do momentu pierwszego użycia)\n\n";

$refClass = new \ReflectionClass(HeavyService::class);

$lazyGhost = $refClass->newLazyGhost(function(HeavyService $ghost): void {
    // Inicjalizator — wywoływany przy pierwszym dostępie do właściwości/metody
    // Musimy ręcznie wywołać konstruktor lub ustawić właściwości
    $ghost->__construct('lazy-config');
});

echo "1. Proxy utworzone — konstruktor NIE wywołany\n";
echo "2. instanceof HeavyService: " . ($lazyGhost instanceof HeavyService ? 'tak' : 'nie') . "\n";

echo "3. Sprawdzam czy jest lazy (przed dostępem)...\n";
$isLazy = $refClass->isUninitializedLazyObject($lazyGhost);
echo "   isUninitialized: " . ($isLazy ? 'tak (jeszcze lazy)' : 'nie') . "\n\n";

echo "4. Pierwsze użycie — wywołuję process():\n";
$result = $lazyGhost->process('input-1');  // ← tutaj inicjalizacja!
echo "   Wynik: $result\n\n";

echo "5. Po inicjalizacji:\n";
$isLazyAfter = $refClass->isUninitializedLazyObject($lazyGhost);
echo "   isUninitialized: " . ($isLazyAfter ? 'tak' : 'nie (już zainicjalizowany)') . "\n";
echo "   isInitialized(): " . ($lazyGhost->isInitialized() ? 'tak' : 'nie') . "\n\n";

// --- Lazy Proxy Object ---
echo "--- Lazy Proxy Object ---\n";
echo "(Proxy deleguje do osobnej instancji tworzonej leniwie)\n\n";

$lazyProxy = $refClass->newLazyProxy(function(HeavyService $proxy): HeavyService {
    // Inicjalizator — zwraca prawdziwy obiekt który będzie użyty
    return new HeavyService('proxy-config');
});

echo "1. Lazy Proxy utworzone — konstruktor NIE wywołany\n";
echo "2. Pierwsze wywołanie:\n";
$result2 = $lazyProxy->process('proxy-input');
echo "   Wynik: $result2\n\n";

// --- Praktyczny use case: DI Container z lazy loading ---
echo "--- Praktyczny: DI Container z lazy loading ---\n";

class ServiceRegistry {
    private array $factories   = [];
    private array $instances   = [];

    public function register(string $id, \Closure $factory): void {
        $this->factories[$id] = $factory;
    }

    public function get(string $id): object {
        if (!isset($this->instances[$id])) {
            $factory = $this->factories[$id]
                ?? throw new \RuntimeException("Service '$id' not registered");

            // Tworzymy lazy ghost zamiast wywołać factory od razu
            $class      = (new \ReflectionFunction($factory))->getReturnType()?->getName()
                          ?? throw new \RuntimeException("Factory must have return type");
            $refClass   = new \ReflectionClass($class);
            $this->instances[$id] = $refClass->newLazyGhost(function($obj) use ($factory): void {
                $real = $factory();
                // Kopiuj stan z real do ghost
                $ref = new \ReflectionClass($obj);
                foreach ($ref->getProperties() as $prop) {
                    $prop->setAccessible(true);
                    try {
                        $prop->setValue($obj, $prop->getValue($real));
                    } catch (\Error) {}
                }
            });
        }
        return $this->instances[$id];
    }
}

// Rejestracja bez natychmiastowego tworzenia
$container = new ServiceRegistry();
$container->register('heavy', function(): HeavyService {
    return new HeavyService('container-config');
});

echo "Serwisy zarejestrowane — konstruktory nie wywołane\n";
echo "Pierwsze pobranie serwisu:\n";
$svc = $container->get('heavy');
echo "Drugie pobranie (ten sam obiekt):\n";
$svc2 = $container->get('heavy');
echo "Ten sam obiekt: " . ($svc === $svc2 ? 'tak ✓' : 'nie') . "\n\n";

// --- markLazyObjectAsInitialized — wymuś inicjalizację ---
echo "--- Wymuszenie inicjalizacji przez markLazyObjectAsInitialized ---\n";

$ghost2 = $refClass->newLazyGhost(fn(HeavyService $g) => $g->__construct('forced'));
echo "Przed: isUninitialized=" . ($refClass->isUninitializedLazyObject($ghost2) ? 'tak' : 'nie') . "\n";

// Wymuś inicjalizację bez dostępu do właściwości
$refClass->initializeLazyObject($ghost2);
echo "Po initializeLazyObject(): isUninitialized=" . ($refClass->isUninitializedLazyObject($ghost2) ? 'tak' : 'nie') . "\n";
