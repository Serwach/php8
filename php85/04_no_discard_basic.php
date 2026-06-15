<?php declare(strict_types=1);
// Wymaga: PHP 8.5+

echo "=== PHP 8.5: #[NoDiscard] Attribute — podstawy ===\n\n";

// #[NoDiscard] — generuje E_WARNING gdy wartość zwracana przez funkcję/metodę
// jest ignorowana (wynik nie jest nigdzie przypisany ani użyty)
//
// Kluczowe zastosowanie: immutable builders, pure functions, value objects
// Chroni przed błędem "zmieniłem coś, ale nie przypisałem wyniku"

// --- Podstawowe użycie ---
echo "--- Podstawowe użycie #[NoDiscard] ---\n";

#[\NoDiscard('Return value must be used — this function is pure and has no side effects')]
function sanitizeInput(string $input): string {
    return htmlspecialchars(trim($input), ENT_QUOTES | ENT_HTML5);
}

// Przechwytujemy warning
set_error_handler(function(int $errno, string $errstr): bool {
    if ($errno === E_WARNING && str_contains($errstr, 'NoDiscard')) {
        echo "  ⚠️  E_WARNING: $errstr\n";
        return true;
    }
    return false;
});

echo "Poprawne użycie (przypisanie do zmiennej):\n";
$safe = sanitizeInput('<script>alert("xss")</script>');
echo "  Wynik: $safe\n\n";

echo "Ignorowanie wyniku (E_WARNING):\n";
sanitizeInput('<script>alert("xss")</script>'); // ← wynik ignorowany!
echo "\n";

// --- #[NoDiscard] na metodach ---
echo "--- #[NoDiscard] na metodach ---\n";

class StringUtils {
    #[\NoDiscard('String operations return a new string — the original is unchanged')]
    public static function trim(string $s): string {
        return trim($s);
    }

    #[\NoDiscard]
    public static function upper(string $s): string {
        return strtoupper($s);
    }

    #[\NoDiscard('Hashing is a pure operation — assign the result')]
    public static function hash(string $s, string $algo = 'sha256'): string {
        return hash($algo, $s);
    }
}

echo "Poprawne wywołania:\n";
$trimmed = StringUtils::trim('  hello  ');
$upper   = StringUtils::upper($trimmed);
$hashed  = StringUtils::hash('password123');
echo "  trimmed: '$trimmed'\n";
echo "  upper:   '$upper'\n";
echo "  hash:    " . substr($hashed, 0, 16) . "...\n\n";

echo "Ignorowanie wyniku (E_WARNING × 2):\n";
StringUtils::upper('test');   // ← warning
StringUtils::hash('secret');  // ← warning
echo "\n";

// --- Typowy błąd który #[NoDiscard] chroni ---
echo "--- Typowy błąd: zapominasz przypisać wynik ---\n";

class ImmutableString {
    private string $value;

    public function __construct(string $value) {
        $this->value = $value;
    }

    #[\NoDiscard('ImmutableString is immutable — methods return a new instance')]
    public function trim(): self {
        return new self(trim($this->value));
    }

    #[\NoDiscard('ImmutableString is immutable — methods return a new instance')]
    public function upper(): self {
        return new self(strtoupper($this->value));
    }

    #[\NoDiscard('ImmutableString is immutable — methods return a new instance')]
    public function replace(string $search, string $replace): self {
        return new self(str_replace($search, $replace, $this->value));
    }

    public function get(): string { return $this->value; }
    public function __toString(): string { return $this->value; }
}

$str = new ImmutableString('  Hello, World!  ');

echo "BŁĘDNY kod (bez #[NoDiscard] PHP by tego nie zgłosił):\n";
$str->trim();          // ← warning — zapomniałeś $str = $str->trim()!
$str->upper();         // ← warning
echo "  Wartość po 'trim' i 'upper': '" . $str->get() . "' (NIEZMIENIONA!)\n\n";

echo "POPRAWNY kod:\n";
$result = $str->trim()->upper()->replace(',', '');
echo "  Wynik: '" . $result->get() . "'\n";

restore_error_handler();

// --- #[NoDiscard] z komunikatem ---
echo "\n--- Komunikat #[NoDiscard] ---\n";
echo "Atrybut może mieć opcjonalny string message:\n";
echo "  #[\\NoDiscard]                   → ogólny komunikat\n";
echo "  #[\\NoDiscard('Your message')]   → własny komunikat\n\n";
echo "Komunikat pojawia się w E_WARNING i narzędziach statycznej analizy\n";
echo "(PHPStan, Psalm, IDE)\n";
