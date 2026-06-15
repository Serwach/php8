<?php declare(strict_types=1);
// Wymaga: PHP 8.1+

echo "=== PHP 8.1: Explicit octal notation + Enum::cases() + inne ===\n\n";

// --- Explicit octal notation (0o prefix) ---
echo "--- Explicit octal notation ---\n";

// Stary styl — mylące (wygląda jak int z wiodącym zerem, działa jak oktal)
$permOld = 0755;

// PHP 8.1 — jawny, czytelny prefix 0o
$permRead    = 0o444;  // r--r--r--
$permReadEx  = 0o555;  // r-xr-xr-x
$permStandard = 0o644; // rw-r--r--
$permFull    = 0o755;  // rwxr-xr-x
$permPrivate = 0o600;  // rw-------

// Porównanie
echo "0755 (stary) = 0o755 (nowy)? " . (0755 === 0o755 ? 'tak' : 'nie') . "\n";

$perms = [
    '0o444' => $permRead,
    '0o555' => $permReadEx,
    '0o644' => $permStandard,
    '0o755' => $permFull,
    '0o600' => $permPrivate,
];

function octalToRwx(int $perm): string {
    $bits = '';
    for ($i = 8; $i >= 0; $i--) {
        $chars = ['r', 'w', 'x'];
        $bits .= ($perm >> $i & 1) ? $chars[2 - ($i % 3)] : '-';
    }
    return $bits;
}

foreach ($perms as $notation => $value) {
    printf("  %s = %04o = %d = %s\n", $notation, $value, $value, octalToRwx($value));
}

// --- Enum::cases() — zwraca wszystkie case'y ---
echo "\n--- Enum::cases() ---\n";

enum Color: string {
    case Red   = '#FF0000';
    case Green = '#00FF00';
    case Blue  = '#0000FF';
    case Black = '#000000';
    case White = '#FFFFFF';

    public function rgb(): array {
        return [
            'r' => hexdec(substr($this->value, 1, 2)),
            'g' => hexdec(substr($this->value, 3, 2)),
            'b' => hexdec(substr($this->value, 5, 2)),
        ];
    }

    public function isLight(): bool {
        $rgb = $this->rgb();
        // Relative luminance
        $luminance = 0.299 * $rgb['r'] + 0.587 * $rgb['g'] + 0.114 * $rgb['b'];
        return $luminance > 128;
    }
}

// cases() → UnitEnum[] lub BackedEnum[]
$allColors = Color::cases();
echo "Wszystkie kolory (" . count($allColors) . "):\n";
foreach ($allColors as $color) {
    $rgb   = $color->rgb();
    $light = $color->isLight() ? 'jasny' : 'ciemny';
    echo "  {$color->name}: {$color->value} rgb({$rgb['r']},{$rgb['g']},{$rgb['b']}) [$light]\n";
}

// Generowanie listy dla select-a HTML
echo "\nOpcje dla <select>:\n";
foreach (Color::cases() as $case) {
    echo "  <option value=\"{$case->value}\">{$case->name}</option>\n";
}

// --- Enum w tablicy jako klucz przez name/value ---
echo "\n--- Enum w konfiguracji ---\n";

enum Environment: string {
    case Development = 'dev';
    case Staging     = 'staging';
    case Production  = 'prod';
}

// Enum jako klucz tablicy (przez ->name lub ->value)
$configs = [];
foreach (Environment::cases() as $env) {
    $configs[$env->value] = [
        'debug'     => $env === Environment::Development,
        'cache_ttl' => match($env) {
            Environment::Development => 0,
            Environment::Staging     => 300,
            Environment::Production  => 3600,
        },
        'log_level' => match($env) {
            Environment::Development => 'debug',
            Environment::Staging     => 'info',
            Environment::Production  => 'error',
        },
    ];
}

$currentEnv = Environment::Staging;
$cfg = $configs[$currentEnv->value];
echo "Środowisko: {$currentEnv->name}\n";
echo "  debug:     " . ($cfg['debug'] ? 'true' : 'false') . "\n";
echo "  cache_ttl: {$cfg['cache_ttl']}s\n";
echo "  log_level: {$cfg['log_level']}\n";

// --- Enum count i odwrócenie ---
echo "\n--- Operacje na cases() ---\n";
$count = count(Environment::cases());
echo "Liczba środowisk: $count\n";

// Mapa name → instance
$byName = array_combine(
    array_map(fn($e) => $e->name, Environment::cases()),
    Environment::cases()
);
echo "Dostęp przez name: " . $byName['Production']->value . "\n";

// Mapa value → instance (to robi from(), ale można też ręcznie)
$byValue = array_combine(
    array_map(fn($e) => $e->value, Environment::cases()),
    Environment::cases()
);
echo "Dostęp przez value 'dev': " . $byValue['dev']->name . "\n";
