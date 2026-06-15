<?php declare(strict_types=1);
// Wymaga: PHP 8.0+

echo "=== PHP 8.0: Throw jako wyrażenie ===\n\n";

// Przed PHP 8.0 — throw był instrukcją (statement), nie wyrażeniem
// Nie można go było użyć w: ??, &&, ||, wyrażeniach warunkowych, arrow functions

// --- 1. Throw z operatorem null coalescing (??) ---
echo "--- Null coalescing + throw ---\n";

function findUserById(int $id): array {
    $users = [1 => ['name' => 'Jan'], 2 => ['name' => 'Anna']];
    return $users[$id] ?? throw new \InvalidArgumentException("User $id not found");
}

try {
    $user = findUserById(1);
    echo "Znaleziono: {$user['name']}\n";

    $missing = findUserById(99);
} catch (\InvalidArgumentException $e) {
    echo "Błąd: " . $e->getMessage() . "\n";
}

// --- 2. Throw w wyrażeniu warunkowym (ternary) ---
echo "\n--- Throw w ternary ---\n";

function validateAge(int $age): int {
    return $age >= 0 && $age <= 150
        ? $age
        : throw new \RangeException("Nieprawidłowy wiek: $age");
}

foreach ([25, -5, 200] as $age) {
    try {
        echo "Wiek $age: " . validateAge($age) . " — OK\n";
    } catch (\RangeException $e) {
        echo "Wiek $age: " . $e->getMessage() . "\n";
    }
}

// --- 3. Throw w arrow function ---
echo "\n--- Throw w arrow function ---\n";

$parsePositive = fn(string $value): int =>
    is_numeric($value) && (int)$value > 0
        ? (int)$value
        : throw new \InvalidArgumentException("Oczekiwano liczby dodatniej, dostano: '$value'");

$inputs = ['42', '-7', 'abc', '100'];
foreach ($inputs as $input) {
    try {
        echo "  parse('$input') = " . $parsePositive($input) . "\n";
    } catch (\InvalidArgumentException $e) {
        echo "  parse('$input') = BŁĄD: " . $e->getMessage() . "\n";
    }
}

// --- 4. Throw w operatorach logicznych (&& / ||) ---
echo "\n--- Throw w && i || ---\n";

function checkPermission(string $user, string $action): bool {
    $permissions = [
        'admin'  => ['read', 'write', 'delete'],
        'editor' => ['read', 'write'],
        'viewer' => ['read'],
    ];

    isset($permissions[$user])
        || throw new \RuntimeException("Nieznany użytkownik: $user");

    in_array($action, $permissions[$user], true)
        || throw new \RuntimeException("Użytkownik '$user' nie ma uprawnień do: $action");

    return true;
}

$cases = [
    ['admin',  'delete'],
    ['editor', 'read'],
    ['editor', 'delete'],
    ['ghost',  'read'],
];

foreach ($cases as [$user, $action]) {
    try {
        checkPermission($user, $action);
        echo "  $user → $action: OK\n";
    } catch (\RuntimeException $e) {
        echo "  $user → $action: " . $e->getMessage() . "\n";
    }
}

// --- 5. Throw z assertem (guard pattern) ---
echo "\n--- Guard pattern z throw ---\n";

function requireNonEmpty(string $value, string $field): string {
    return $value !== ''
        ? $value
        : throw new \InvalidArgumentException("Pole '$field' nie może być puste");
}

$data = ['email' => '', 'name' => 'Jan'];

try {
    $email = requireNonEmpty($data['email'], 'email');
    echo "Email: $email\n";
} catch (\InvalidArgumentException $e) {
    echo "Walidacja: " . $e->getMessage() . "\n";
}

try {
    $name = requireNonEmpty($data['name'], 'name');
    echo "Imię: $name — OK\n";
} catch (\InvalidArgumentException $e) {
    echo "Walidacja: " . $e->getMessage() . "\n";
}
