<?php declare(strict_types=1);
// Wymaga: PHP 8.0+

echo "=== PHP 8.0: Nullsafe Operator (?->) ===\n\n";

class Address {
    public function __construct(
        public string  $street,
        public string  $city,
        public ?string $postCode = null,
    ) {}

    public function getCity(): string { return $this->city; }
    public function getPostCode(): ?string { return $this->postCode; }
    public function format(): string {
        return "{$this->street}, {$this->city}" . ($this->postCode ? " {$this->postCode}" : "");
    }
}

class Customer {
    private ?Address $shippingAddress;

    public function __construct(
        public string $name,
        ?Address $address = null,
    ) {
        $this->shippingAddress = $address;
    }

    public function getShippingAddress(): ?Address { return $this->shippingAddress; }
}

class Order {
    public function __construct(
        public int      $id,
        public ?Customer $customer = null,
    ) {}

    public function getCustomer(): ?Customer { return $this->customer; }
}

// Scenariusze
$orderFull  = new Order(1, new Customer('Jan Kowalski', new Address('Marszałkowska 1', 'Warszawa', '00-001')));
$orderNoAddr = new Order(2, new Customer('Anna Nowak'));
$orderNoCust = new Order(3);

// --- Przed PHP 8.0: kaskada if-ów ---
echo "--- Stary styl (if-kaskada) ---\n";
foreach ([$orderFull, $orderNoAddr, $orderNoCust] as $o) {
    $city = null;
    if ($o->getCustomer() !== null) {
        $addr = $o->getCustomer()->getShippingAddress();
        if ($addr !== null) {
            $city = $addr->getCity();
        }
    }
    echo "Order #{$o->id}: " . ($city ?? 'brak miasta') . "\n";
}

echo "\n--- Nullsafe operator (?->) ---\n";
foreach ([$orderFull, $orderNoAddr, $orderNoCust] as $o) {
    // Jeśli którekolwiek ogniowo zwróci null → dalej nie wykonuje, wynik = null
    $city     = $o->getCustomer()?->getShippingAddress()?->getCity();
    $postCode = $o->getCustomer()?->getShippingAddress()?->getPostCode();
    $name     = $o->getCustomer()?->name;

    echo "Order #{$o->id}: klient=" . ($name ?? 'brak')
       . ", miasto=" . ($city ?? 'brak')
       . ", kod=" . ($postCode ?? 'brak') . "\n";
}

echo "\n--- Nullsafe z array access i metodami statycznymi ---\n";

// Nullsafe NIE działa z [] — ale działa z metodami
class Config {
    private static array $data = ['debug' => true, 'version' => '1.0'];

    public static function get(string $key): mixed {
        return self::$data[$key] ?? null;
    }
}

class App {
    public ?Config $config = null;
    public function getConfig(): ?Config { return $this->config; }
}

$app = new App();

// Nullsafe z wywołaniem metody (nie statycznej)
$result = $app->getConfig()?->get('debug');
echo "Config debug (null config): " . var_export($result, true) . "\n";

$app->config = new Config();
$result2 = $app->getConfig()?->get('version');
echo "Config version (real config): $result2\n";

// Nullsafe + operator koalescencji null
$city = $orderNoCust->getCustomer()?->getShippingAddress()?->getCity() ?? 'Warszawa (domyślne)';
echo "\nDomyślne miasto: $city\n";
