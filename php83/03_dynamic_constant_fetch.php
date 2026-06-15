<?php declare(strict_types=1);
// Wymaga: PHP 8.3+

echo "=== PHP 8.3: Dynamic Class Constant Fetch ===\n\n";

// PHP 8.3 — można użyć zmiennej jako nazwy stałej: ClassName::{$varName}
// Przed 8.3: constant(ClassName::class . '::' . $name) — brzydkie i wolne

// --- Podstawowa składnia ---
echo "--- Podstawowa składnia ---\n";

class OrderStatus {
    public const string PENDING    = 'pending';
    public const string PROCESSING = 'processing';
    public const string SHIPPED    = 'shipped';
    public const string COMPLETE   = 'complete';
    public const string CANCELED   = 'canceled';
}

// Stary sposób (PHP < 8.3)
$constName = 'PENDING';
$oldWay = constant('OrderStatus::' . $constName);

// PHP 8.3 — czytelne i szybkie
$newWay = OrderStatus::{$constName};

echo "Stary:  $oldWay\n";
echo "Nowy:   $newWay\n";
echo "Równe:  " . ($oldWay === $newWay ? 'tak' : 'nie') . "\n\n";

// --- Dynamiczne pobieranie wielu stałych ---
echo "--- Pobieranie stałych dynamicznie ---\n";

$statuses = ['PENDING', 'PROCESSING', 'SHIPPED', 'COMPLETE', 'CANCELED'];
foreach ($statuses as $name) {
    $value = OrderStatus::{$name};
    echo "  OrderStatus::$name = '$value'\n";
}

// --- Praktyczny use case: tłumaczenia statusów ---
echo "\n--- Tłumaczenia na podstawie stałej ---\n";

class StatusTranslator {
    private const array LABELS = [
        OrderStatus::PENDING    => 'Oczekuje na płatność',
        OrderStatus::PROCESSING => 'W realizacji',
        OrderStatus::SHIPPED    => 'Wysłane',
        OrderStatus::COMPLETE   => 'Zakończone',
        OrderStatus::CANCELED   => 'Anulowane',
    ];

    public function translate(string $statusConstName): string {
        $value = OrderStatus::{$statusConstName}; // dynamiczne pobranie
        return self::LABELS[$value] ?? "Nieznany status: $statusConstName";
    }
}

$translator = new StatusTranslator();
foreach (['PENDING', 'SHIPPED', 'COMPLETE', 'UNKNOWN_STATUS'] as $const) {
    try {
        echo "  $const → " . $translator->translate($const) . "\n";
    } catch (\Error $e) {
        echo "  $const → BŁĄD: " . $e->getMessage() . "\n";
    }
}

// --- Dynamiczne stałe z enumów ---
echo "\n--- Dynamic fetch z Enum ---\n";

enum Color: string {
    case Red   = '#FF0000';
    case Green = '#00FF00';
    case Blue  = '#0000FF';

    public const string DEFAULT = 'Red';
}

$colorName = 'Green';
$color     = Color::{$colorName}; // zwraca Color::Green (EnumCase)
echo "Color::Green = " . $color->value . "\n";

// Z stałą z enuma
$defaultName  = Color::DEFAULT;
$defaultColor = Color::{$defaultName};
echo "Domyślny kolor: {$defaultColor->name} = {$defaultColor->value}\n\n";

// --- Dynamiczne stałe w pętli konfiguracyjnej ---
echo "--- Budowanie konfiguracji z dynamicznych stałych ---\n";

class HttpStatus {
    public const int OK                = 200;
    public const int CREATED           = 201;
    public const int NO_CONTENT        = 204;
    public const int BAD_REQUEST       = 400;
    public const int UNAUTHORIZED      = 401;
    public const int FORBIDDEN         = 403;
    public const int NOT_FOUND         = 404;
    public const int INTERNAL_ERROR    = 500;
}

// Mapowanie z zewnętrznej konfiguracji (np. z pliku JSON)
$routeConfig = [
    ['path' => '/api/products',    'success' => 'OK',      'create' => 'CREATED'],
    ['path' => '/api/orders',      'success' => 'OK',      'create' => 'CREATED'],
    ['path' => '/api/auth/logout', 'success' => 'NO_CONTENT', 'create' => null],
];

foreach ($routeConfig as $route) {
    $successCode = HttpStatus::{$route['success']};
    $createCode  = $route['create'] !== null ? HttpStatus::{$route['create']} : null;

    echo "  {$route['path']}: GET={$successCode}"
        . ($createCode !== null ? ", POST={$createCode}" : "") . "\n";
}

// --- Dynamiczne stałe z self i static ---
echo "\n--- Dynamic fetch z self i static ---\n";

class BaseConfig {
    public const string ENV  = 'production';
    public const int    PORT = 80;
}

class DevConfig extends BaseConfig {
    public const string ENV  = 'development';
    public const int    PORT = 8080;
}

function readConfig(string $class, string $key): mixed {
    return $class::{$key}; // działa z pełną nazwą klasy jako string
}

echo "BaseConfig::ENV  = " . readConfig(BaseConfig::class, 'ENV') . "\n";
echo "DevConfig::ENV   = " . readConfig(DevConfig::class, 'ENV') . "\n";
echo "DevConfig::PORT  = " . readConfig(DevConfig::class, 'PORT') . "\n";
