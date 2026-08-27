<?php
session_start();

// ===================================================================================
// FILE-BASED STORAGE SYSTEM FOR TRUE REAL-TIME UPDATES
// ===================================================================================

// Data file paths
define('DATA_DIR', __DIR__ . '/data/');
define('PRODUCTS_FILE', DATA_DIR . 'products.json');
define('TRANSACTIONS_FILE', DATA_DIR . 'transactions.json');
define('USERS_FILE', DATA_DIR . 'users.json');

// Ensure data directory exists
if (!is_dir(DATA_DIR)) {
    mkdir(DATA_DIR, 0755, true);
}

// Initialize file-based storage
function initializeDataFiles()
{
    // Initialize products file
    if (!file_exists(PRODUCTS_FILE)) {
        $initialProducts = [
            ['id' => 1, 'name' => 'Bridgestone 750-16 14pr', 'price' => 1700000, 'stock' => 20],
            ['id' => 2, 'name' => 'Bridgestone 750-15 12pr', 'price' => 1550000, 'stock' => 15],
            ['id' => 3, 'name' => 'Bridgestone 700-16', 'price' => 1600000, 'stock' => 12],
            ['id' => 4, 'name' => 'Gajah Tunggal 750-16 14pr', 'price' => 1600000, 'stock' => 18],
            ['id' => 5, 'name' => 'Gajah Tunggal 750-15 12pr', 'price' => 1450000, 'stock' => 14],
            ['id' => 6, 'name' => 'Gajah Tunggal 700-16', 'price' => 1500000, 'stock' => 16],
        ];
        writeJsonFile(PRODUCTS_FILE, $initialProducts);
    }

    // Initialize transactions file
    if (!file_exists(TRANSACTIONS_FILE)) {
        writeJsonFile(TRANSACTIONS_FILE, []);
    }

    // Initialize users file
    if (!file_exists(USERS_FILE)) {
        $users = [
            'owner' => ['password' => 'owner123', 'role' => 'owner'],
            'admin' => ['password' => 'admin123', 'role' => 'admin'],
            'user' => ['password' => 'user123', 'role' => 'user'],
        ];
        writeJsonFile(USERS_FILE, $users);
    }
}

// Safe file read with locking
function readJsonFile($filepath, $default = [])
{
    if (!file_exists($filepath)) {
        return $default;
    }

    $handle = fopen($filepath, 'r');
    if (!$handle) {
        error_log("Failed to open file for reading: $filepath");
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
        error_log("Failed to acquire read lock: $filepath");
        return $default;
    }
}

