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
    
    // Kullanıcıyı reddet (sil)
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'user' AND is_approved = 0");
    $stmt->bind_param("i", $user_id);
    
    if ($stmt->execute()) {
        // Kullanıcı bilgilerini al (silmeden önce)
        $stmt = $conn->prepare("SELECT email, name FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        
        // Email gönderme işlemi burada yapılabilir
        // mail($user['email'], "Hesap Reddedildi", "Sayın " . $user['name'] . ", maalesef hesabınız reddedilmiştir.");
        
        $_SESSION['success'] = "Kullanıcı başarıyla reddedildi.";
    } else {
        $_SESSION['error'] = "Kullanıcı reddedilirken bir hata oluştu.";
    }
}

header('Location: dashboard.php');
exit(); 