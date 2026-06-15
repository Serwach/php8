<?php declare(strict_types=1);
// Wymaga: PHP 8.2+

echo "=== PHP 8.2: Podsumowanie — wszystkie nowości razem ===\n\n";

// Łączymy: readonly class, DNF types, standalone types, SensitiveParameter,
//          AllowDynamicProperties, constants in traits, Random extension

// --- Interfejsy ---
interface Validatable {
    public function isValid(): bool;
    public function getErrors(): array;
}

interface Persistable {
    public function toArray(): array;
}

// --- Trait z stałymi (PHP 8.2) ---
trait HasValidationRules {
    public const RULE_MIN_LENGTH = 2;
    public const RULE_MAX_LENGTH = 255;
    public const RULE_MIN_PRICE  = 0.01;
    public const RULE_MAX_PRICE  = 999_999.99;

    private array $validationErrors = [];

    protected function addValidationError(string $field, string $msg): void {
        $this->validationErrors[$field][] = $msg;
    }

    protected function clearErrors(): void {
        $this->validationErrors = [];
    }
}

// --- Readonly class (PHP 8.2) z walidacją ---
readonly class Price implements Validatable, Persistable {
    public float $net;
    public float $tax;
    public float $gross;

    public function __construct(float $amount, float $taxRate = 0.23) {
        $this->net   = round($amount, 2);
        $this->tax   = round($amount * $taxRate, 2);
        $this->gross = round($amount * (1 + $taxRate), 2);
    }

    public function isValid(): bool {
        return $this->net > 0 && $this->net <= 999_999.99;
    }

    public function getErrors(): array {
        return $this->net <= 0 ? ['amount' => ['Cena musi być dodatnia']] : [];
    }

    public function toArray(): array {
        return ['net' => $this->net, 'tax' => $this->tax, 'gross' => $this->gross];
    }
}

// --- Klasa produktu łącząca wszystkie nowości ---
class Product implements Validatable, Persistable {
    use HasValidationRules;

    // Standalone null type (PHP 8.2) w właściwości przez ?
    private ?string $deletedAt = null;
    private string  $createdAt;

    public function __construct(
        private readonly int    $id,
        private string          $name,
        private Price           $price,
        #[\SensitiveParameter] private string $internalCode = '', // PHP 8.2
    ) {
        $this->createdAt = date('Y-m-d H:i:s');
    }

    public function isValid(): bool {
        $this->clearErrors();

        if (strlen($this->name) < self::RULE_MIN_LENGTH) {
            $this->addValidationError('name', "Nazwa za krótka (min " . self::RULE_MIN_LENGTH . " znaki)");
        }
        if (strlen($this->name) > self::RULE_MAX_LENGTH) {
            $this->addValidationError('name', "Nazwa za długa (max " . self::RULE_MAX_LENGTH . " znaków)");
        }
        if (!$this->price->isValid()) {
            $this->addValidationError('price', "Nieprawidłowa cena");
        }

        return empty($this->validationErrors);
    }

    public function getErrors(): array { return $this->validationErrors; }

    public function toArray(): array {
        return [
            'id'         => $this->id,
            'name'       => $this->name,
            'price'      => $this->price->toArray(),
            'created_at' => $this->createdAt,
            'deleted_at' => $this->deletedAt,
            // internalCode celowo POMINIĘTY — wrażliwe dane
        ];
    }

    // DNF type (PHP 8.2) — zwraca (Validatable&Persistable)|null
    public function getPriceObject(): (Validatable&Persistable)|null {
        return $this->price->isValid() ? $this->price : null;
    }
}

// --- Random extension (PHP 8.2) do generowania SKU ---
function generateSku(string $prefix, int $seed = 0): string {
    $engine = $seed > 0
        ? new \Random\Engine\Mt19937($seed)
        : new \Random\Engine\Xoshiro256StarStar();
    $rng    = new \Random\Randomizer($engine);
    $suffix = strtoupper(bin2hex($rng->getBytes(3)));
    return "$prefix-$suffix";
}

// --- Demonstracja ---
echo "--- Readonly class + trait constants ---\n";
$price1 = new Price(99.99);
$price2 = new Price(0.0);   // niepoprawna cena

echo "Cena 1: " . json_encode($price1->toArray()) . "\n";
echo "Cena 1 valid: " . ($price1->isValid() ? 'tak' : 'nie') . "\n";
echo "Cena 2 valid: " . ($price2->isValid() ? 'tak' : 'nie') . "\n\n";

echo "--- Walidacja produktu ---\n";
$products = [
    new Product(1, 'Laptop Pro',  new Price(2999.99), internalCode: 'INT-001-SECRET'),
    new Product(2, 'X',           new Price(49.99),   internalCode: 'INT-002-SECRET'), // za krótka nazwa
    new Product(3, 'Monitor QHD', new Price(-1.0),    internalCode: 'INT-003-SECRET'), // zła cena
];

foreach ($products as $p) {
    $valid = $p->isValid();
    echo "  Product #{$p->toArray()['id']}: " . ($valid ? 'VALID ✓' : 'INVALID ✗') . "\n";
    if (!$valid) {
        foreach ($p->getErrors() as $field => $errors) {
            echo "    $field: " . implode(', ', $errors) . "\n";
        }
    }
}

echo "\n--- DNF type w działaniu ---\n";
foreach ($products as $p) {
    $priceObj = $p->getPriceObject(); // zwraca (Validatable&Persistable)|null
    if ($priceObj !== null) {
        // Mamy dostęp do obu interfejsów
        echo "  Cena valid=" . ($priceObj->isValid() ? 'tak' : 'nie')
            . ", data=" . json_encode($priceObj->toArray()) . "\n";
    } else {
        echo "  Cena: null (nieprawidłowa)\n";
    }
}

echo "\n--- Random extension: generowanie SKU ---\n";
for ($i = 1; $i <= 5; $i++) {
    echo "  " . generateSku('PROD') . "\n";
}
// Deterministyczne:
echo "  Deterministyczne (seed=42): " . generateSku('TEST', 42) . "\n";
echo "  Deterministyczne (seed=42): " . generateSku('TEST', 42) . " (identyczne)\n";
