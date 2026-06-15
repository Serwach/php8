<?php declare(strict_types=1);
// Wymaga: PHP 8.3+

echo "=== PHP 8.3: Bardziej precyzyjne wyjątki DateTime ===\n\n";

// PHP 8.3 dodał bardziej szczegółową hierarchię wyjątków dla operacji date/time:
// - DateException (nowa klasa bazowa, extends \Exception)
// - DateInvalidTimeZoneException (extends DateException)
// - DateInvalidOperationException (extends DateException)
// - DateMalformedStringException (extends DateException)
// - DateMalformedIntervalStringException (extends DateException)
// - DateRangeException (extends DateException, extends \RangeException)

// --- DateMalformedStringException ---
echo "--- DateMalformedStringException ---\n";

// Przed 8.3: DateTime::createFromFormat zwracało false, bez wyjątku
// W 8.3: DateTimeImmutable rzuca DateMalformedStringException

$invalidDates = [
    '2025-13-01',        // miesiąc 13 nie istnieje
    '2025-02-30',        // luty nie ma 30 dni
    'not a date at all', // kompletnie błędny format
    '25/13/2025',        // nieprawidłowy format + zły miesiąc
];

foreach ($invalidDates as $dateStr) {
    try {
        $dt = new \DateTimeImmutable($dateStr);
        echo "  '$dateStr' → " . $dt->format('Y-m-d') . " (PHP zaakceptował z overflow)\n";
    } catch (\DateMalformedStringException $e) {
        echo "  '$dateStr' → DateMalformedStringException: " . $e->getMessage() . "\n";
    }
}

// --- DateInvalidTimeZoneException ---
echo "\n--- DateInvalidTimeZoneException ---\n";

$invalidTimezones = [
    'Europe/Warsaw',      // poprawna
    'America/New_York',   // poprawna
    'Mars/OlympusMons',   // niepoprawna
    'Europe/Atlantis',    // niepoprawna
    'UTC+99',             // niepoprawna (zbyt duże przesunięcie)
    'Invalid_TZ',         // niepoprawna
];

foreach ($invalidTimezones as $tzName) {
    try {
        $tz = new \DateTimeZone($tzName);
        echo "  '$tzName' → OK (" . $tz->getName() . ")\n";
    } catch (\DateInvalidTimeZoneException $e) {
        echo "  '$tzName' → DateInvalidTimeZoneException\n";
    }
}

// --- DateMalformedIntervalStringException ---
echo "\n--- DateMalformedIntervalStringException ---\n";

$intervals = [
    'P1Y2M3DT4H5M6S',  // poprawny (ISO 8601)
    'P1D',              // poprawny
    'PT30M',            // poprawny
    'P1Z',              // niepoprawny
    'not_interval',     // niepoprawny
    '1 year',           // niepoprawny (ISO 8601 format)
];

foreach ($intervals as $str) {
    try {
        $interval = new \DateInterval($str);
        echo "  '$str' → OK (" . $interval->format('%yY %mM %dD %HH %iM') . ")\n";
    } catch (\DateMalformedIntervalStringException $e) {
        echo "  '$str' → DateMalformedIntervalStringException\n";
    }
}

// --- DateInvalidOperationException ---
echo "\n--- DateInvalidOperationException ---\n";

// Nieprawidłowe operacje na DateTime np. diff z różnymi typami
try {
    $dt1 = new \DateTime('2025-01-01');
    // Próba diff między DateTime a DateTimeImmutable — 8.3 może rzucić wyjątek
    // w pewnych kontekstach
    $diff = $dt1->diff(new \DateTimeImmutable('2025-06-01'));
    echo "  diff(): " . $diff->days . " dni między 2025-01-01 a 2025-06-01\n";
} catch (\DateInvalidOperationException $e) {
    echo "  DateInvalidOperationException: " . $e->getMessage() . "\n";
}

// --- Hierarchia wyjątków (catch od szczegółowego do ogólnego) ---
echo "\n--- Hierarchia: catch od szczegółowego ---\n";

function parseDateSafe(string $input): string {
    try {
        $dt = new \DateTimeImmutable($input);
        return $dt->format('d.m.Y H:i:s');
    } catch (\DateMalformedStringException $e) {
        return "Błędna data: $input";
    } catch (\DateException $e) {
        return "Błąd daty (ogólny): " . $e->getMessage();
    } catch (\Exception $e) {
        return "Inny błąd: " . $e->getMessage();
    }
}

$dates = [
    '2025-08-01 14:30:00',
    '2025-08-32',          // invalid day
    '01.08.2025',          // różny format — PHP zwykle obsługuje
    'wczoraj',             // PHP MOŻE obsługiwać relative formats
];

foreach ($dates as $d) {
    echo "  '$d' → " . parseDateSafe($d) . "\n";
}

// --- DateRangeException ---
echo "\n--- DateRangeException (zakres poza obsługiwanym) ---\n";

// DateRangeException przy datach poza zakresem platformy
// Przykład: mktime() z rokiem < 1970 na niektórych platformach
$extremeDates = [
    '2000-01-01',
    '1970-01-01',
    '1000-01-01',  // bardzo stara data
    '9999-12-31',  // bardzo późna
];

foreach ($extremeDates as $d) {
    try {
        $dt = new \DateTimeImmutable($d);
        echo "  '$d' → OK: " . $dt->format('Y-m-d') . "\n";
    } catch (\DateRangeException $e) {
        echo "  '$d' → DateRangeException\n";
    } catch (\DateException $e) {
        echo "  '$d' → DateException: " . $e->getMessage() . "\n";
    }
}
