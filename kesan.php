<?php
session_start();

// Simplified login check - set default user for testing
if (!isset($_SESSION['username'])) {
    $_SESSION['username'] = 'guest';
    $_SESSION['role'] = 'user';
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kesan dan Pesan - Sistem Manajemen Toko Ban</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            margin: 0;
            padding: 20px;
            background-color: #f4f4f4;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background-color: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #333;
            text-align: center;
            margin-bottom: 30px;
        }
        .section {
            margin-bottom: 30px;
        }
        .section h2 {
            color: #444;
            border-bottom: 2px solid #ddd;
            padding-bottom: 10px;
        }
        .back-button {
            display: inline-block;
            padding: 10px 20px;
            background-color: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin-top: 20px;
        }
        .back-button:hover {
            background-color: #0056b3;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Kesan dan Pesan</h1>
        
        <div class="section">
            <h2>Kesan</h2>
            <p>
                Sistem Manajemen Toko Ban ini merupakan aplikasi yang dirancang untuk memudahkan pengelolaan inventory dan transaksi penjualan ban. 
                Beberapa kesan yang dapat disampaikan:
            </p>
            <ul>
                <li>Interface yang user-friendly dan mudah dipahami</li>
                <li>Sistem keamanan dengan multiple user roles (owner, admin, user)</li>
                <li>Manajemen stok yang real-time dan akurat</li>
                <li>Pencatatan transaksi yang terorganisir</li>
                <li>Penyimpanan data yang aman menggunakan sistem file-based JSON</li>
            </ul>
        </div>

        <div class="section">
            <h2>Pesan</h2>
            <p>
                Untuk pengembangan sistem ke depannya, beberapa saran yang dapat diberikan:
            </p>
            <ul>
                <li>Penambahan fitur laporan penjualan dalam bentuk grafik</li>
                <li>Implementasi sistem backup data otomatis</li>
                <li>Penambahan fitur notifikasi stok menipis</li>
                <li>Pengembangan interface mobile-responsive</li>
                <li>Penambahan fitur export data ke format Excel atau PDF</li>
            </ul>
        </div>

        <div class="section">
            <h2>Kesimpulan</h2>
            <p>
                Secara keseluruhan, sistem ini telah berhasil mengimplementasikan fungsi-fungsi dasar yang dibutuhkan
                untuk manajemen toko ban. Dengan penyimpanan berbasis file JSON, sistem ini menjadi ringan namun tetap
                handal dalam menangani data real-time. Pengembangan lebih lanjut dapat dilakukan untuk menambah 
                fungsionalitas dan meningkatkan pengalaman pengguna.
            </p>
        </div>

        <?php if (file_exists('main.php')): ?>
            <a href="main.php" class="back-button">Kembali ke Menu Utama</a>
        <?php endif; ?>
    </div>
</body>
</html>
