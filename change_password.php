<?php
session_start();
require_once 'config/db.php';

// Oturum kontrolü
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    // Validasyon
    if (empty($current_password)) {
        $errors[] = "Mevcut şifre gereklidir.";
    }

    if (empty($new_password)) {
        $errors[] = "Yeni şifre gereklidir.";
    } elseif (strlen($new_password) < 6) {
        $errors[] = "Yeni şifre en az 6 karakter olmalıdır.";
    }

    if ($new_password !== $confirm_password) {
        $errors[] = "Yeni şifreler eşleşmiyor.";
    }

    if (empty($errors)) {
        // Mevcut şifreyi kontrol et
        $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        if (password_verify($current_password, $user['password'])) {
            // Yeni şifreyi hashle ve güncelle
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            $stmt = $conn->prepare("UPDATE users SET password = ?, is_first_login = FALSE WHERE id = ?");
            $stmt->bind_param("si", $hashed_password, $_SESSION['user_id']);
            
            if ($stmt->execute()) {
                $success = true;
                // 3 saniye sonra dashboard'a yönlendir
                header("refresh:3;url=user/dashboard.php");
            } else {
                $errors[] = "Şifre güncellenirken bir hata oluştu.";
            }
        } else {
            $errors[] = "Mevcut şifre yanlış.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Şifre Değiştir - BeBi</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header class="header">
        <div class="container">
            <nav class="navbar">
                <a href="index.php" class="logo">BeBi</a>
                <div class="nav-links">
                    <a href="logout.php">Çıkış Yap</a>
                </div>
            </nav>
        </div>
    </header>

    <main class="container">
        <div class="form-container">
            <h2>İlk Giriş - Şifre Değiştir</h2>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    Şifreniz başarıyla güncellendi! Ana sayfaya yönlendiriliyorsunuz...
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <?php foreach ($errors as $error): ?>
                        <p><?php echo htmlspecialchars($error); ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="current_password">Mevcut Şifre</label>
                    <input type="password" id="current_password" name="current_password" class="form-control" required>
                </div>

                <div class="form-group">
                    <label for="new_password">Yeni Şifre</label>
                    <input type="password" id="new_password" name="new_password" class="form-control" required>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Yeni Şifre Tekrar</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
                </div>

                <button type="submit" class="btn">Şifreyi Değiştir</button>
            </form>
        </div>
    </main>

    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>BeBi</h3>
                    <p>Etkinlik yönetim sistemimiz ile unutulmaz anılar biriktirin.</p>
                </div>
                <div class="footer-section">
                    <h3>Hızlı Bağlantılar</h3>
                    <ul>
                        <li><a href="about.php">Hakkımızda</a></li>
                        <li><a href="contact.php">İletişim</a></li>
                        <li><a href="faq.php">SSS</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h3>İletişim</h3>
                    <p>Email: info@example.com</p>
                    <p>Tel: +90 (XXX) XXX XX XX</p>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2024 BeBi. Tüm hakları saklıdır.</p>
            </div>
        </div>
    </footer>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="assets/js/main.js"></script>
</body>
</html> 