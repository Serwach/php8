<?php declare(strict_types=1);
// Wymaga: PHP 8.1+ (Fibers), PHP 8.2 (Random\Randomizer dla realistycznego demo)

echo "=== PHP 8.1: Fibers — zastosowania praktyczne ===\n\n";

// Fibers = cooperative multitasking — NIE równoległość!
// Jeden wątek PHP, zadania sami oddają sterowanie przez Fiber::suspend()

// --- Event Loop — uproszczona implementacja ---
echo "--- Prosty Event Loop z Fibers ---\n";

class EventLoop {
    /** @var Fiber[] */
    private array $ready   = [];
    /** @var array{fiber: Fiber, until: float}[] */
    private array $delayed = [];

    public function addTask(Fiber $fiber): void {
        $this->ready[] = $fiber;
    }

    public function addDelayed(Fiber $fiber, float $delaySec): void {
        $this->delayed[] = ['fiber' => $fiber, 'until' => microtime(true) + $delaySec];
    }

    public function run(): void {
        while (!empty($this->ready) || !empty($this->delayed)) {
            // Przenieś gotowe delayed do ready
            $now = microtime(true);
            foreach ($this->delayed as $key => $item) {
                if ($now >= $item['until']) {
                    $this->ready[] = $item['fiber'];
                    unset($this->delayed[$key]);
                }
            }

            if (empty($this->ready)) {
                // Czekaj na najwcześniejszy delayed (w prawdziwym event loop byłby select/epoll)
                if (!empty($this->delayed)) {
                    $minUntil = min(array_column($this->delayed, 'until'));
                    $sleep    = max(0, ($minUntil - microtime(true)) * 1_000_000);
                    usleep((int)$sleep);
                }
                continue;
            }

            $fiber = array_shift($this->ready);
            if (!$fiber->isStarted()) {
                $fiber->start();
            } elseif ($fiber->isSuspended()) {
                $fiber->resume();
            }

            if (!$fiber->isTerminated() && $fiber->isSuspended()) {
                $this->ready[] = $fiber; // wróć do kolejki
            }
        }
    }
}

// Symulacja zadań asynchronicznych
function fetchData(string $name, int $steps): Fiber {
    return new Fiber(function() use ($name, $steps): array {
        $results = [];
        for ($i = 1; $i <= $steps; $i++) {
            // Symulacja I/O (zamiast network call)
            $results[] = "$name:item-$i";
            echo "  [$name] krok $i/$steps\n";
            Fiber::suspend(); // oddaj sterowanie event loop
        }
        echo "  [$name] DONE — zebrano " . count($results) . " elementów\n";
        return $results;
    });
}

$loop = new EventLoop();
$loop->addTask(fetchData('UserAPI',    3));
$loop->addTask(fetchData('ProductAPI', 4));
$loop->addTask(fetchData('OrderAPI',   2));
$loop->run();

// --- Generator vs Fiber: kiedy co? ---
echo "\n--- Generator vs Fiber: różnica ---\n";

// Generator — jedynie yield wartości (jednokierunkowy)
function generateIds(): \Generator {
    for ($i = 1; $i <= 5; $i++) {
        yield $i; // daje wartość, nie przyjmuje
    }
}

// Fiber — dwukierunkowa komunikacja (dane do i z fibra)
$bidirectional = new Fiber(function(): string {
    $accumulator = '';
    while (true) {
        $chunk = Fiber::suspend('ready'); // daj 'ready', weź chunk
        if ($chunk === null) break;
        $accumulator .= $chunk;
    }
    return strtoupper($accumulator);
});

echo "Generator (jednokierunkowy):\n";
foreach (generateIds() as $id) {
    echo "  id=$id\n";
}

echo "\nFiber (dwukierunkowy):\n";
$status = $bidirectional->start();
echo "  Fiber gotowy: $status\n";

foreach (['hel', 'lo', ' wor', 'ld'] as $chunk) {
    $status = $bidirectional->resume($chunk);
    echo "  Wysłano '$chunk', status: $status\n";
}

$bidirectional->resume(null); // zakończ
echo "  Wynik: " . $bidirectional->getReturn() . "\n\n";

// --- Fiber z obsługą błędów ---
echo "--- Fiber z throw() ---\n";

$errorHandlingFiber = new Fiber(function(): void {
    try {
        echo "  Fiber: czekam na dane...\n";
        $data = Fiber::suspend();
        echo "  Fiber: otrzymałem '$data'\n";

        $data2 = Fiber::suspend();
        echo "  Fiber: ten kod nie wykona się\n";
    } catch (\RuntimeException $e) {
        echo "  Fiber: złapałem wyjątek: " . $e->getMessage() . "\n";
        Fiber::suspend('error_handled');
    }
});

$errorHandlingFiber->start();
$errorHandlingFiber->resume('poprawne dane');
// Zamiast resume — rzuć wyjątek do fibra
$result = $errorHandlingFiber->throw(new \RuntimeException("Nieoczekiwany błąd!"));
echo "  Main: fiber dał '$result'\n";
