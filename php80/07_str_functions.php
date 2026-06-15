<?php declare(strict_types=1);
// Wymaga: PHP 8.0+

echo "=== PHP 8.0: str_contains, str_starts_with, str_ends_with ===\n\n";

// --- Porównanie: stary vs nowy zapis ---

$url  = 'https://example.com/api/v2/products?page=1&limit=20';
$sku  = 'BUNDLE-LAPTOP-X1-2024';
$file = '/var/www/html/templates/product/view.phtml';

echo "--- str_contains ---\n";
// Stary sposób — nieczytelne
$oldWay = strpos($url, '/api/') !== false;
// Nowy sposób — czytelne
$newWay = str_contains($url, '/api/');
echo "URL zawiera '/api/': " . ($newWay ? 'tak' : 'nie') . "\n";
echo "SKU zawiera 'LAPTOP': " . (str_contains($sku, 'LAPTOP') ? 'tak' : 'nie') . "\n";
echo "SKU zawiera 'TABLET': " . (str_contains($sku, 'TABLET') ? 'tak' : 'nie') . "\n";
// Pusty string jest zawarty w każdym stringu (jak w strpos)
echo "Zawiera '': " . (str_contains($sku, '') ? 'tak' : 'nie') . " (pusty string = zawsze true)\n\n";

echo "--- str_starts_with ---\n";
echo "URL zaczyna się od 'https://': " . (str_starts_with($url, 'https://') ? 'tak' : 'nie') . "\n";
echo "URL zaczyna się od 'http://':  " . (str_starts_with($url, 'http://') ? 'tak' : 'nie') . "\n";
echo "Plik zaczyna się od '/var/':   " . (str_starts_with($file, '/var/') ? 'tak' : 'nie') . "\n";
echo "SKU zaczyna się od 'BUNDLE':   " . (str_starts_with($sku, 'BUNDLE') ? 'tak' : 'nie') . "\n\n";

echo "--- str_ends_with ---\n";
echo "Plik kończy się na '.phtml': " . (str_ends_with($file, '.phtml') ? 'tak' : 'nie') . "\n";
echo "Plik kończy się na '.php':   " . (str_ends_with($file, '.php') ? 'tak' : 'nie') . "\n";
echo "URL kończy się na 'limit=20': " . (str_ends_with($url, 'limit=20') ? 'tak' : 'nie') . "\n\n";

// --- Praktyczne zastosowania ---

echo "--- Analiza plików konfiguracyjnych ---\n";
$files = [
    'config.php',
    'routes.xml',
    'layout.phtml',
    'Cron.php',
    'observer.php',
    'README.md',
    'module.xml',
    'di.xml',
];

$phpFiles     = array_filter($files, fn($f) => str_ends_with($f, '.php'));
$xmlFiles     = array_filter($files, fn($f) => str_ends_with($f, '.xml'));
$layoutFiles  = array_filter($files, fn($f) => str_ends_with($f, '.phtml'));
$cronFiles    = array_filter($files, fn($f) => str_starts_with($f, 'Cron') || str_contains($f, 'cron'));

echo "PHP files:   " . implode(', ', $phpFiles) . "\n";
echo "XML files:   " . implode(', ', $xmlFiles) . "\n";
echo "PHTML files: " . implode(', ', $layoutFiles) . "\n";
echo "Cron files:  " . implode(', ', $cronFiles) . "\n\n";

echo "--- Walidacja protokołu URL ---\n";
$urls = [
    'https://secure.example.com',
    'http://old.example.com',
    'ftp://files.example.com',
    '//cdn.example.com',
];

foreach ($urls as $u) {
    $protocol = match(true) {
        str_starts_with($u, 'https://') => 'BEZPIECZNY (HTTPS)',
        str_starts_with($u, 'http://')  => 'NIEZABEZPIECZONY (HTTP)',
        str_starts_with($u, 'ftp://')   => 'FTP',
        str_starts_with($u, '//')       => 'Protocol-relative',
        default                         => 'Nieznany protokół',
    };
    echo "  $u  →  $protocol\n";
}

echo "\n--- Parsowanie klasy PHP ---\n";
$classes = [
    'Magento\Catalog\Model\Product',
    'Magento\Sales\Model\Order',
    'Serwach\MyModule\Plugin\ProductPlugin',
    'Serwach\MyModule\Observer\OrderObserver',
    'Psr\Log\LoggerInterface',
];

foreach ($classes as $class) {
    $type = match(true) {
        str_ends_with($class, 'Interface') => 'Interfejs',
        str_contains($class, '\Plugin\\')  => 'Plugin',
        str_contains($class, '\Observer\\')=> 'Observer',
        str_contains($class, '\Model\\')   => 'Model',
        default                             => 'Inny',
    };
    echo "  $class  →  $type\n";
}
