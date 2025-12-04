<?php
// Veritabanı bağlantı bilgileri
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'bebi_db';

// Veritabanı bağlantısını oluştur
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

// Bağlantı hatası kontrolü
if ($conn->connect_error) {
    die("Veritabanı bağlantı hatası: " . $conn->connect_error);
}

// Türkçe karakter desteği için karakter setini ayarla
$conn->set_charset("utf8mb4");
?> 