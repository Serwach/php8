<?php declare(strict_types=1);
// Wymaga: PHP 8.4+

echo "=== PHP 8.4: Property Hooks — podstawy ===\n\n";

// Property hooks = getter/setter wbudowany bezpośrednio w deklarację właściwości
// Zastępuje wzorzec getX()/setX() dla typowych przypadków
// Dwa typy hooków:
//   get => ... — wywoływany przy odczycie ($obj->prop)
//   set => ... — wywoływany przy zapisie  ($obj->prop = $value)

// --- Podstawowe hooki ---
echo "--- get i set hook ---\n";

class Person {
    // Hook set: przycinamy whitespace i normalizujemy
    public string $name {
        get => $this->name;
        set(string $value) {
            if (trim($value) === '') {
                throw new \InvalidArgumentException("Name cannot be empty");
            }
            $this->name = ucwords(strtolower(trim($value)));
        }
    }

    // Hook get: uppercase; set: trim
    public string $email {
        get => strtolower($this->email);
        set(string $value) => $this->email = trim($value);
    }

    // Hook set z walidacją zakresu
    public int $age {
        set(int $value) {
            if ($value < 0 || $value > 150) {
                throw new \RangeException("Age must be 0-150, got: $value");
            }
            $this->age = $value;
        }
    }

    public function __construct(string $name, string $email, int $age) {
        $this->name  = $name;  // wywoła hook set
        $this->email = $email; // wywoła hook set
        $this->age   = $age;   // wywoła hook set
    }
}

$person = new Person('  jan KOWALSKI  ', '  Jan.Kowalski@Example.COM  ', 35);
echo "name:  '{$person->name}'\n";   // hook get (ucwords)
echo "email: '{$person->email}'\n";  // hook get (strtolower)
echo "age:   {$person->age}\n\n";

// Hooki działają przy każdej zmianie
$person->name  = 'ANNA NOWAK';
$person->email = ' ANNA@EXAMPLE.com ';
echo "Zmienione: '{$person->name}' <{$person->email}>\n\n";

// Walidacja przez hook
try {
    $person->age = 200;
} catch (\RangeException $e) {
    echo "Błąd: " . $e->getMessage() . "\n\n";
}

// --- Skrócona składnia hoka ---
echo "--- Skrócona składnia (=>) ---\n";

class Product {
    // Tylko set z trim — krótka strzałkowa składnia
    public string $sku {
        set(string $v) => $this->sku = strtoupper(trim($v));
    }

    // Tylko get z transformacją
    public float $price {
        set(float $v) {
            if ($v < 0) throw new \InvalidArgumentException("Price cannot be negative");
            $this->price = round($v, 4);
        }
        get => round($this->price, 2); // zawsze zaokrąglony do 2 miejsc przy odczycie
    }

    // Set bez jawnego $this->prop = — skrót dla set $value = $value (PHP 8.4)
    public string $category {
        set => strtolower($value); // $value to implicit nazwa parametru
    }

    public function __construct(string $sku, float $price, string $category) {
        $this->sku      = $sku;
        $this->price    = $price;
        $this->category = $category;
    }
}

$p = new Product('  laptop-x1  ', 2999.999, 'Electronics');
echo "SKU:      '{$p->sku}'\n";      // LAPTOP-X1
echo "Price:    {$p->price}\n";     // 2999.99 (zaokrąglone)
echo "Category: '{$p->category}'\n\n"; // electronics

// Zmiana przez hook
$p->price = 3499.9876;
echo "Nowa cena: {$p->price}\n\n";

// --- Hook bez set — read-only przez hook (nie mylić z readonly property) ---
echo "--- Hook z tylko get (nie mylić z readonly) ---\n";

class Config {
    private array $data;

    // Właściwość z tylko get-hookiem
    public string $dsn {
        get => "mysql:host={$this->data['host']};dbname={$this->data['db']}";
    }

    public function __construct(array $data) {
        $this->data = $data;
    }

    public function updateHost(string $host): void {
        $this->data['host'] = $host;
    }
}

$cfg = new Config(['host' => 'localhost', 'db' => 'magento']);
echo "DSN: " . $cfg->dsn . "\n";

$cfg->updateHost('db.prod.example.com');
echo "DSN (po zmianie hosta): " . $cfg->dsn . "\n\n";

// Próba zapisu właściwości z tylko get-hookiem → Fatal Error
try {
    $cfg->dsn = 'new dsn';
} catch (\Error $e) {
    echo "Błąd przy zapisie read-only hook: " . $e->getMessage() . "\n";
}
