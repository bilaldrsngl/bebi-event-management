<?php
// Veritabanı bağlantı bilgileri
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';

try {
    // MySQL bağlantısı
    $conn = new mysqli($db_host, $db_user, $db_pass);
    
    if ($conn->connect_error) {
        throw new Exception("Veritabanı bağlantı hatası: " . $conn->connect_error);
    }

    // SQL dosyasını oku
    $sql = file_get_contents('sql/create_database.sql');
    
    // SQL komutlarını çalıştır
    if ($conn->multi_query($sql)) {
        echo "Veritabanı ve tablolar başarıyla oluşturuldu!";
    } else {
        throw new Exception("SQL hatası: " . $conn->error);
    }

} catch (Exception $e) {
    die("Hata: " . $e->getMessage());
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}
?> 