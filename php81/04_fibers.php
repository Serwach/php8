<?php declare(strict_types=1);
// Wymaga: PHP 8.1+

echo "=== PHP 8.1: Fibers (Korutyny) ===\n\n";

// Fiber — "lekki wątek" z możliwością zawieszenia i wznowienia wykonania
// WAŻNE: PHP jest jednowątkowy — Fibers to cooperative multitasking (NIE równoległość)
// Zastosowanie: event loops (ReactPHP, Revolt, Amphp)

// --- Podstawy ---
echo "--- Podstawowy cykl życia Fibra ---\n";
// new → start() → suspend() → resume() → zakończenie → getReturn()

$fiber = new Fiber(function(): string {
    echo "  [Fiber] Uruchomiony\n";

    $msg1 = Fiber::suspend('yield-1');  // zatrzymaj, przekaż 'yield-1' do start()
    echo "  [Fiber] Wznowiony z: $msg1\n";

    $msg2 = Fiber::suspend('yield-2');  // zatrzymaj, przekaż 'yield-2' do resume()
    echo "  [Fiber] Wznowiony z: $msg2\n";

    return 'done!'; // wartość zwracana przez getReturn()
});

$val1 = $fiber->start();          // uruchamia fiber, zatrzymuje przy suspend()
echo "[Main] Fiber dał: $val1\n";

$val2 = $fiber->resume('hello');  // wznawia, $msg1 = 'hello'
echo "[Main] Fiber dał: $val2\n";

$fiber->resume('world');          // wznawia, $msg2 = 'world', fiber kończy
echo "[Main] Fiber zakończony: " . $fiber->getReturn() . "\n";
echo "[Main] Fiber terminated: " . ($fiber->isTerminated() ? 'tak' : 'nie') . "\n\n";

// --- Stany Fibra ---
echo "--- Stany Fibra ---\n";
$f = new Fiber(function(): void {
    Fiber::suspend();
    Fiber::suspend();
});

echo "created:    started=" . ($f->isStarted() ? 'T' : 'F')
    . " suspended=" . ($f->isSuspended() ? 'T' : 'F')
    . " running=" . ($f->isRunning() ? 'T' : 'F')
    . " terminated=" . ($f->isTerminated() ? 'T' : 'F') . "\n";

$f->start();
echo "suspended:  started=" . ($f->isStarted() ? 'T' : 'F')
    . " suspended=" . ($f->isSuspended() ? 'T' : 'F') . "\n";

$f->resume();
echo "suspended2: suspended=" . ($f->isSuspended() ? 'T' : 'F') . "\n";

$f->resume();
echo "terminated: terminated=" . ($f->isTerminated() ? 'T' : 'F') . "\n\n";

// --- Praktyczny przykład: prosty Task Scheduler ---
echo "--- Prosty Task Scheduler (cooperative multitasking) ---\n";

class Scheduler {
    /** @var Fiber[] */
    private array $queue = [];

    public function add(Fiber $fiber): void {
        $this->queue[] = $fiber;
    }

    public function run(): void {
        while (!empty($this->queue)) {
            $fiber = array_shift($this->queue);

            if (!$fiber->isStarted()) {
                $fiber->start();
            } elseif ($fiber->isSuspended()) {
                $fiber->resume();
            }

            // Jeśli fiber jeszcze żyje — wróć na koniec kolejki
            if (!$fiber->isTerminated()) {
                $this->queue[] = $fiber;
            }
        }
    }
}

function makeTask(string $name, int $steps): Fiber {
    return new Fiber(function() use ($name, $steps): void {
        for ($i = 1; $i <= $steps; $i++) {
            echo "  [$name] krok $i/$steps\n";
            Fiber::suspend(); // oddaj sterowanie schedulerowi
        }
        echo "  [$name] ZAKOŃCZONE\n";
    });
}

$scheduler = new Scheduler();
$scheduler->add(makeTask('Task-A', 3));
$scheduler->add(makeTask('Task-B', 2));
$scheduler->add(makeTask('Task-C', 4));

$scheduler->run();

echo "\n--- Fiber z obsługą wyjątków ---\n";
$fiberWithError = new Fiber(function(): void {
    try {
        Fiber::suspend('przed błędem');
        throw new \RuntimeException("Błąd wewnątrz fibra");
    } catch (\RuntimeException $e) {
        Fiber::suspend("złapano: " . $e->getMessage());
    }
});

$r1 = $fiberWithError->start();
echo "Otrzymano: $r1\n";

// Można też wrzucić wyjątek do fibra z zewnątrz:
// $fiber->throw(new \Exception("z zewnątrz"));

$r2 = $fiberWithError->resume();
echo "Otrzymano: $r2\n";
