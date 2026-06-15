<?php declare(strict_types=1);
// Wymaga: PHP 8.1+

echo "=== PHP 8.1: Pure Enum (bez backing value) ===\n\n";

// Pure enum — tylko nazwy, bez przypisanej wartości
enum Direction {
    case North;
    case South;
    case East;
    case West;
}

enum Suit {
    case Hearts;
    case Diamonds;
    case Clubs;
    case Spades;
}

// Enum cases są singletonami — porównanie ===
$d1 = Direction::North;
$d2 = Direction::North;
$d3 = Direction::South;
echo "North === North: " . ($d1 === $d2 ? 'true' : 'false') . "\n";
echo "North === South: " . ($d1 === $d3 ? 'true' : 'false') . "\n\n";

// Enum jako typ parametru — type-safe
function rotate(Direction $dir): Direction {
    return match($dir) {
        Direction::North => Direction::East,
        Direction::East  => Direction::South,
        Direction::South => Direction::West,
        Direction::West  => Direction::North,
    };
}

$dir = Direction::North;
echo "Rotacja: ";
for ($i = 0; $i < 5; $i++) {
    echo $dir->name . " → ";
    $dir = rotate($dir);
}
echo $dir->name . "\n\n";

// Enum z metodami — metody mogą używać $this
enum Status {
    case Active;
    case Inactive;
    case Suspended;
    case Deleted;

    public function label(): string {
        return match($this) {
            self::Active    => 'Aktywny',
            self::Inactive  => 'Nieaktywny',
            self::Suspended => 'Zawieszony',
            self::Deleted   => 'Usunięty',
        };
    }

    public function color(): string {
        return match($this) {
            self::Active    => 'green',
            self::Inactive  => 'gray',
            self::Suspended => 'orange',
            self::Deleted   => 'red',
        };
    }

    public function canLogin(): bool {
        return $this === self::Active;
    }

    // Stałe wewnątrz enum
    const DEFAULT = self::Active;
}

echo "--- Status enum ---\n";
foreach (Status::cases() as $status) {
    echo sprintf(
        "  %-12s → %-14s [%s] canLogin=%s\n",
        $status->name,
        $status->label(),
        $status->color(),
        $status->canLogin() ? 'tak' : 'nie'
    );
}

echo "\nDomyślny status: " . Status::DEFAULT->name . "\n\n";

// Enum implementuje interfejs
interface HasDescription {
    public function describe(): string;
}

enum Permission implements HasDescription {
    case Read;
    case Write;
    case Delete;
    case Admin;

    public function describe(): string {
        return match($this) {
            self::Read   => "Tylko odczyt danych",
            self::Write  => "Odczyt i zapis danych",
            self::Delete => "Odczyt, zapis i usuwanie",
            self::Admin  => "Pełny dostęp administracyjny",
        };
    }

    public function includes(Permission $other): bool {
        $hierarchy = [
            self::Read->name   => 0,
            self::Write->name  => 1,
            self::Delete->name => 2,
            self::Admin->name  => 3,
        ];
        return $hierarchy[$this->name] >= $hierarchy[$other->name];
    }
}

echo "--- Permission enum ---\n";
foreach (Permission::cases() as $perm) {
    echo "  {$perm->name}: " . $perm->describe() . "\n";
}

echo "\nCzy Admin includes Read? " . (Permission::Admin->includes(Permission::Read) ? 'tak' : 'nie') . "\n";
echo "Czy Read  includes Write? " . (Permission::Read->includes(Permission::Write) ? 'tak' : 'nie') . "\n";

// Enum w tablicy i JSON (cases zwracają EnumUnitCase[])
echo "\n--- Serializacja ---\n";
$allPermissions = array_map(fn($p) => $p->name, Permission::cases());
echo "Wszystkie uprawnienia: " . implode(', ', $allPermissions) . "\n";

// Enum w match (wyczerpujące — brak default = błąd jeśli brakuje case)
$userPermission = Permission::Write;
$canDelete = match($userPermission) {
    Permission::Read              => false,
    Permission::Write             => false,
    Permission::Delete            => true,
    Permission::Admin             => true,
};
echo "Użytkownik Write może usuwać: " . ($canDelete ? 'tak' : 'nie') . "\n";
