<?php declare(strict_types=1);
// Wymaga: PHP 8.4+

echo "=== PHP 8.4: Property Hooks — Zaawansowana walidacja ===\n\n";

// Kompleksowy przykład property hooks jako zamiennik wzorca getter/setter

// --- Klasa z rozbudowanymi hookami ---
echo "--- Formularz produktu z hookami ---\n";

class ProductForm {
    // SKU: uppercase, bez spacji, 3-64 znaki
    public string $sku {
        set(string $value) {
            $value = strtoupper(trim(str_replace(' ', '-', $value)));
            if (strlen($value) < 3 || strlen($value) > 64) {
                throw new \LengthException("SKU must be 3-64 chars, got " . strlen($value));
            }
            if (!preg_match('/^[A-Z0-9\-]+$/', $value)) {
                throw new \InvalidArgumentException("SKU: only A-Z, 0-9, - allowed");
            }
            $this->sku = $value;
        }
        get => $this->sku;
    }

    // Name: trim, 2-255 znaków
    public string $name {
        set(string $value) {
            $value = trim($value);
            if (mb_strlen($value) < 2)   throw new \LengthException("Name too short (min 2)");
            if (mb_strlen($value) > 255) throw new \LengthException("Name too long (max 255)");
            $this->name = $value;
        }
        get => $this->name;
    }

    // Price: dodatnia, max 6 cyfr po przecinku, max 999999.99
    public float $price {
        set(float $value) {
            if ($value <= 0)        throw new \RangeException("Price must be positive");
            if ($value > 999_999.99) throw new \RangeException("Price too large");
            $this->price = round($value, 4);
        }
        get => round($this->price, 2);
    }

    // Qty: 0 lub więcej
    public int $qty {
        set(int $value) {
            if ($value < 0) throw new \RangeException("Qty cannot be negative");
            $this->qty = $value;
        }
    }

    // Status: tylko dozwolone wartości
    public string $status {
        set(string $value) {
            $allowed = ['enabled', 'disabled', 'draft'];
            if (!in_array($value, $allowed, strict: true)) {
                throw new \InvalidArgumentException("Status must be one of: " . implode(', ', $allowed));
            }
            $this->status = $value;
        }
    }

    // Virtual: czy produkt jest gotowy do sprzedaży
    public bool $isReadyForSale {
        get => $this->status === 'enabled' && $this->qty > 0 && $this->price > 0;
    }

    // Virtual: etykieta stanu magazynowego
    public string $stockLabel {
        get => match(true) {
            $this->qty === 0 => 'Brak towaru',
            $this->qty <= 5  => 'Ostatnie sztuki',
            $this->qty <= 20 => 'Dostępny',
            default          => 'W magazynie',
        };
    }

    public function __construct(
        string $sku,
        string $name,
        float  $price,
        int    $qty    = 0,
        string $status = 'draft',
    ) {
        $this->sku    = $sku;
        $this->name   = $name;
        $this->price  = $price;
        $this->qty    = $qty;
        $this->status = $status;
    }

    public function display(): void {
        echo "  SKU:    {$this->sku}\n";
        echo "  Name:   {$this->name}\n";
        echo "  Price:  {$this->price} PLN\n";
        echo "  Qty:    {$this->qty}\n";
        echo "  Status: {$this->status}\n";
        echo "  Stock:  {$this->stockLabel}\n";
        echo "  Ready:  " . ($this->isReadyForSale ? 'tak ✓' : 'nie ✗') . "\n";
    }
}

// Poprawne dane
try {
    $product = new ProductForm('  laptop x1  ', 'Laptop Pro 15"', 2999.9876, qty: 3, status: 'enabled');
    echo "Poprawny produkt:\n";
    $product->display();
} catch (\Exception $e) {
    echo "Błąd: " . $e->getMessage() . "\n";
}

echo "\n--- Demonstracja walidacji ---\n";

$validationCases = [
    ['field' => 'sku',    'value' => 'ab',            'desc' => 'SKU za krótki'],
    ['field' => 'sku',    'value' => 'VALID-SKU-001', 'desc' => 'Poprawny SKU'],
    ['field' => 'price',  'value' => -5.0,             'desc' => 'Ujemna cena'],
    ['field' => 'price',  'value' => 99.99,            'desc' => 'Poprawna cena'],
    ['field' => 'qty',    'value' => -3,               'desc' => 'Ujemne qty'],
    ['field' => 'status', 'value' => 'invalid',        'desc' => 'Zły status'],
    ['field' => 'status', 'value' => 'enabled',        'desc' => 'Poprawny status'],
];

foreach ($validationCases as $case) {
    try {
        $product->{$case['field']} = $case['value'];
        $display = is_string($case['value']) ? "'{$case['value']}'" : $case['value'];
        echo "  ✓ {$case['desc']}: {$case['field']}={$display} → OK\n";
    } catch (\Exception $e) {
        echo "  ✗ {$case['desc']}: " . $e->getMessage() . "\n";
    }
}

echo "\nProdukt po walidacji:\n";
$product->display();

// --- Property hooks w interfejsie ---
echo "\n--- Property hook w interfejsie ---\n";

interface Priceable {
    public float $price { get; set; }
    public float $priceWithTax { get; } // tylko get (virtual)
}

class SimpleProduct implements Priceable {
    public float $price {
        set(float $v) => $this->price = max(0.01, $v);
        get => round($this->price, 2);
    }

    public float $priceWithTax {
        get => round($this->price * 1.23, 2);
    }

    public function __construct(float $price) {
        $this->price = $price;
    }
}

$sp = new SimpleProduct(99.99);
echo "Price:       {$sp->price} PLN\n";
echo "Price+VAT:   {$sp->priceWithTax} PLN\n";
$sp->price = 149.99;
echo "Nowa cena:   {$sp->price} PLN\n";
echo "Z VAT:       {$sp->priceWithTax} PLN\n";