// Safe file write with locking
function writeJsonFile($filepath, $data)
{
    $handle = fopen($filepath, 'w');
    if (!$handle) {
        error_log("Failed to open file for writing: $filepath");
        return false;
    }

    if (flock($handle, LOCK_EX)) {
        $result = fwrite($handle, json_encode($data, JSON_PRETTY_PRINT));
        flock($handle, LOCK_UN);
        fclose($handle);
        return $result !== false;
    } else {
        fclose($handle);
        error_log("Failed to acquire write lock: $filepath");
        return false;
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

function loadUsers()
{
    return readJsonFile(USERS_FILE, []);
}

// Save data to files
function saveProducts($products)
{
    return writeJsonFile(PRODUCTS_FILE, $products);
}

function saveTransactions($transactions)
{
    return writeJsonFile(TRANSACTIONS_FILE, $transactions);
}

// Initialize data files
initializeDataFiles();

// Load users data
$users = loadUsers();

// Initialize cart in session (cart remains user-specific)
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// --- FUNGSI-FUNGSI BANTUAN ---

// Fungsi untuk mendapatkan produk berdasarkan ID
function getProductById($id)
{
    $products = loadProducts();
    foreach ($products as $product) {
        if ($product['id'] == $id) {
            return $product;
        }
    }
    return null;
}

// Fungsi untuk format Rupiah
function formatRupiah($angka)
{
    return "Rp " . number_format($angka, 0, ',', '.');
}

// Fungsi untuk menghitung total nilai inventaris
function getTotalInventoryValue()
{
    $total = 0;
    $products = loadProducts();
    foreach ($products as $product) {
        $total += $product['price'] * $product['stock'];
    }
    return $total;
}

// --- PROSES LOGIKA APLIKASI ---

// Handle Login
if (isset($_POST['login'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];

    if (isset($users[$username]) && $users[$username]['password'] === $password) {
        $_SESSION['username'] = $username;
        $_SESSION['role'] = $users[$username]['role'];
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    } else {
        $_SESSION['error_message'] = "Username atau password salah!";
    }
}

// Handle Logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Periksa apakah pengguna sudah login sebelum memproses aksi
$isLoggedIn = isset($_SESSION['role']);
$role = $isLoggedIn ? $_SESSION['role'] : '';

// Handle semua aksi produk dan keranjang
if (isset($_POST['action'])) {
    $action = $_POST['action'];
    $productId = isset($_POST['product_id']) ? (int) $_POST['product_id'] : 0;

    switch ($action) {
        // Aksi untuk Admin & Owner
        case 'edit_product':
            if ($isLoggedIn && ($role === 'admin' || $role === 'owner')) {
                $name = trim($_POST['name']);
                $price = max(0, (int) $_POST['price']);
                $stock = max(0, (int) $_POST['stock']);

                if (!empty($name) && $price > 0) {
                    $products = loadProducts();
                    foreach ($products as &$product) {
                        if ($product['id'] === $productId) {
                            $product['name'] = $name;
                            $product['price'] = $price;
                            $product['stock'] = $stock;
                            break;
                        }
                    }
                    if (saveProducts($products)) {
                        $_SESSION['success_message'] = "Produk berhasil diupdate!";
                    } else {
                        $_SESSION['error_message'] = "Gagal menyimpan perubahan produk!";
                    }
                } else {
                    $_SESSION['error_message'] = "Data produk tidak valid!";
                }
            }
            break;

        case 'restock':
            if ($isLoggedIn && ($role === 'admin' || $role === 'owner')) {
                $additional_stock = max(0, (int) $_POST['additional_stock']);
                if ($additional_stock > 0) {
                    $products = loadProducts();
                    foreach ($products as &$product) {
                        if ($product['id'] === $productId) {
                            $product['stock'] += $additional_stock;
                            break;
                        }
                    }
                    if (saveProducts($products)) {
                        $_SESSION['success_message'] = "Stok berhasil ditambahkan sebanyak {$additional_stock} unit!";
                    } else {
                        $_SESSION['error_message'] = "Gagal menyimpan perubahan stok!";
                    }
                } else {
                    $_SESSION['error_message'] = "Jumlah stok tambahan harus lebih dari 0!";
                }
            }
            break;

        // Aksi khusus Owner
        case 'add_product':
            if ($isLoggedIn && $role === 'owner') {
                $name = trim($_POST['name']);
                $price = max(0, (int) $_POST['price']);
                $stock = max(0, (int) $_POST['stock']);

                if (!empty($name) && $price > 0) {
                    $products = loadProducts();
                    $maxId = 0;
                    if (!empty($products)) {
                        $maxId = max(array_column($products, 'id'));
                    }
                    $products[] = ['id' => $maxId + 1, 'name' => $name, 'price' => $price, 'stock' => $stock];
                    if (saveProducts($products)) {
                        $_SESSION['success_message'] = "Produk baru berhasil ditambahkan!";
                    } else {
                        $_SESSION['error_message'] = "Gagal menyimpan produk baru!";
                    }
                } else {
                    $_SESSION['error_message'] = "Data produk baru tidak valid!";
                }
            }
            break;

        case 'delete_product':
            if ($isLoggedIn && $role === 'owner') {
                $products = loadProducts();
                $productIndex = -1;
                foreach ($products as $index => $product) {
                    if ($product['id'] === $productId) {
                        $productIndex = $index;
                        break;
                    }
                }
                if ($productIndex !== -1) {
                    unset($products[$productIndex]);
                    $products = array_values($products);
                    if (saveProducts($products)) {
                        $_SESSION['success_message'] = "Produk berhasil dihapus!";
                    } else {
                        $_SESSION['error_message'] = "Gagal menghapus produk!";
                    }
                } else {
                    $_SESSION['error_message'] = "Produk tidak ditemukan untuk dihapus!";
                }
            }
            break;

        // Aksi untuk User
        case 'add_to_cart':
            if ($isLoggedIn && $role === 'user') {
                $quantity = max(1, (int) $_POST['quantity']);
                $productToAdd = getProductById($productId);

                if ($productToAdd) {
                    $currentCartQty = isset($_SESSION['cart'][$productId]) ? $_SESSION['cart'][$productId] : 0;
                    $totalQtyNeeded = $currentCartQty + $quantity;

                    if ($productToAdd['stock'] >= $totalQtyNeeded) {
                        $_SESSION['cart'][$productId] = $totalQtyNeeded;
                        $_SESSION['success_message'] = "Produk berhasil ditambahkan ke keranjang!";
                    } else {
                        $_SESSION['error_message'] = "Stok tidak mencukupi! Stok tersedia: {$productToAdd['stock']}. Anda sudah punya {$currentCartQty} di keranjang.";
                    }
                } else {
                    $_SESSION['error_message'] = "Produk tidak ditemukan!";
                }
            }
            break;

        case 'remove_from_cart':
            if ($isLoggedIn && $role === 'user' && isset($_SESSION['cart'][$productId])) {
                unset($_SESSION['cart'][$productId]);
                $_SESSION['success_message'] = "Produk berhasil dihapus dari keranjang!";
            }
            break;

        case 'clear_cart':
            if ($isLoggedIn && $role === 'user') {
                $_SESSION['cart'] = [];
                $_SESSION['success_message'] = "Keranjang berhasil dikosongkan!";
            }
            break;

        case 'checkout':
            if ($isLoggedIn && $role === 'user' && !empty($_SESSION['cart'])) {
                $total = 0;
                $transactionItems = [];
                $canProceed = true;

                $products = loadProducts();

                // Validasi stok sebelum checkout
                foreach ($_SESSION['cart'] as $cartProductId => $cartQuantity) {
                    $product = getProductById($cartProductId);

                    if (!$product) {
                        $_SESSION['error_message'] = "Checkout gagal! Salah satu produk di keranjang Anda tidak lagi tersedia.";
                        $canProceed = false;
                        break;
                    }
                    if ($product['stock'] < $cartQuantity) {
                        $_SESSION['error_message'] = "Checkout gagal! Stok untuk '{$product['name']}' tidak mencukupi. Stok tersedia: {$product['stock']}.";
                        $canProceed = false;
                        break;
                    }
                }

                if ($canProceed) {
                    // Kurangi stok dan hitung total
                    foreach ($_SESSION['cart'] as $cartProductId => $cartQuantity) {
                        foreach ($products as &$p) {
                            if ($p['id'] === $cartProductId) {
                                $p['stock'] -= $cartQuantity;
                                $subtotal = $p['price'] * $cartQuantity;
                                $total += $subtotal;
                                $transactionItems[] = ['name' => $p['name'], 'price' => $p['price'], 'quantity' => $cartQuantity, 'subtotal' => $subtotal];
                                break;
                            }
                        }
                    }

                    // Simpan perubahan stok
                    if (saveProducts($products)) {
                        // Simpan transaksi
                        $transactionId = 'TXN' . date('YmdHis') . rand(100, 999);
                        $transactions = loadTransactions();
                        $transactions[] = [
                            'id' => $transactionId,
                            'date' => date('Y-m-d H:i:s'),
                            'items' => $transactionItems,
                            'total' => $total,
                            'status' => 'completed',
                            'user' => $_SESSION['username']
                        ];
                        saveTransactions($transactions);

                        $_SESSION['cart'] = [];
                        $_SESSION['success_message'] = "Checkout berhasil! ID Transaksi: {$transactionId}. Total: " . formatRupiah($total);
                    } else {
                        $_SESSION['error_message'] = "Checkout gagal! Tidak dapat menyimpan perubahan stok.";
                    }
                }
            } elseif ($isLoggedIn && $role === 'user' && empty($_SESSION['cart'])) {
                $_SESSION['error_message'] = "Keranjang Anda kosong!";
            }
            break;
    }
    // Redirect untuk mencegah resubmission form pada refresh
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CV Tri Karya Ban</title>
    <style>
        :root {
            --primary-start: #667eea;
            --primary-end: #764ba2;
            --secondary-start: #2c3e50;
            --secondary-end: #34495e;
            --success-start: #27ae60;
            --success-end: #2ecc71;
            --warning-start: #f39c12;
            --warning-end: #e67e22;
            --danger-start: #e74c3c;
            --danger-end: #c0392b;
            --info-start: #3498db;
            --info-end: #2980b9;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, var(--primary-start) 0%, var(--primary-end) 100%);
            min-height: 100vh;
            line-height: 1.6;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        .header {
            background: linear-gradient(135deg, var(--secondary-start), var(--secondary-end));
            color: white;
            text-align: center;
            padding: 2rem;
            margin-bottom: 20px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
        }

        .header h1 {
            font-size: 2.5em;
            margin-bottom: 10px;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
        }

        .login-form {
            background: rgba(255, 255, 255, 0.95);
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            max-width: 450px;
            margin: 0 auto;
            backdrop-filter: blur(10px);
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2c3e50;
        }

        input[type="text"],
        input[type="password"],
        input[type="number"],
        textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            transition: border-color 0.3s ease;
            font-size: 16px;
        }

        input:focus {
            outline: none;
            border-color: var(--primary-start);
            box-shadow: 0 0 10px rgba(102, 126, 234, 0.2);
        }

        button {
            background: linear-gradient(135deg, var(--primary-start), var(--primary-end));
            color: white;
            padding: 12px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            font-size: 14px;
        }

        button:disabled {
            background: #bdc3c7;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        button:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }

        .btn-success {
            background: linear-gradient(135deg, var(--success-start), var(--success-end));
        }

        .btn-warning {
            background: linear-gradient(135deg, var(--warning-start), var(--warning-end));
        }

        .btn-danger {
            background: linear-gradient(135deg, var(--danger-start), var(--danger-end));
        }

        .btn-info {
            background: linear-gradient(135deg, var(--info-start), var(--info-end));
        }

        .btn-small {
            padding: 8px 12px;
            font-size: 12px;
        }

        .alert {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 15px;
            font-weight: 600;
        }

        .alert-error {
            background: #ffebee;
            color: #c62828;
            border: 1px solid #ef5350;
        }

        .alert-success {
            background: #e8f5e8;
            color: #2e7d32;
            border: 1px solid #4caf50;
        }

        .user-info {
            background: rgba(255, 255, 255, 0.95);
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            backdrop-filter: blur(10px);
        }

        .logout-btn {
            background: linear-gradient(135deg, var(--danger-start), var(--danger-end));
            text-decoration: none;
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .logout-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(231, 76, 60, 0.3);
        }

        .content {
            background: rgba(255, 255, 255, 0.95);
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            backdrop-filter: blur(10px);
        }

        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            margin-top: 25px;
        }

        .product-card {
            border: none;
            padding: 25px;
            border-radius: 15px;
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
        }

        .product-name {
            font-weight: 700;
            margin-bottom: 15px;
            color: #2c3e50;
            font-size: 18px;
        }

        .product-price {
            color: var(--success-start);
            font-size: 22px;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .product-stock {
            color: #666;
            font-size: 14px;
            margin-bottom: 15px;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: linear-gradient(135deg, var(--primary-start), var(--primary-end));
            color: white;
            padding: 25px;
            border-radius: 15px;
            text-align: center;
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.3);
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-number {
            font-size: 2.5em;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .credentials {
            background: linear-gradient(135deg, #74b9ff, #0984e3);
            color: white;
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 25px;
        }

        .credentials h3 {
            margin-bottom: 15px;
            font-size: 18px;
        }

        .badge {
            background: var(--success-start);
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            margin-left: 10px;
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            overflow: auto;
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background-color: white;
            padding: 30px;
            border-radius: 15px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.3);
            max-height: 90vh;
            overflow-y: auto;
            position: relative;
        }

        .close {
            color: #aaa;
            position: absolute;
            top: 15px;
            right: 20px;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }

        .close:hover {
            color: #000;
        }

        .cart-section {
            background: linear-gradient(135deg, #55a3ff, #3742fa);
            color: white;
            padding: 20px;
            border-radius: 15px;
            margin-top: 25px;
        }

        .cart-item {
            background: rgba(255, 255, 255, 0.1);
            padding: 15px;
            margin: 10px 0;
            border-radius: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .contact-section {
            background: linear-gradient(135deg, #74b9ff, #0984e3);
            color: white;
            padding: 25px;
            border-radius: 15px;
            margin-top: 30px;
            text-align: center;
        }

        .contact-section h3 {
            margin-bottom: 15px;
            font-size: 20px;
        }

        .button-group {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: auto;
            padding-top: 15px;
        }

        .button-group button,
        .button-group .btn {
            flex: 1;
            min-width: 100px;
        }

        .transaction-history {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-top: 20px;
        }

        .transaction-item {
            background: white;
            padding: 15px;
            margin: 10px 0;
            border-radius: 8px;
            border-left: 4px solid var(--success-start);
        }

        @media (max-width: 768px) {
            .container {
                padding: 10px;
            }

            .header h1 {
                font-size: 2em;
            }

            .product-grid,
            .stats {
                grid-template-columns: 1fr;
                gap: 15px;
            }

            .user-info {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }

            .button-group {
                flex-direction: column;
            }

            .modal-content {
                margin: 5% auto;
                width: 95%;
                padding: 20px;
            }

            .cart-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="header">
            <h1>🚗 CV Tri Karya Ban</h1>
            <p>Jual Beli Ban Baru Dan Vulkanisir - Kebutuhan Segala Ban Mobil Pribadi Dan Truk</p>
        </div>

        <!-- ========================================================= -->
        <!-- JAWABAN SOAL P2: MENU NAVIGASI (Bobot 60%)                -->
        <!-- ========================================================= -->
       <nav style="background: #2c3e50; padding: 12px 20px; border-radius: 8px; margin-bottom: 20px; display: flex; justify-content: center; align-items: center; gap: 20px; flex-wrap: wrap;">
    <a href="main.php" style="color: white; text-decoration: none; font-weight: bold; font-family: sans-serif; padding: 8px 16px; background: rgba(255,255,255,0.15); border-radius: 6px;">🏠 Beranda</a>
    <a href="kesan.php" style="color: white; text-decoration: none; font-family: sans-serif; padding: 8px 16px;">📝 Kesan & Pesan</a>
    <a href="https://maps.app.goo.gl/whWaVWSSc8T5F8q4A" target="_blank" style="color: white; text-decoration: none; font-family: sans-serif; padding: 8px 16px;">📍 Lokasi Utama</a>
    <a href="https://maps.app.goo.gl/TDyAfPtBedXb2CUD9" target="_blank" style="color: white; text-decoration: none; font-family: sans-serif; padding: 8px 16px;">📍 Cabang Toko</a>
</nav>

        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['success_message']); ?></div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>
        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($_SESSION['error_message']); ?></div>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>
        
        <?php if (!$isLoggedIn): ?>
            <div class="login-form">
                <h2 style="text-align: center; margin-bottom: 25px; color: #2c3e50;">Login ke Sistem</h2>
                <div class="credentials">
                    <h3>🔑 Login Untuk Ke Katalog Produk:</h3>
                    <p><strong>Username: user, password: user123</strong></p>
                </div>
                <form method="POST" action="">
                    <div class="form-group">
                        <label>Username:</label>
                        <input type="text" name="username" required>
                    </div>
                    <div class="form-group">
                        <label>Password:</label>
                        <input type="password" name="password" required>
                    </div>
                    <!-- JAWABAN SOAL P1: EVENT HANDLER (Bobot 20%) pada Submit Form & Klik tombol -->
                    <button type="submit" name="login" style="width: 100%; font-size: 16px; padding: 15px;">🔐 Login Sekarang</button>
                </form>
            </div>

        <?php else: ?>
            <div class="user-info">
    <div>
        <strong style="font-size: 18px;">Selamat datang, <?php echo ucfirst(htmlspecialchars($_SESSION['username'])); ?>! 👋</strong>
        <span class="badge"><?php echo strtoupper(htmlspecialchars($role)); ?></span>
    </div>
    <div style="display: flex; gap: 10px; align-items: center;">
        <!-- Tombol duplikat dihapus karena sudah ada di Menu Navigasi (P2) atas -->
        <a href="?logout=1" class="logout-btn">🚪 Logout</a>
    </div>
</div>

            <div class="content">
                <?php if ($role === 'owner'): ?>
                    <h2 style="margin-bottom: 20px; color: #2c3e50;">🏢 Dashboard Owner</h2>
                    <p style="margin-bottom: 25px; font-size: 16px;">Anda memiliki akses penuh ke sistem manajemen toko.</p>

                    <div class="stats">
                        <?php
                        $products = loadProducts();
                        $transactions = loadTransactions();
                        ?>
                        <div class="stat-card">
                            <div class="stat-number"><?php echo count($products); ?></div>
                            <div>Total Produk</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-number"><?php echo array_sum(array_column($products, 'stock')); ?></div>
                            <div>Total Stok</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-number"><?php echo formatRupiah(getTotalInventoryValue()); ?></div>
                            <div>Nilai Inventory</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-number"><?php echo count($transactions); ?></div>
                            <div>Total Transaksi</div>
                        </div>
                    </div>

                    <div style="margin-bottom: 20px;">
                        <!-- JAWABAN SOAL P1: Event Handler onclick="openAddProductModal()" -->
                        <button class="btn-success" onclick="openAddProductModal()">➕ Tambah Produk Baru</button>
                    </div>

                    <h3 style="margin-bottom: 20px; color: #2c3e50;">📊 Laporan Lengkap Produk</h3>
                    <div class="product-grid" id="owner-product-grid">
                        <div style="text-align: center; padding: 40px; color: #666;">
                            🔄 Memuat data produk...
                        </div>
                    </div>

                    <?php if (!empty($transactions)): ?>
                        <div class="transaction-history">
                            <h3>📋 Riwayat Transaksi</h3>
                            <?php foreach (array_reverse($transactions) as $transaction): ?>
                                <div class="transaction-item">
                                    <strong>ID: <?php echo htmlspecialchars($transaction['id']); ?></strong>
                                    <br>Tanggal: <?php echo $transaction['date']; ?>
                                    <br>User: <?php echo htmlspecialchars($transaction['user'] ?? 'Unknown'); ?>
                                    <br>Total: <?php echo formatRupiah($transaction['total']); ?>
                                    <br>Status: <span style="color: #27ae60;">✅ <?php echo ucfirst($transaction['status']); ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                <?php elseif ($role === 'admin'): ?>
                    <?php $products = loadProducts(); ?>
                    <h2 style="margin-bottom: 20px; color: #2c3e50;">⚙️ Dashboard Admin</h2>
                    <p style="margin-bottom: 25px; font-size: 16px;">Anda dapat mengelola produk dan stok dengan efisien.</p>
                    <div class="stats">
                        <div class="stat-card">
                            <div class="stat-number"><?php echo count($products); ?></div>
                            <div>Total Jenis Produk</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-number"><?php echo array_sum(array_column($products, 'stock')); ?></div>
                            <div>Total Stok Keseluruhan</div>
                        </div>
                    </div>
                    <h3 style="margin-top: 30px; margin-bottom: 20px; color: #2c3e50;">📦 Manajemen Produk & Stok</h3>
                    <div class="product-grid" id="admin-product-grid">
                        <div style="text-align: center; padding: 40px; color: #666;">
                            🔄 Memuat data produk...
                        </div>
                    </div>

                <?php elseif ($role === 'user'): ?>
                    <h2 style="margin-bottom: 20px; color: #2c3e50;">🛒 Katalog Produk</h2>
                    <p style="margin-bottom: 25px; font-size: 16px;">Pilih ban terbaik untuk kendaraan Anda.</p>
                    <div class="product-grid" id="user-product-grid">
                        <div style="text-align: center; padding: 40px; color: #666;">
                            🔄 Memuat data produk...
                        </div>
                    </div>

                    <?php if (!empty($_SESSION['cart'])): ?>
                        <div class="cart-section">
                            <h3 style="margin-bottom: 15px;">🛍️ Keranjang Belanja Anda</h3>
                            <?php
                            $totalCart = 0;
                            foreach ($_SESSION['cart'] as $productId => $quantity):
                                $product = getProductById($productId);
                                if ($product):
                                    $subtotal = $product['price'] * $quantity;
                                    $totalCart += $subtotal;
                                    ?>
                                    <div class="cart-item">
                                        <div>
                                            <strong><?php echo htmlspecialchars($product['name']); ?></strong><br>
                                            <small><?php echo $quantity; ?> x <?php echo formatRupiah($product['price']); ?> = <?php echo formatRupiah($subtotal); ?></small>
                                        </div>
                                        <form method="POST" action="" style="display: inline;">
                                            <input type="hidden" name="product_id" value="<?php echo $productId; ?>">
                                            <input type="hidden" name="action" value="remove_from_cart">
                                            <button type="submit" class="btn-danger btn-small">Hapus</button>
                                        </form>
                                    </div>
                                <?php endif; endforeach; ?>
                            <hr style="margin: 20px 0; border-color: rgba(255,255,255,0.2);">
                            <div style="text-align: right; font-size: 18px; font-weight: bold;">Total: <?php echo formatRupiah($totalCart); ?></div>
                            <div class="button-group" style="margin-top: 20px; justify-content: flex-end;">
                                <form method="POST" action=""><input type="hidden" name="action" value="clear_cart"><button type="submit" class="btn-warning">Kosongkan</button></form>
                                <form method="POST" action=""><input type="hidden" name="action" value="checkout"><button type="submit" class="btn-success">✅ Checkout</button></form>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php
                    $transactions = loadTransactions();
                    $userTransactions = array_filter($transactions, function ($t) {
                        return isset($t['user']) && $t['user'] === $_SESSION['username'];
                    });
                    ?>
                    <?php if (!empty($userTransactions)): ?>
                        <div class="transaction-history" style="background: #e9ecef;">
                            <h3 style="color: #2c3e50;">📜 Riwayat Transaksi Anda</h3>
                            <?php foreach (array_reverse($userTransactions) as $transaction): ?>
                                <div class="transaction-item">
                                    <strong>ID: <?php echo htmlspecialchars($transaction['id']); ?></strong>
                                    <br>Tanggal: <?php echo $transaction['date']; ?>
                                    <br>Total: <?php echo formatRupiah($transaction['total']); ?>
                                    <br>Status: <span style="color: #27ae60;">✅ <?php echo ucfirst($transaction['status']); ?></span>
                                    <ul style="padding-left: 20px; margin-top: 5px;">
                                        <?php foreach ($transaction['items'] as $item): ?>
                                            <li><small><?php echo htmlspecialchars($item['name']); ?> (<?php echo $item['quantity']; ?> pcs)</small></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="contact-section">
            <h3>Ada Pertanyaan?</h3>
            <p>Hubungi kami di trikarya.ban@example.com atau telepon 0812-3456-7890.</p>
            <p>Jl Outer Ringroad cengkareng No 16 Cengkareng Barat, Jakarta Barat</p>
        </div>
    </div>

    <!-- MODAL EDIT & RESTOCK (P1 Event Handler: onclick="closeModal(...)") -->
    <div id="editModal" class="modal" style="display: none;">
        <div class="modal-content"><span class="close" onclick="closeModal('editModal')">×</span>
            <h2 style="margin-bottom: 20px;">✏️ Edit Produk</h2>
            <form method="POST" action=""><input type="hidden" name="action" value="edit_product"><input type="hidden" id="editProductId" name="product_id">
                <div class="form-group"><label for="editName">Nama Produk:</label><input type="text" id="editName" name="name" required></div>
                <div class="form-group"><label for="editPrice">Harga:</label><input type="number" id="editPrice" name="price" min="1" required></div>
                <div class="form-group"><label for="editStock">Stok:</label><input type="number" id="editStock" name="stock" min="0" required></div>
                <button type="submit" class="btn-success">Simpan Perubahan</button>
            </form>
        </div>
    </div>

    <div id="restockModal" class="modal" style="display: none;">
        <div class="modal-content"><span class="close" onclick="closeModal('restockModal')">×</span>
            <h2 style="margin-bottom: 20px;">📦 Restock Produk</h2>
            <form method="POST" action=""><input type="hidden" name="action" value="restock"><input type="hidden" id="restockProductId" name="product_id">
                <div class="form-group"><label for="additionalStock">Jumlah Stok Tambahan:</label><input type="number" name="additional_stock" id="additionalStock" min="1" value="1" required></div>
                <button type="submit" class="btn-warning">Tambah Stok</button>
            </form>
        </div>
    </div>

    <?php if ($isLoggedIn && $role === 'owner'): ?>
        <div id="addProductModal" class="modal" style="display: none;">
            <div class="modal-content"><span class="close" onclick="closeModal('addProductModal')">×</span>
                <h2 style="margin-bottom: 20px;">➕ Tambah Produk Baru</h2>
                <form method="POST" action=""><input type="hidden" name="action" value="add_product">
                    <div class="form-group"><label for="addName">Nama Produk:</label><input type="text" id="addName" name="name" required></div>
                    <div class="form-group"><label for="addPrice">Harga:</label><input type="number" id="addPrice" name="price" min="1" required></div>
                    <div class="form-group"><label for="addStock">Stok Awal:</label><input type="number" id="addStock" name="stock" min="0" required></div>
                    <button type="submit" class="btn-success">Tambahkan Produk</button>
                </form>
            </div>
        </div>

        <div id="deleteModal" class="modal" style="display: none;">
            <div class="modal-content"><span class="close" onclick="closeModal('deleteModal')">×</span>
                <h2 style="margin-bottom: 10px; color: var(--danger-start);">🗑️ Konfirmasi Hapus</h2>
                <p id="deleteModalText" style="margin-bottom: 25px;">Apakah Anda yakin ingin menghapus produk ini?</p>
                <form method="POST" action="" id="deleteForm" style="display: flex; gap: 10px; justify-content: flex-end;">
                    <input type="hidden" name="action" value="delete_product">
                    <input type="hidden" id="deleteProductId" name="product_id">
                    <button type="button" onclick="closeModal('deleteModal')" class="btn-info">Batal</button>
                    <button type="submit" class="btn-danger">Ya, Hapus</button>
                </form>
            </div>
        </div>
    <?php endif; ?>
</body>

    <script>
        function openModal(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.style.display = 'flex';
            }
        }

        function closeModal(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.style.display = 'none';
            }
        }

        window.onclick = function (event) {
            const modals = document.getElementsByClassName('modal');
            for (let i = 0; i < modals.length; i++) {
                if (event.target == modals[i]) {
                    modals[i].style.display = "none";
                }
            }
        }

        function openEditModal(product) {
            document.getElementById('editProductId').value = product.id;
            document.getElementById('editName').value = product.name;
            document.getElementById('editPrice').value = product.price;
            document.getElementById('editStock').value = product.stock;
            openModal('editModal');
        }

        function openRestockModal(productId) {
            document.getElementById('restockProductId').value = productId;
            document.getElementById('additionalStock').value = 1;
            openModal('restockModal');
        }

        <?php if ($isLoggedIn && $role === 'owner'): ?>
            function openAddProductModal() {
                openModal('addProductModal');
            }

            function openDeleteModal(productId, productName) {
                document.getElementById('deleteProductId').value = productId;
                document.getElementById('deleteModalText').innerHTML = `Apakah Anda yakin ingin menghapus produk "<strong>${productName}</strong>"? Tindakan ini tidak dapat dibatalkan.`;
                openModal('deleteModal');
            }

        <?php endif; ?>

        // ===================================================================================
        // SISTEM REAL-TIME UNTUK SINKRONISASI DATA
        // ===================================================================================

        <?php if ($isLoggedIn): ?>
            // Data lokal untuk perbandingan
            let localProducts = [];
            let isRealTimeActive = true;

            // Fungsi untuk mengambil data terbaru dari server
            async function fetchLatestData() {
                if (!isRealTimeActive) return;

                try {
                    const response = await fetch('api.php?data=products');
                    if (!response.ok) {
                        console.error('Failed to fetch data from server');
                        return;
                    }

                    const newProducts = await response.json();

                    // Cek apakah ada perubahan data
                    if (JSON.stringify(newProducts) !== JSON.stringify(localProducts)) {
                        console.log('📡 Data berubah! Memperbarui tampilan...');
                        localProducts = newProducts;
                        updateProductDisplay();
                        showNotification('Data produk telah diperbarui secara real-time!');
                    }
                } catch (error) {
                    console.error('Error fetching real-time data:', error);
                }
            }

            // Fungsi untuk update tampilan produk berdasarkan role
            function updateProductDisplay() {
                let productGrid;
                <?php if ($role === 'owner'): ?>
                    productGrid = document.getElementById('owner-product-grid');
                <?php elseif ($role === 'admin'): ?>
                    productGrid = document.getElementById('admin-product-grid');
                <?php elseif ($role === 'user'): ?>
                    productGrid = document.getElementById('user-product-grid');
                <?php endif; ?>

                if (!productGrid) return;

                // Simpan posisi scroll
                const scrollPosition = window.pageYOffset;

                // Update berdasarkan role user
                <?php if ($role === 'owner'): ?>
                    updateOwnerProductGrid();
                <?php elseif ($role === 'admin'): ?>
                    updateAdminProductGrid();
                <?php elseif ($role === 'user'): ?>
                    updateUserProductGrid();
                <?php endif; ?>

                // Restore posisi scroll
                setTimeout(() => {
                    window.scrollTo(0, scrollPosition);
                }, 100);
            }

            <?php if ($role === 'owner'): ?>
                function updateOwnerProductGrid() {
                    const productGrid = document.getElementById('owner-product-grid');
                    productGrid.innerHTML = '';

                    localProducts.forEach(product => {
                        const productCard = document.createElement('div');
                        productCard.className = 'product-card';

                        productCard.innerHTML = `
                        <div class="product-name">${escapeHtml(product.name)}</div>
                        <div class="product-price">${formatRupiahJS(product.price)}</div>
                        <div class="product-stock">Stok: ${product.stock} unit</div>
                        <div style="margin: 15px 0;"><small style="color: #666;">ID: ${product.id}</small></div>
                        <div class="button-group">
                            <button class="btn-info" onclick="openEditModalFromJS(${product.id})">✏️ Edit</button>
                            <button class="btn-warning" onclick="openRestockModal(${product.id})">📦 Restock</button>
                            <button class="btn-danger btn-small" onclick="openDeleteModalFromJS(${product.id})">🗑️ Hapus</button>
                        </div>
                `;
                        productGrid.appendChild(productCard);
                    });
                }
            <?php endif; ?>

            <?php if ($role === 'admin'): ?>
                function updateAdminProductGrid() {
                    const productGrid = document.getElementById('admin-product-grid');
                    productGrid.innerHTML = '';

                    localProducts.forEach(product => {
                        const productCard = document.createElement('div');
                        productCard.className = 'product-card';

                        productCard.innerHTML = `
                        <div class="product-name">${escapeHtml(product.name)}</div>
                        <div class="product-price">${formatRupiahJS(product.price)}</div>
                        <div class="product-stock">Stok: ${product.stock} unit</div>
                        <div style="margin: 15px 0;"><small style="color: #666;">ID: ${product.id}</small></div>
                        <div class="button-group">
                            <button class="btn-info" onclick="openEditModalFromJS(${product.id})">✏️ Edit</button>
                            <button class="btn-warning" onclick="openRestockModal(${product.id})">📦 Restock</button>
                        </div>
                `;
                        productGrid.appendChild(productCard);
                    });
                }
            <?php endif; ?>

            <?php if ($role === 'user'): ?>
                function updateUserProductGrid() {
                    const productGrid = document.getElementById('user-product-grid');
                    productGrid.innerHTML = '';

                    localProducts.forEach(product => {
                        const productCard = document.createElement('div');
                        productCard.className = 'product-card';
                        const isOutOfStock = product.stock <= 0;

                        productCard.innerHTML = `
                        <div class="product-name">${escapeHtml(product.name)}</div>
                        <div class="product-price">${formatRupiahJS(product.price)}</div>
                        <div class="product-stock">Stok Tersedia: ${product.stock} unit</div>
                        <form method="POST" action="" style="margin-top: auto; padding-top: 15px;">
                            <input type="hidden" name="product_id" value="${product.id}">
                            <input type="hidden" name="action" value="add_to_cart">
                            <div class="form-group" style="display: flex; gap: 10px; align-items: center;">
                                <input type="number" name="quantity" value="1" min="1" max="${product.stock}" 
                                       style="width: 80px; padding: 10px;" required ${isOutOfStock ? 'disabled' : ''}>
                                <button type="submit" class="btn-success" ${isOutOfStock ? 'disabled' : ''}>➕ Tambah</button>
                            </div>
                            ${isOutOfStock ? '<small style="color: red;">Stok Habis</small>' : ''}
                        </form>
                `;
                        productGrid.appendChild(productCard);
                    });
                }
            <?php endif; ?>

            // Fungsi helper untuk modal dari JavaScript
            function openEditModalFromJS(productId) {
                const product = localProducts.find(p => p.id === productId);
                if (product) {
                    openEditModal(product);
                }
            }

            function openDeleteModalFromJS(productId) {
                const product = localProducts.find(p => p.id === productId);
                if (product) {
                    openDeleteModal(productId, product.name);
                }
            }

            // Helper functions
            function escapeHtml(text) {
                const div = document.createElement('div');
                div.textContent = text;
                return div.innerHTML;
            }

            function formatRupiahJS(amount) {
                return new Intl.NumberFormat('id-ID', {
                    style: 'currency',
                    currency: 'IDR',
                    minimumFractionDigits: 0
                }).format(amount);
            }

            // Fungsi untuk menampilkan notifikasi real-time
            function showNotification(message) {
                // Hapus notifikasi lama
                const existing = document.getElementById('realtime-notif');
                if (existing) existing.remove();

                // Buat notifikasi baru
                const notif = document.createElement('div');
                notif.id = 'realtime-notif';
                notif.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                background: linear-gradient(135deg, #27ae60, #2ecc71);
                color: white;
                padding: 15px 20px;
                border-radius: 10px;
                z-index: 10000;
                box-shadow: 0 5px 20px rgba(0,0,0,0.3);
                animation: slideIn 0.3s ease-out;
                font-size: 14px;
                max-width: 300px;
            `;
                notif.innerHTML = `🔄 ${message}`;

                // Tambahkan CSS animation jika belum ada
                if (!document.getElementById('realtime-styles')) {
                    const style = document.createElement('style');
                    style.id = 'realtime-styles';
                    style.textContent = `
                        @keyframes slideIn {
                            from { transform: translateX(100%); opacity: 0; }
                            to { transform: translateX(0); opacity: 1; }
                        }
                    `;
                    document.head.appendChild(style);
                }

                document.body.appendChild(notif);

                // Auto remove setelah 4 detik
                setTimeout(() => {
                    if (notif.parentNode) notif.remove();
                }, 4000);
            }

            // Inisialisasi real-time monitoring
            document.addEventListener('DOMContentLoaded', function () {
                console.log('🚀 Real-time monitoring started for role: <?php echo $role; ?>');

                // Load data awal untuk menggantikan PHP foreach
                updateProductDisplay();

                // Update setiap 3 detik
                const realTimeInterval = setInterval(fetchLatestData, 3000);

                // Update saat tab kembali focus
                document.addEventListener('visibilitychange', function () {
                    if (!document.hidden && isRealTimeActive) {
                        fetchLatestData();
                    }
                });

                // Cleanup saat halaman ditutup
                window.addEventListener('beforeunload', function () {
                    isRealTimeActive = false;
                    clearInterval(realTimeInterval);
                });

                // Indikator real-time status
                setTimeout(() => {
                    showNotification('Real-time sync aktif! Perubahan akan muncul otomatis.');
                }, 1000);
            });

        <?php endif; ?>
    </script>

</body>

</html>