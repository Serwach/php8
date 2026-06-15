<?php declare(strict_types=1);
// Wymaga: PHP 8.2+

echo "=== PHP 8.2: Deprecacja Dynamic Properties ===\n\n";

// Dynamic properties = przypisywanie właściwości niezadeklarowanych w klasie
// PHP 8.2: E_DEPRECATED
// PHP 9.0: Fatal Error (planowane)

// Trzy strategie obsługi:
// 1. Zadeklaruj właściwość explicite
// 2. Użyj #[AllowDynamicProperties]
// 3. Zaimplementuj __get/__set (magic methods — nie objęte deprecacją)

// --- 1. Problem: dynamic properties ---
echo "--- Dynamic property = E_DEPRECATED w PHP 8.2 ---\n";

class ProductOld {
    public string $sku;
    public float  $price;
    // Brak $name — dynamic property
}

// Zamień warning w wyjątek żeby demonstracja była czytelna
set_error_handler(function(int $errno, string $errstr, string $file, int $line): bool {
    if ($errno === E_DEPRECATED && str_contains($errstr, 'dynamic property')) {
        echo "  [E_DEPRECATED] $errstr\n";
        return true; // nie propaguj
    }
    return false;
});

$p = new ProductOld();
$p->sku   = 'A001';   // OK — zadeklarowana
$p->price = 99.99;    // OK — zadeklarowana
$p->name  = 'Laptop'; // E_DEPRECATED — niezadeklarowana!

restore_error_handler();
echo "  p->name = '{$p->name}' (w PHP 9 to będzie Fatal Error)\n\n";

// --- 2. Rozwiązanie: zadeklaruj właściwości ---
echo "--- Dobre rozwiązanie: deklaruj właściwości ---\n";

class Product {
    public string $sku;
    public float  $price;
    public string $name = '';  // zadeklarowana — brak E_DEPRECATED
}

$p2 = new Product();
$p2->sku   = 'B002';
$p2->price = 149.99;
$p2->name  = 'Mouse'; // OK — zadeklarowana
echo "  {$p2->name}: {$p2->price} PLN\n\n";

// --- 3. #[AllowDynamicProperties] — dla legacy kodu ---
echo "--- #[AllowDynamicProperties] (opt-in dla starych klas) ---\n";

#[\AllowDynamicProperties]
class LegacyDataObject {
    public function __construct(private array $data = []) {}

    // Klasa pozwala na dynamic properties — jak DataObject w Magento
    public function setData(string $key, mixed $value): void {
        $this->$key = $value;
    }

    public function getData(string $key): mixed {
        return $this->$key ?? null;
    }
}

$obj = new LegacyDataObject();
$obj->product_id = 42;         // OK — #[AllowDynamicProperties]
$obj->custom_attr = 'special'; // OK
$obj->setData('price', 99.99); // OK

echo "  product_id:  " . $obj->getData('product_id') . "\n";
echo "  custom_attr: " . $obj->getData('custom_attr') . "\n";
echo "  price:       " . $obj->getData('price') . "\n\n";

// --- 4. __get/__set — dynamic storage, brak deprecacji ---
echo "--- __get/__set magic methods (brak deprecacji) ---\n";

class FlexibleObject {
    private array $attributes = [];

    public function __set(string $name, mixed $value): void {
        $this->attributes[$name] = $value;
    }

    public function __get(string $name): mixed {
        return $this->attributes[$name] ?? null;
    }

    public function __isset(string $name): bool {
        return isset($this->attributes[$name]);
    }

    public function __unset(string $name): void {
        unset($this->attributes[$name]);
    }

    public function toArray(): array {
        return $this->attributes;
    }
}

$flex = new FlexibleObject();
$flex->sku     = 'C003';        // wywołuje __set
$flex->price   = 299.99;        // wywołuje __set
$flex->category = 'electronics'; // wywołuje __set

echo "  SKU:      " . $flex->sku . "\n";      // wywołuje __get
echo "  Price:    " . $flex->price . "\n";    // wywołuje __get
echo "  HasCat:   " . (isset($flex->category) ? 'tak' : 'nie') . "\n"; // __isset
echo "  All:      " . json_encode($flex->toArray()) . "\n\n";

unset($flex->category); // wywołuje __unset
echo "  Po unset(category): " . json_encode($flex->toArray()) . "\n\n";

// --- 5. Magento DataObject — przykład klasy używającej __get/__set ---
echo "--- Wzorzec Magento DataObject ---\n";

class DataObject {
    protected array $_data = [];

    public function setData(string|array $key, mixed $value = null): static {
        if (is_array($key)) {
            $this->_data = $key;
        } else {
            $this->_data[$key] = $value;
        }
        return $this;
    }

    public function getData(?string $key = null, mixed $default = null): mixed {
        if ($key === null) return $this->_data;
        return $this->_data[$key] ?? $default;
    }

    public function hasData(string $key = ''): bool {
        return $key ? array_key_exists($key, $this->_data) : !empty($this->_data);
    }

    // Magic methods zamiast dynamic properties
    public function __set(string $name, mixed $value): void {
        $this->setData($name, $value);
    }

    public function __get(string $name): mixed {
        return $this->getData($name);
    }
}

$dataObj = new DataObject();
$dataObj->setData(['product_id' => 1, 'sku' => 'TEST']);
$dataObj->price = 99.99; // przez __set

echo "  product_id: " . $dataObj->getData('product_id') . "\n";
echo "  sku:        " . $dataObj->sku . "\n"; // przez __get
echo "  price:      " . $dataObj->getData('price') . "\n";
echo "  All data:   " . json_encode($dataObj->getData()) . "\n";
