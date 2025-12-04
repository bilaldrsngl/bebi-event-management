<?php
session_start();
require_once 'config/db.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $password_confirm = $_POST['password_confirm'];
    $name = trim($_POST['name']);
    $surname = trim($_POST['surname']);
    $phone = trim($_POST['phone']);

    // Validasyon
    if (empty($email)) {
        $error = "Email adresi gereklidir.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Geçerli bir email adresi giriniz.";
    }

    if (empty($password)) {
        $error = "Şifre gereklidir.";
    } elseif (strlen($password) < 6) {
        $error = "Şifre en az 6 karakter olmalıdır.";
    }

    if ($password !== $password_confirm) {
        $error = "Şifreler eşleşmiyor.";
    }

    if (empty($name)) {
        $error = "Ad gereklidir.";
    }

    if (empty($surname)) {
        $error = "Soyad gereklidir.";
    }

    if (empty($phone)) {
        $error = "Telefon numarası gereklidir.";
    }

    // Email kontrolü
    if (empty($error)) {
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $error = "Bu email adresi zaten kayıtlı.";
        } else {
            // Şifreyi hashle
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Kullanıcıyı kaydet
            $stmt = $conn->prepare("INSERT INTO users (email, password, name, surname, phone, role, is_approved) VALUES (?, ?, ?, ?, ?, 'user', 0)");
            $stmt->bind_param("sssss", $email, $hashed_password, $name, $surname, $phone);
            
            if ($stmt->execute()) {
                $success = "Kayıt başarıyla tamamlandı! Hesabınız admin onayından sonra aktif olacaktır. Onaylandığında email ile bilgilendirileceksiniz.";
                // Form verilerini temizle
                $email = $name = $surname = $phone = '';
            } else {
                $error = "Kayıt sırasında bir hata oluştu: " . $stmt->error;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kayıt Ol - BeBi</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/aos@next/dist/aos.css" />
    <style>
        :root {
            --primary-color: #4CAF50;
            --primary-dark: #45a049;
            --text-dark: #333;
            --text-light: #666;
            --bg-light: #f8f9fa;
            --white: #ffffff;
            --shadow-sm: 0 2px 8px rgba(0, 0, 0, 0.1);
            --shadow-md: 0 5px 15px rgba(0, 0, 0, 0.1);
            --shadow-lg: 0 8px 25px rgba(0, 0, 0, 0.1);
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }

        .register-container {
            width: 100%;
            max-width: 500px;
            background: var(--white);
            border-radius: 20px;
            box-shadow: var(--shadow-lg);
            overflow: hidden;
            position: relative;
        }

        .register-header {
            background: var(--white);
            padding: 2rem;
            text-align: center;
            position: relative;
        }

        .register-header::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 50px;
            height: 3px;
            background: var(--primary-color);
            border-radius: 3px;
        }

        .register-title {
            font-size: 1.8rem;
            color: var(--text-dark);
            margin-bottom: 0.5rem;
            font-weight: 600;
        }

        .register-subtitle {
            color: var(--text-light);
            font-size: 0.95rem;
        }

        .register-form {
            padding: 2rem;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
            position: relative;
        }

        .form-group i {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-light);
            transition: var(--transition);
        }

        .form-control {
            width: 100%;
            padding: 0.8rem 1rem 0.8rem 2.5rem;
            border: 2px solid #eee;
            border-radius: 10px;
            font-size: 1rem;
            transition: var(--transition);
            background: var(--bg-light);
        }

        .form-control:focus {
            border-color: var(--primary-color);
            background: var(--white);
            outline: none;
            box-shadow: 0 0 0 4px rgba(76, 175, 80, 0.1);
        }

        .form-control:focus + i {
            color: var(--primary-color);
        }

        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            color: var(--text-dark);
            font-weight: 500;
            font-size: 0.9rem;
        }

        .terms-check {
            display: flex;
            align-items: flex-start;
            gap: 0.8rem;
            margin-bottom: 1.5rem;
            font-size: 0.9rem;
            color: var(--text-light);
        }

        .terms-check input[type="checkbox"] {
            width: 18px;
            height: 18px;
            margin-top: 0.2rem;
            accent-color: var(--primary-color);
        }

        .terms-check a {
            color: var(--primary-color);
            text-decoration: none;
            transition: var(--transition);
        }

        .terms-check a:hover {
            color: var(--primary-dark);
            text-decoration: underline;
        }

        .register-button {
            width: 100%;
            padding: 1rem;
            background: var(--primary-color);
            color: var(--white);
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .register-button:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .register-footer {
            text-align: center;
            padding: 1.5rem;
            background: var(--bg-light);
            border-top: 1px solid #eee;
        }

        .login-link {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
            transition: var(--transition);
        }

        .login-link:hover {
            color: var(--primary-dark);
            text-decoration: underline;
        }

        .alert {
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.8rem;
            animation: slideIn 0.3s ease;
        }

        .alert-danger {
            background: #fef2f2;
            color: #dc2626;
            border: 1px solid #fee2e2;
        }

        .alert-success {
            background: #f0fdf4;
            color: #16a34a;
            border: 1px solid #dcfce7;
        }

        @keyframes slideIn {
            from {
                transform: translateY(-10px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        @media (max-width: 576px) {
            .register-container {
                border-radius: 15px;
            }

            .register-header {
                padding: 1.5rem;
            }

            .register-form {
                padding: 1.5rem;
            }

            .register-title {
                font-size: 1.5rem;
            }

            .form-row {
                grid-template-columns: 1fr;
                gap: 0;
            }
        }
    </style>
</head>
<body>
    <div class="register-container" data-aos="fade-up">
        <div class="register-header">
            <h1 class="register-title">Kayıt Ol</h1>
            <p class="register-subtitle">BeBi'ye hoş geldiniz</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo htmlspecialchars($success); ?>
                <p style="margin-top: 1rem;">
                    <a href="login.php" class="login-link">Giriş sayfasına git</a>
                </p>
            </div>
        <?php endif; ?>

        <form method="POST" class="register-form" <?php echo !empty($success) ? 'style="display: none;"' : ''; ?>>
            <div class="form-row">
                <div class="form-group">
                    <label for="name" class="form-label">Ad</label>
                    <input type="text" 
                           id="name" 
                           name="name" 
                           class="form-control" 
                           required 
                           placeholder="Adınız">
                    <i class="fas fa-user"></i>
                </div>

                <div class="form-group">
                    <label for="surname" class="form-label">Soyad</label>
                    <input type="text" 
                           id="surname" 
                           name="surname" 
                           class="form-control" 
                           required 
                           placeholder="Soyadınız">
                    <i class="fas fa-user"></i>
                </div>
            </div>

            <div class="form-group">
                <label for="email" class="form-label">E-posta Adresi</label>
                <input type="email" 
                       id="email" 
                       name="email" 
                       class="form-control" 
                       required 
                       placeholder="ornek@email.com">
                <i class="fas fa-envelope"></i>
            </div>

            <div class="form-group">
                <label for="phone" class="form-label">Telefon Numarası</label>
                <input type="tel" 
                       id="phone" 
                       name="phone" 
                       class="form-control" 
                       required 
                       placeholder="05XX XXX XX XX">
                <i class="fas fa-phone"></i>
            </div>

            <div class="form-group">
                <label for="password" class="form-label">Şifre</label>
                <input type="password" 
                       id="password" 
                       name="password" 
                       class="form-control" 
                       required 
                       placeholder="••••••••">
                <i class="fas fa-lock"></i>
            </div>

            <div class="form-group">
                <label for="password_confirm" class="form-label">Şifre Tekrar</label>
                <input type="password" 
                       id="password_confirm" 
                       name="password_confirm" 
                       class="form-control" 
                       required 
                       placeholder="••••••••">
                <i class="fas fa-lock"></i>
            </div>

            <div class="terms-check">
                <input type="checkbox" id="terms" name="terms" required>
                <label for="terms">
                    <a href="terms.php" target="_blank">Kullanım koşullarını</a> ve 
                    <a href="privacy.php" target="_blank">gizlilik politikasını</a> 
                    okudum ve kabul ediyorum
                </label>
            </div>

            <button type="submit" class="register-button">
                <i class="fas fa-user-plus"></i>
                Kayıt Ol
            </button>
        </form>

        <div class="register-footer">
            Zaten hesabınız var mı? 
            <a href="login.php" class="login-link">Giriş Yapın</a>
        </div>
    </div>

    <script src="https://unpkg.com/aos@next/dist/aos.js"></script>
    <script>
        AOS.init({
            duration: 800,
            once: true
        });

        // Telefon numarası formatı
        document.getElementById('phone').addEventListener('input', function(e) {
            let value = this.value.replace(/\D/g, '');
            if (value.length > 0) {
                if (value.length <= 3) {
                    value = value.replace(/^(\d{3})/, '$1 ');
                } else if (value.length <= 6) {
                    value = value.replace(/^(\d{3})(\d{3})/, '$1 $2 ');
                } else {
                    value = value.replace(/^(\d{3})(\d{3})(\d{4})/, '$1 $2 $3');
                }
            }
            this.value = value;
        });
    </script>
</body>
</html> 