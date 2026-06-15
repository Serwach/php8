<?php declare(strict_types=1);
// Wymaga: PHP 8.3+

echo "=== PHP 8.3: Podsumowanie — wszystkie nowości razem ===\n\n";

// --- Typed constants w interfejsie serwisu ---
interface SearchServiceInterface {
    public const int    MAX_RESULTS     = 100;
    public const int    DEFAULT_PAGE    = 1;
    public const int    DEFAULT_LIMIT   = 20;
    public const string DEFAULT_SORT    = 'relevance';
    public const float  MIN_SCORE       = 0.5;
}

// --- #[Override] zapewnia poprawne nadpisanie ---
abstract class AbstractSearchService implements SearchServiceInterface {
    abstract public function search(string $query, array $options = []): array;

    public function paginate(string $query, int $page = self::DEFAULT_PAGE, int $limit = self::DEFAULT_LIMIT): array {
        $results = $this->search($query);
        $offset  = ($page - 1) * $limit;
        return array_slice($results, $offset, $limit);
    }
}

class ProductSearchService extends AbstractSearchService {
    private array $products;

    public function __construct() {
        // Generujemy testowe dane
        $skus = ['LAPTOP', 'MOUSE', 'KEYBOARD', 'MONITOR', 'LAPTOP-PRO', 'GAMING-MOUSE'];
        $this->products = array_map(fn($i, $sku) => [
            'id'    => $i + 1,
            'sku'   => $sku,
            'name'  => "Produkt $sku",
            'price' => ($i + 1) * 49.99,
            'score' => round(mt_rand(50, 100) / 100, 2),
        ], array_keys($skus), $skus);
    }

    #[\Override]
    public function search(string $query, array $options = []): array {
        $minScore = $options['min_score'] ?? self::MIN_SCORE;
        $maxResults = min($options['limit'] ?? self::MAX_RESULTS, self::MAX_RESULTS);

        // json_validate() do walidacji opcji jeśli przekazane jako JSON
        if (isset($options['filter_json'])) {
            if (!json_validate($options['filter_json'])) {
                throw new \InvalidArgumentException("Nieprawidłowy JSON w filter_json");
            }
        }

        $results = array_filter(
            $this->products,
            fn($p) => $p['score'] >= $minScore
                   && (empty($query) || str_contains(strtolower($p['name']), strtolower($query)))
        );

        usort($results, fn($a, $b) => $b['score'] <=> $a['score']);
        return array_slice(array_values($results), 0, $maxResults);
    }
}

// --- Dynamic constant fetch dla konfiguracji ---
echo "--- Dynamic constant fetch ---\n";

class SearchConfig {
    public const int    LIMIT_SMALL  = 5;
    public const int    LIMIT_MEDIUM = 20;
    public const int    LIMIT_LARGE  = 100;
}

$limitName = 'LIMIT_MEDIUM';
$limit = SearchConfig::{$limitName};
echo "Limit '$limitName': $limit wyników\n\n";

// --- mb_str_pad do formatowania wyników ---
function formatResults(array $results): void {
    $colSku   = 15;
    $colName  = 25;
    $colPrice = 10;
    $colScore = 8;

    $line = mb_str_pad('', $colSku + $colName + $colPrice + $colScore + 3, '─');
    echo $line . "\n";
    echo mb_str_pad('SKU', $colSku) . ' '
       . mb_str_pad('Nazwa', $colName) . ' '
       . mb_str_pad('Cena', $colPrice) . ' '
       . mb_str_pad('Score', $colScore) . "\n";
    echo $line . "\n";

    foreach ($results as $r) {
        $price = number_format($r['price'], 2) . ' PLN';
        echo mb_str_pad($r['sku'], $colSku) . ' '
           . mb_str_pad($r['name'], $colName) . ' '
           . mb_str_pad($price, $colPrice) . ' '
           . mb_str_pad((string)$r['score'], $colScore) . "\n";
    }
    echo $line . "\n";
}

// --- json_validate przed parsowaniem ---
echo "--- json_validate: walidacja filter_json ---\n";
$validFilter   = '{"category": "electronics", "min_price": 100}';
$invalidFilter = '{"category: broken json}';

echo "Poprawny filtr:   " . (json_validate($validFilter) ? 'valid ✓' : 'invalid') . "\n";
echo "Uszkodzony filtr: " . (json_validate($invalidFilter) ? 'valid' : 'invalid ✗') . "\n\n";

// --- Wyszukiwanie ---
$service = new ProductSearchService();

echo "--- Wyniki wyszukiwania 'laptop' ---\n";
$results = $service->search('laptop', ['min_score' => 0.0]);
formatResults($results);

echo "\n--- Paginacja (strona 1, limit=" . SearchServiceInterface::DEFAULT_LIMIT . ") ---\n";
$page1 = $service->paginate('', page: 1, limit: SearchServiceInterface::DEFAULT_LIMIT);
formatResults($page1);

// --- datetime exceptions w walidacji dat w filtrach ---
echo "\n--- DateTime exceptions w filtrach dat ---\n";

function parseFilterDate(string $dateStr): ?string {
    try {
        $dt = new \DateTimeImmutable($dateStr);
        return $dt->format('Y-m-d');
    } catch (\DateMalformedStringException $e) {
        echo "  Nieprawidłowa data w filtrze: '$dateStr'\n";
        return null;
    } catch (\DateException $e) {
        echo "  Błąd daty: '$dateStr' — " . $e->getMessage() . "\n";
        return null;
    }
}

$filterDates = ['2025-01-01', '2025-13-01', 'last week', '2025-08-32'];
foreach ($filterDates as $d) {
    $parsed = parseFilterDate($d);
    if ($parsed !== null) {
        echo "  '$d' → $parsed ✓\n";
    }
}
