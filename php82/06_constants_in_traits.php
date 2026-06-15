<?php declare(strict_types=1);
// Wymaga: PHP 8.2+

echo "=== PHP 8.2: Constants in Traits ===\n\n";

// PHP 8.2 — traity mogą definiować stałe
// Przed 8.2: stałe w traitach były niemożliwe

// --- Trait ze stałymi ---
trait HasTimestamps {
    // Stałe w traicie
    public const    CREATED_AT = 'created_at';
    public const    UPDATED_AT = 'updated_at';
    protected const DELETED_AT = 'deleted_at';

    private ?string $createdAt = null;
    private ?string $updatedAt = null;

    public function touch(): void {
        $now = date('Y-m-d H:i:s');
        if ($this->createdAt === null) {
            $this->createdAt = $now;
        }
        $this->updatedAt = $now;
    }

    public function getTimestamps(): array {
        return [
            self::CREATED_AT => $this->createdAt,
            self::UPDATED_AT => $this->updatedAt,
        ];
    }
}

trait HasSoftDelete {
    protected const SOFT_DELETE_FIELD = 'deleted_at';
    private ?string $deletedAt = null;

    public function softDelete(): void {
        $this->deletedAt = date('Y-m-d H:i:s');
    }

    public function restore(): void {
        $this->deletedAt = null;
    }

    public function isDeleted(): bool {
        return $this->deletedAt !== null;
    }

    public function getDeletedAt(): ?string {
        return $this->deletedAt;
    }
}

trait HasValidation {
    public const RULE_REQUIRED  = 'required';
    public const RULE_EMAIL     = 'email';
    public const RULE_MIN       = 'min';
    public const RULE_MAX       = 'max';

    private array $errors = [];

    public function addError(string $field, string $message): void {
        $this->errors[$field][] = $message;
    }

    public function hasErrors(): bool {
        return !empty($this->errors);
    }

    public function getErrors(): array {
        return $this->errors;
    }

    public function validate(array $rules, array $data): bool {
        $this->errors = [];
        foreach ($rules as $field => $rule) {
            $value = $data[$field] ?? null;
            switch ($rule) {
                case self::RULE_REQUIRED:
                    if (empty($value)) $this->addError($field, "$field jest wymagane");
                    break;
                case self::RULE_EMAIL:
                    if ($value && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                        $this->addError($field, "$field musi być prawidłowym emailem");
                    }
                    break;
            }
        }
        return !$this->hasErrors();
    }
}

// --- Klasy używające traitów ---
class User {
    use HasTimestamps, HasSoftDelete, HasValidation;

    public function __construct(
        private int    $id,
        private string $email,
        private string $name,
    ) {
        $this->touch();
    }
}

class Product {
    use HasTimestamps, HasSoftDelete;

    public function __construct(
        private int    $id,
        private string $sku,
        private float  $price,
    ) {
        $this->touch();
    }
}

// --- Dostęp do stałych przez klasę ---
echo "--- Dostęp do stałych z traita ---\n";

// Stałe są dostępne przez klasę używającą traitu
echo "User::CREATED_AT = '"  . User::CREATED_AT . "'\n";
echo "User::UPDATED_AT = '"  . User::UPDATED_AT . "'\n";
echo "User::RULE_REQUIRED = '" . User::RULE_REQUIRED . "'\n\n";

// --- Użycie timestamps ---
echo "--- HasTimestamps ---\n";
$user = new User(1, 'jan@example.com', 'Jan Kowalski');
echo "Timestamps: " . json_encode($user->getTimestamps()) . "\n";
// Krótka pauza symulowana przez zmianę czasu (w demo pomijamy sleep)
$user->touch(); // aktualizuje updatedAt
echo "Timestamps (po touch): " . json_encode($user->getTimestamps()) . "\n\n";

// --- Soft delete ---
echo "--- HasSoftDelete ---\n";
$product = new Product(1, 'LAPTOP', 2999.99);
echo "Usunięty: " . ($product->isDeleted() ? 'tak' : 'nie') . "\n";

$product->softDelete();
echo "Po softDelete: " . ($product->isDeleted() ? 'tak' : 'nie') . "\n";
echo "DeletedAt: " . $product->getDeletedAt() . "\n";

$product->restore();
echo "Po restore: " . ($product->isDeleted() ? 'tak' : 'nie') . "\n\n";

// --- Walidacja ---
echo "--- HasValidation ---\n";
$valid = $user->validate(
    [
        'email' => User::RULE_EMAIL,
        'name'  => User::RULE_REQUIRED,
    ],
    ['email' => 'invalid-email', 'name' => '']
);

echo "Poprawne dane: " . ($valid ? 'tak' : 'nie') . "\n";
echo "Błędy: " . json_encode($user->getErrors(), JSON_UNESCAPED_UNICODE) . "\n\n";

$valid2 = $user->validate(
    ['email' => User::RULE_EMAIL, 'name' => User::RULE_REQUIRED],
    ['email' => 'jan@example.com', 'name' => 'Jan']
);
echo "Poprawne dane 2: " . ($valid2 ? 'tak' : 'nie') . "\n";
