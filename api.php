<?php
// Set header ke JSON agar browser tahu ini adalah data, bukan HTML
header('Content-Type: application/json');

// Data file paths (same as in main.php)
define('DATA_DIR', __DIR__ . '/data/');
define('PRODUCTS_FILE', DATA_DIR . 'products.json');
define('TRANSACTIONS_FILE', DATA_DIR . 'transactions.json');

// Safe file read with locking
function readJsonFile($filepath, $default = [])
{
    if (!file_exists($filepath)) {
        return $default;
    }

    $handle = fopen($filepath, 'r');
    if (!$handle) {
        error_log("API: Failed to open file for reading: $filepath");
        return $default;
    }

    if (flock($handle, LOCK_SH)) {
        $contents = fread($handle, filesize($filepath));
        flock($handle, LOCK_UN);
        fclose($handle);

        $data = json_decode($contents, true);
        return $data !== null ? $data : $default;
    } else {
        fclose($handle);
        error_log("API: Failed to acquire read lock: $filepath");
        return $default;
    }
}

// Load data from files
function loadProducts()
{
    return readJsonFile(PRODUCTS_FILE, []);
}

function loadTransactions()
{
    return readJsonFile(TRANSACTIONS_FILE, []);
}

$data_type = isset($_GET['data']) ? $_GET['data'] : '';

$response = [];

// Berdasarkan parameter 'data', kita kirimkan data yang sesuai
switch ($data_type) {
    case 'products':
        $response = loadProducts();
        break;

    case 'transactions':
        $response = loadTransactions();
        break;

    case 'all':
        // Mengirim semua data yang relevan untuk satu kali update
        $response = [
            'products' => loadProducts(),
            'transactions' => loadTransactions(),
            'timestamp' => time()
        ];
        break;

    case 'stats':
        // Statistik real-time untuk dashboard
        $products = loadProducts();
        $transactions = loadTransactions();

        $totalValue = 0;
        foreach ($products as $product) {
            $totalValue += $product['price'] * $product['stock'];
        }

        $response = [
            'total_products' => count($products),
            'total_stock' => array_sum(array_column($products, 'stock')),
            'total_value' => $totalValue,
            'total_transactions' => count($transactions),
            'timestamp' => time()
        ];
        break;

    default:
        $response = ['error' => 'Invalid data type requested'];
        break;
}

// Mengubah array PHP menjadi string JSON dan menampilkannya
echo json_encode($response, JSON_PRETTY_PRINT);

exit;
