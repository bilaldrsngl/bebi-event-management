<?php
require_once 'db.php';

// Önce veritabanını sil ve yeniden oluştur
$sql = "DROP DATABASE IF EXISTS " . DB_NAME;
mysqli_query($conn, $sql);

$sql = "CREATE DATABASE " . DB_NAME;
if (mysqli_query($conn, $sql)) {
    mysqli_select_db($conn, DB_NAME);
    
    // SQL dosyasını oku
    $sql = file_get_contents(__DIR__ . '/database.sql');
    
    // SQL komutlarını çalıştır
    if (mysqli_multi_query($conn, $sql)) {
        do {
            // Sonuçları temizle
            if ($result = mysqli_store_result($conn)) {
                mysqli_free_result($result);
            }
        } while (mysqli_next_result($conn));
        
        echo "Veritabanı ve tablolar başarıyla oluşturuldu!<br>";
        echo "Admin kullanıcısı oluşturuldu:<br>";
        echo "Email: admin@bebi.com<br>";
        echo "Şifre: admin123<br>";
        echo "<a href='../login.php'>Giriş sayfasına git</a>";
    } else {
        echo "Hata: " . mysqli_error($conn);
    }
} else {
    echo "Veritabanı oluşturma hatası: " . mysqli_error($conn);
}

mysqli_close($conn);
?> 