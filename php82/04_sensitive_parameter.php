<?php declare(strict_types=1);
// Wymaga: PHP 8.2+

echo "=== PHP 8.2: #[SensitiveParameter] ===\n\n";

// #[SensitiveParameter] — wyklucza wartość parametru ze stack trace
// Bez niego: hasło, token, klucz API pojawiają się w logach błędów!
// Działa na każdy parametr funkcji, metody, konstruktora

// --- Demonstracja: bez atrybutu vs z atrybutem ---
echo "--- Bez #[SensitiveParameter] (niebezpieczne) ---\n";

function connectInsecure(string $host, string $user, string $password): void {
    throw new \RuntimeException("Connection failed to $host");
}

try {
    connectInsecure('db.prod.example.com', 'admin', 'super_secret_password_123');
} catch (\RuntimeException $e) {
    $trace = $e->getTrace()[0];
    echo "Stack trace args: " . json_encode($trace['args']) . "\n";
    // Output: ["db.prod.example.com", "admin", "super_secret_password_123"]
    // HASŁO WIDOCZNE W LOGACH!
}

echo "\n--- Z #[SensitiveParameter] (bezpieczne) ---\n";

function connectSecure(
    string $host,
    string $user,
    #[\SensitiveParameter] string $password,  // ← ukryte w stack trace
): void {
    throw new \RuntimeException("Connection failed to $host");
}

try {
    connectSecure('db.prod.example.com', 'admin', 'super_secret_password_123');
} catch (\RuntimeException $e) {
    $trace = $e->getTrace()[0];
    echo "Stack trace args[2]: " . get_debug_type($trace['args'][2]) . "\n";
    // Output: SensitiveParameterValue — HASŁO UKRYTE!
    echo "Obiekt: " . ($trace['args'][2] instanceof \SensitiveParameterValue ? 'SensitiveParameterValue ✓' : 'inne') . "\n";
}

// --- Wiele sensytywnych parametrów ---
echo "\n--- Wiele parametrów wrażliwych ---\n";

class PaymentGateway {
    public function __construct(
        private string $merchantId,
        #[\SensitiveParameter] private string $secretKey,
        #[\SensitiveParameter] private string $webhookSecret,
    ) {}

    public function charge(
        float  $amount,
        string $currency,
        #[\SensitiveParameter] string $cardToken,  // token karty
        #[\SensitiveParameter] string $cvv = '',   // CVV (nigdy nie loguj!)
    ): array {
        // Symulacja błędu — stack trace nie ujawni cardToken ani cvv
        throw new \RuntimeException("Payment declined for amount $amount $currency");
    }
}

$gateway = new PaymentGateway(
    merchantId:    'MERCHANT_123',
    secretKey:     'sk_live_verysecretkey',
    webhookSecret: 'whsec_anothersecret',
);

try {
    $gateway->charge(
        amount:    99.99,
        currency:  'PLN',
        cardToken: 'tok_visa_4242424242424242',
        cvv:       '123',
    );
} catch (\RuntimeException $e) {
    echo "Błąd: " . $e->getMessage() . "\n";

    // Sprawdź stack trace
    $trace = $e->getTrace()[0];
    echo "Args w stack trace:\n";
    foreach ($trace['args'] as $i => $arg) {
        $display = $arg instanceof \SensitiveParameterValue
            ? '[UKRYTE — SensitiveParameter]'
            : (is_scalar($arg) ? var_export($arg, true) : get_debug_type($arg));
        echo "  [$i]: $display\n";
    }
}

// --- SensitiveParameter w kontekście logowania ---
echo "\n--- Praktyczny use case: logger middleware ---\n";

function logException(\Throwable $e, string $context = ''): void {
    // Symulacja logowania — w produkcji: Monolog, Sentry, itp.
    echo "  [ERROR] " . ($context ? "[$context] " : "") . $e->getMessage() . "\n";

    foreach ($e->getTrace() as $i => $frame) {
        if ($i >= 2) break; // pokaż tylko top 2 frame'y
        $func = ($frame['class'] ?? '') . ($frame['type'] ?? '') . ($frame['function'] ?? '');
        echo "  #$i $func(";
        $args = array_map(function($arg) {
            if ($arg instanceof \SensitiveParameterValue) return '***';
            return is_scalar($arg) ? var_export($arg, true) : get_debug_type($arg);
        }, $frame['args'] ?? []);
        echo implode(', ', $args) . ")\n";
    }
}

function authenticateUser(
    string $username,
    #[\SensitiveParameter] string $password,
    #[\SensitiveParameter] string $totpCode = '',
): bool {
    if ($username !== 'admin' || $password !== 'correct_password') {
        throw new \RuntimeException("Authentication failed for user: $username");
    }
    return true;
}

try {
    authenticateUser('admin', 'wrong_password', '123456');
} catch (\RuntimeException $e) {
    logException($e, 'auth');
}
// Wyjście pokazuje *** zamiast hasła i kodu TOTP
