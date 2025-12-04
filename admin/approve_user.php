<?php
session_start();
require_once '../config/db.php';

// Admin kontrolü
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_id'])) {
    $user_id = (int)$_POST['user_id'];
    
    // Önce kullanıcının mevcut durumunu kontrol et
    $check_stmt = $conn->prepare("SELECT id, is_approved, role FROM users WHERE id = ?");
    $check_stmt->bind_param("i", $user_id);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        
        // Kullanıcıyı onayla
        $update_stmt = $conn->prepare("UPDATE users SET is_approved = 1, role = 'user' WHERE id = ?");
        $update_stmt->bind_param("i", $user_id);
        
        if ($update_stmt->execute()) {
            // Güncelleme başarılı oldu mu kontrol et
            if ($update_stmt->affected_rows > 0) {
                // Kullanıcı bilgilerini al
                $info_stmt = $conn->prepare("SELECT email, name, phone FROM users WHERE id = ?");
                $info_stmt->bind_param("i", $user_id);
                $info_stmt->execute();
                $user_info = $info_stmt->get_result()->fetch_assoc();
                
                $_SESSION['success'] = "Kullanıcı başarıyla onaylandı. Artık giriş yapabilir.";
                
                // Log için
                error_log("Kullanıcı onaylandı - ID: " . $user_id . ", Email: " . $user_info['email']);
            } else {
                $_SESSION['error'] = "Kullanıcı zaten onaylı olabilir.";
                error_log("Kullanıcı onaylama hatası - Değişiklik yapılmadı - ID: " . $user_id);
            }
        } else {
            $_SESSION['error'] = "Kullanıcı onaylanırken bir hata oluştu: " . $conn->error;
            error_log("Kullanıcı onaylama hatası - SQL Hatası: " . $conn->error);
        }
    } else {
        $_SESSION['error'] = "Kullanıcı bulunamadı.";
        error_log("Kullanıcı onaylama hatası - Kullanıcı bulunamadı - ID: " . $user_id);
    }
} else {
    $_SESSION['error'] = "Geçersiz istek.";
    error_log("Kullanıcı onaylama hatası - Geçersiz istek - POST verisi eksik");
}

// Yönlendirme
header('Location: users.php');
exit(); 