<?php declare(strict_types=1);
// Wymaga: PHP 8.4+

echo "=== PHP 8.4: Typowane sterowniki PDO ===\n\n";

// PHP 8.4 dodał podklasy PDO per sterownik:
// - \Pdo\Mysql  — MySQL/MariaDB
// - \Pdo\Pgsql  — PostgreSQL
// - \Pdo\Sqlite — SQLite
// - \Pdo\Dblib  — MSSQL (przez dblib)

// Korzyści:
// 1. Lepsze autocomplete w IDE (metody specyficzne dla sterownika)
// 2. Bezpieczeństwo typów przy wstrzykiwaniu
// 3. instanceof sprawdza który sterownik jest używany
// 4. Nowe metody specyficzne dla sterownika

// --- Demonstracja z SQLite (nie wymaga zewnętrznego serwera) ---
echo "--- Pdo\\Sqlite — in-memory database ---\n\n";

// Przed PHP 8.4: new PDO('sqlite::memory:')
// PHP 8.4:       new \Pdo\Sqlite(':memory:')

try {
    $sqlite = new \Pdo\Sqlite(':memory:');
    $sqlite->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);

    echo "Połączono z SQLite in-memory\n";
    echo "Driver: " . $sqlite->getAttribute(\PDO::ATTR_DRIVER_NAME) . "\n";
    echo "instanceof Pdo\\Sqlite: " . ($sqlite instanceof \Pdo\Sqlite ? 'tak ✓' : 'nie') . "\n";
    echo "instanceof PDO:        " . ($sqlite instanceof \PDO ? 'tak ✓' : 'nie') . "\n\n";

    // Tworzenie tabeli i danych
    $sqlite->exec("CREATE TABLE products (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        sku TEXT NOT NULL UNIQUE,
        name TEXT NOT NULL,
        price REAL NOT NULL,
        qty INTEGER NOT NULL DEFAULT 0
    )");

    // Wstawianie danych (prepared statement)
    $insert = $sqlite->prepare("INSERT INTO products (sku, name, price, qty) VALUES (?, ?, ?, ?)");
    $products = [
        ['A001', 'Laptop Pro', 2999.99, 5],
        ['B002', 'Mysz BT',    89.99,   12],
        ['C003', 'Klawiatura', 149.99,  0],
        ['D004', 'Monitor',    899.99,  3],
    ];

    foreach ($products as [$sku, $name, $price, $qty]) {
        $insert->execute([$sku, $name, $price, $qty]);
    }
    echo "Wstawiono " . count($products) . " produktów\n\n";

    // Zapytanie SELECT
    echo "--- SELECT wszystkich produktów ---\n";
    $stmt = $sqlite->query("SELECT * FROM products ORDER BY price DESC");
    $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

    printf("%-6s %-10s %-20s %10s %6s\n", 'ID', 'SKU', 'Nazwa', 'Cena', 'Qty');
    echo str_repeat('─', 58) . "\n";
    foreach ($rows as $row) {
        printf("%-6d %-10s %-20s %10.2f %6d\n",
            $row['id'], $row['sku'], $row['name'], $row['price'], $row['qty']
        );
    }

    // Prepared statement z named params
    echo "\n--- SELECT z filtrami ---\n";
    $filtered = $sqlite->prepare("SELECT sku, name, price FROM products WHERE qty > :minQty AND price < :maxPrice ORDER BY price");
    $filtered->execute([':minQty' => 0, ':maxPrice' => 500.0]);

    echo "Dostępne produkty do 500 PLN:\n";
    while ($row = $filtered->fetch(\PDO::FETCH_ASSOC)) {
        echo "  {$row['sku']}: {$row['name']} — {$row['price']} PLN\n";
    }

    // Transakcja
    echo "\n--- Transakcja ---\n";
    $sqlite->beginTransaction();
    try {
        $sqlite->prepare("UPDATE products SET qty = qty - 1 WHERE sku = 'A001'")->execute();
        $sqlite->prepare("UPDATE products SET qty = qty + 1 WHERE sku = 'A001'")->execute();
        $sqlite->commit();
        echo "Transakcja zatwierdzona ✓\n";
    } catch (\Exception $e) {
        $sqlite->rollBack();
        echo "Transakcja wycofana: " . $e->getMessage() . "\n";
    }

} catch (\PDOException $e) {
    echo "Błąd PDO: " . $e->getMessage() . "\n";
}

// --- Demonstracja typowania sterownika ---
echo "\n--- Type-safe użycie sterownika ---\n";

function queryProducts(\Pdo\Sqlite $db): array {
    $stmt = $db->query("SELECT * FROM products");
    return $stmt->fetchAll(\PDO::FETCH_ASSOC);
}

// Działa z \Pdo\Sqlite
$allProducts = queryProducts($sqlite);
echo "Liczba produktów: " . count($allProducts) . "\n\n";

// Przed PHP 8.4 musieliśmy sprawdzać drivera ręcznie:
// if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'sqlite') throw ...

// PHP 8.4 — system typów PHP to wymusza!
function getSqliteVersion(\Pdo\Sqlite $db): string {
    return $db->query("SELECT sqlite_version()")->fetchColumn();
}

echo "SQLite version: " . getSqliteVersion($sqlite) . "\n";

// --- Hierarchia klas PDO w PHP 8.4 ---
echo "\n--- Hierarchia klas PDO ---\n";
echo "PDO (klasa bazowa)\n";
echo "├── Pdo\\Mysql   (MySQL/MariaDB)\n";
echo "├── Pdo\\Pgsql   (PostgreSQL)\n";
echo "├── Pdo\\Sqlite  (SQLite 3)\n";
echo "└── Pdo\\Dblib   (MSSQL przez dblib)\n\n";

echo "Nowe metody per sterownik (przykład Pdo\\Mysql):\n";
echo "  \$mysql->getWarningCount() — liczba ostrzeżeń po zapytaniu\n";
echo "  \$mysql->getAttribute(PDO::MYSQL_ATTR_SERVER_VERSION) — wersja serwera\n";
