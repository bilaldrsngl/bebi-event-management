<?php
session_start();
require_once 'config/db.php';

// Kullanıcı kontrolü
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Kullanıcı bilgilerini al
$query = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// Kullanıcı bulunamadıysa çıkış yap
if (!$user) {
    session_destroy();
    header('Location: login.php');
    exit;
}

// Varsayılan değerler
$user = array_merge([
    'name' => '',
    'surname' => '',
    'email' => '',
    'phone' => '',
    'password' => ''
], $user);

// Kullanıcının biletlerini al
$tickets_query = "SELECT t.*, e.title, e.event_date as date, e.location, e.image_url,
                 CONCAT('BEB', LPAD(t.id, 4, '0'), LPAD(t.event_id, 4, '0')) as ticket_code
                 FROM tickets t 
                 JOIN events e ON t.event_id = e.id 
                 WHERE t.user_id = ? 
                 ORDER BY e.event_date DESC";
$stmt = $conn->prepare($tickets_query);
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$tickets_result = $stmt->get_result();
$tickets = $tickets_result->fetch_all(MYSQLI_ASSOC);

// Profil güncelleme
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = trim(mysqli_real_escape_string($conn, $_POST['name']));
    $surname = trim(mysqli_real_escape_string($conn, $_POST['surname']));
    $phone = trim(mysqli_real_escape_string($conn, $_POST['phone']));
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    $errors = [];
    
    // Temel alan kontrolleri
    if (empty($name)) {
        $errors[] = "Ad alanı zorunludur.";
    }
    if (empty($surname)) {
        $errors[] = "Soyad alanı zorunludur.";
    }
    if (empty($phone)) {
        $errors[] = "Telefon alanı zorunludur.";
    } elseif (!preg_match('/^[0-9]{10}$/', $phone)) {
        $errors[] = "Geçerli bir telefon numarası giriniz (5XX XXX XX XX).";
    }
    
    // Şifre değişikliği kontrolü
    if (!empty($current_password)) {
        if (!password_verify($current_password, $user['password'])) {
            $errors[] = "Mevcut şifreniz yanlış.";
        } elseif (empty($new_password)) {
            $errors[] = "Yeni şifre gereklidir.";
        } elseif (strlen($new_password) < 6) {
            $errors[] = "Yeni şifre en az 6 karakter olmalıdır.";
        } elseif ($new_password !== $confirm_password) {
            $errors[] = "Yeni şifreler eşleşmiyor.";
        }
    }
    
    if (empty($errors)) {
        try {
            $conn->begin_transaction();

            // Temel bilgileri güncelle
            $update_query = "UPDATE users SET name = ?, surname = ?, phone = ?";
            $params = [$name, $surname, $phone];
            $types = "sss";

            // Şifre değişikliği varsa ekle
            if (!empty($new_password)) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $update_query .= ", password = ?";
                $params[] = $hashed_password;
                $types .= "s";
            }

            $update_query .= " WHERE id = ?";
            $params[] = $user_id;
            $types .= "i";

            $stmt = $conn->prepare($update_query);
            $stmt->bind_param($types, ...$params);
            
            if ($stmt->execute()) {
                $conn->commit();
                
                // Güncel kullanıcı bilgilerini al ve session'ı güncelle
                $query = "SELECT * FROM users WHERE id = ?";
                $stmt = $conn->prepare($query);
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $user = $result->fetch_assoc();
                
                // Session'da kullanıcı bilgilerini güncelle
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_surname'] = $user['surname'];
                
                // Sayfayı yenile
                header("Location: profile.php?success=1");
                exit();
            } else {
                throw new Exception("Güncelleme sırasında bir hata oluştu.");
            }
        } catch (Exception $e) {
            $conn->rollback();
            $error_message = "Profil güncellenirken bir hata oluştu: " . $e->getMessage();
        }
    }
}

// Sayfa yüklendiğinde success parametresi varsa mesaj göster
if (isset($_GET['success']) && $_GET['success'] == 1) {
    $success_message = "Profil bilgileriniz başarıyla güncellendi.";
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profilim - BeBi</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        :root {
            --primary-color: #4CAF50;
            --primary-dark: #45a049;
            --secondary-color: #2196F3;
            --text-dark: #333;
            --text-light: #666;
            --bg-light: #f8f9fa;
            --white: #ffffff;
            --shadow-sm: 0 2px 8px rgba(0, 0, 0, 0.1);
            --shadow-md: 0 5px 15px rgba(0, 0, 0, 0.1);
            --shadow-lg: 0 8px 25px rgba(0, 0, 0, 0.1);
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .profile-container {
            max-width: 1200px;
            margin: 100px auto 2rem;
            padding: 0 1rem;
        }

        .profile-grid {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 2rem;
        }

        .profile-sidebar {
            background: var(--white);
            border-radius: 12px;
            box-shadow: var(--shadow-sm);
            overflow: hidden;
        }

        .profile-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            padding: 2rem;
            text-align: center;
            color: var(--white);
        }

        .profile-avatar {
            width: 100px;
            height: 100px;
            background: var(--white);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 2.5rem;
            color: var(--primary-color);
            border: 4px solid rgba(255, 255, 255, 0.2);
        }

        .profile-name {
            font-size: 1.5rem;
            font-weight: 600;
            margin: 0;
        }

        .profile-email {
            font-size: 0.9rem;
            opacity: 0.9;
            margin: 0.5rem 0 0;
        }

        .profile-stats {
            padding: 1.5rem;
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
        }

        .stat-item {
            text-align: center;
            padding: 1rem;
            background: var(--bg-light);
            border-radius: 8px;
            transition: var(--transition);
        }

        .stat-item:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-sm);
        }

        .stat-icon {
            font-size: 1.5rem;
            color: var(--primary-color);
            margin-bottom: 0.5rem;
        }

        .stat-value {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--text-dark);
            margin: 0;
        }

        .stat-label {
            font-size: 0.8rem;
            color: var(--text-light);
            margin: 0.2rem 0 0;
        }

        .profile-main {
            background: var(--white);
            border-radius: 12px;
            box-shadow: var(--shadow-sm);
            overflow: hidden;
        }

        .profile-tabs {
            display: flex;
            border-bottom: 1px solid #eee;
            background: var(--bg-light);
        }

        .tab-btn {
            padding: 1rem 1.5rem;
            border: none;
            background: none;
            font-size: 1rem;
            font-weight: 500;
            color: var(--text-light);
            cursor: pointer;
            transition: var(--transition);
            position: relative;
        }

        .tab-btn::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 3px;
            background: var(--primary-color);
            transform: scaleX(0);
            transition: var(--transition);
        }

        .tab-btn:hover {
            color: var(--primary-color);
        }

        .tab-btn.active {
            color: var(--primary-color);
        }

        .tab-btn.active::after {
            transform: scaleX(1);
        }

        .tab-content {
            display: none;
            padding: 2rem;
        }

        .tab-content.active {
            display: block;
        }

        .profile-form {
            max-width: 600px;
            margin: 0 auto;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            font-size: 0.9rem;
            font-weight: 500;
            color: var(--text-dark);
            margin-bottom: 0.5rem;
        }

        .form-group input {
            width: 100%;
            padding: 0.8rem 1rem;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 1rem;
            transition: var(--transition);
        }

        .form-group input:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 2px rgba(76, 175, 80, 0.1);
            outline: none;
        }

        .form-group small {
            display: block;
            font-size: 0.8rem;
            color: var(--text-light);
            margin-top: 0.3rem;
        }

        .btn-primary {
            background: var(--primary-color);
            color: var(--white);
            border: none;
            padding: 0.8rem 1.5rem;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: var(--shadow-sm);
        }

        .tickets-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-top: 1.5rem;
        }

        .ticket-card {
            background: var(--white);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: var(--shadow-sm);
            transition: var(--transition);
            border: 1px solid #eee;
        }

        .ticket-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-md);
        }

        .ticket-image {
            width: 100%;
            height: 160px;
            object-fit: cover;
        }

        .ticket-content {
            padding: 1.2rem;
        }

        .ticket-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--text-dark);
            margin: 0 0 0.8rem;
        }

        .ticket-info {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--text-light);
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
        }

        .ticket-code {
            background: var(--bg-light);
            padding: 0.5rem;
            border-radius: 6px;
            font-family: monospace;
            font-size: 0.9rem;
            margin-top: 1rem;
            text-align: center;
        }

        .status-badge {
            display: inline-block;
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .status-upcoming {
            background: #e3f2fd;
            color: #1976d2;
        }

        .status-past {
            background: #f5f5f5;
            color: #757575;
        }

        @media (max-width: 992px) {
            .profile-grid {
                grid-template-columns: 1fr;
            }

            .profile-sidebar {
                max-width: 500px;
                margin: 0 auto;
            }
        }

        @media (max-width: 768px) {
            .profile-container {
                margin-top: 80px;
            }

            .profile-tabs {
                flex-direction: column;
            }

            .tab-btn {
                width: 100%;
                text-align: center;
            }

            .tickets-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="profile-container">
        <?php if (isset($success_message)): ?>
            <div class="alert alert-success">
                <?php echo $success_message; ?>
            </div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
            <div class="alert alert-error">
                <?php echo $error_message; ?>
            </div>
        <?php endif; ?>

        <?php if (isset($errors)): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $error): ?>
                    <p><?php echo $error; ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="profile-grid">
            <div class="profile-sidebar">
                <div class="profile-header">
                    <div class="profile-avatar">
                        <i class="fas fa-user"></i>
                    </div>
                    <h2 class="profile-name">
                        <?php 
                        $full_name = '';
                        if (isset($user['name']) && isset($user['surname'])) {
                            $full_name = trim($user['name'] . ' ' . $user['surname']);
                        }
                        echo htmlspecialchars($full_name ?: 'Kullanıcı'); 
                        ?>
                    </h2>
                    <p class="profile-email">
                        <?php echo isset($user['email']) && !empty($user['email']) ? htmlspecialchars($user['email']) : ''; ?>
                    </p>
                </div>
                
                <div class="profile-stats">
                    <div class="stat-item">
                        <i class="fas fa-ticket-alt stat-icon"></i>
                        <p class="stat-value"><?php echo count($tickets); ?></p>
                        <p class="stat-label">Toplam Bilet</p>
                    </div>
                    <div class="stat-item">
                        <i class="fas fa-calendar-check stat-icon"></i>
                        <p class="stat-value">
                            <?php
                            $upcoming_count = 0;
                            foreach ($tickets as $ticket) {
                                if (strtotime($ticket['date']) > time()) {
                                    $upcoming_count++;
                                }
                            }
                            echo $upcoming_count;
                            ?>
                        </p>
                        <p class="stat-label">Yaklaşan Etkinlik</p>
                    </div>
                </div>
            </div>
            
            <div class="profile-main">
                <div class="profile-tabs">
                    <button class="tab-btn <?php echo (!isset($_GET['tab']) || $_GET['tab'] === 'profile') ? 'active' : ''; ?>" 
                            data-tab="profile">Profil Bilgileri</button>
                    <button class="tab-btn <?php echo (isset($_GET['tab']) && $_GET['tab'] === 'tickets') ? 'active' : ''; ?>" 
                            data-tab="tickets">Biletlerim</button>
                </div>
                
                <div class="tab-content <?php echo (!isset($_GET['tab']) || $_GET['tab'] === 'profile') ? 'active' : ''; ?>" id="profile">
                    <form method="POST" class="profile-form">
                        <?php if (isset($success_message)): ?>
                            <div class="alert alert-success">
                                <?php echo $success_message; ?>
                            </div>
                        <?php endif; ?>

                        <?php if (isset($error_message)): ?>
                            <div class="alert alert-error">
                                <?php echo $error_message; ?>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($errors)): ?>
                            <div class="alert alert-error">
                                <?php foreach ($errors as $error): ?>
                                    <p><?php echo $error; ?></p>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <div class="form-group">
                            <label for="name">Ad *</label>
                            <input type="text" 
                                   id="name" 
                                   name="name" 
                                   required 
                                   value="<?php echo isset($user['name']) ? htmlspecialchars($user['name']) : ''; ?>"
                                   placeholder="Adınız">
                        </div>
                        
                        <div class="form-group">
                            <label for="surname">Soyad *</label>
                            <input type="text" 
                                   id="surname" 
                                   name="surname" 
                                   required 
                                   value="<?php echo isset($user['surname']) ? htmlspecialchars($user['surname']) : ''; ?>"
                                   placeholder="Soyadınız">
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" 
                                   id="email" 
                                   value="<?php echo isset($user['email']) ? htmlspecialchars($user['email']) : ''; ?>" 
                                   disabled 
                                   placeholder="ornek@email.com">
                            <small>Email adresi değiştirilemez.</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="phone">Telefon *</label>
                            <input type="tel" 
                                   id="phone" 
                                   name="phone" 
                                   required 
                                   value="<?php echo isset($user['phone']) ? htmlspecialchars($user['phone']) : ''; ?>"
                                   pattern="[0-9]{10}" 
                                   placeholder="5XX XXX XX XX" 
                                   title="10 haneli telefon numarası giriniz">
                            <small>Örnek: 5XX XXX XX XX</small>
                        </div>
                        
                        <h3>Şifre Değiştir</h3>
                        <div class="form-group">
                            <label for="current_password">Mevcut Şifre</label>
                            <input type="password" 
                                   id="current_password" 
                                   name="current_password" 
                                   placeholder="Mevcut şifrenizi girin">
                        </div>
                        
                        <div class="form-group">
                            <label for="new_password">Yeni Şifre</label>
                            <input type="password" 
                                   id="new_password" 
                                   name="new_password" 
                                   placeholder="Yeni şifrenizi girin">
                            <small>En az 6 karakter</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_password">Yeni Şifre Tekrar</label>
                            <input type="password" 
                                   id="confirm_password" 
                                   name="confirm_password" 
                                   placeholder="Yeni şifrenizi tekrar girin">
                        </div>
                        
                        <button type="submit" name="update_profile" class="btn-primary">
                            <i class="fas fa-save"></i> Değişiklikleri Kaydet
                        </button>
                    </form>
                </div>
                
                <div class="tab-content <?php echo (isset($_GET['tab']) && $_GET['tab'] === 'tickets') ? 'active' : ''; ?>" id="tickets">
                    <?php if (!empty($tickets)): ?>
                        <div class="tickets-grid">
                            <?php foreach ($tickets as $ticket): 
                                $is_upcoming = strtotime($ticket['date']) > time();
                                $status_class = $is_upcoming ? 'upcoming' : 'past';
                                $status_text = $is_upcoming ? 'Yaklaşan' : 'Geçmiş';
                            ?>
                                <div class="ticket-card">
                                    <?php if (!empty($ticket['image_url'])): ?>
                                        <img src="<?php echo htmlspecialchars($ticket['image_url']); ?>" 
                                             alt="<?php echo htmlspecialchars($ticket['title']); ?>" 
                                             class="ticket-image">
                                    <?php else: ?>
                                        <div class="ticket-image" style="background: #f0f0f0; display: flex; align-items: center; justify-content: center;">
                                            <i class="fas fa-calendar-alt" style="font-size: 3rem; color: #ccc;"></i>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="ticket-content">
                                        <h3 class="ticket-title"><?php echo htmlspecialchars($ticket['title']); ?></h3>
                                        <div class="ticket-info">
                                            <i class="fas fa-calendar"></i>
                                            <?php echo date('d.m.Y H:i', strtotime($ticket['date'])); ?>
                                        </div>
                                        <div class="ticket-info">
                                            <i class="fas fa-map-marker-alt"></i>
                                            <?php echo htmlspecialchars($ticket['location']); ?>
                                        </div>
                                        <div class="ticket-code">
                                            <?php echo htmlspecialchars($ticket['ticket_code']); ?>
                                        </div>
                                        <div style="margin-top: 1rem; text-align: center;">
                                            <span class="status-badge status-<?php echo $status_class; ?>">
                                                <?php echo $status_text; ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div style="text-align: center; padding: 2rem;">
                            <i class="fas fa-ticket-alt" style="font-size: 3rem; color: #ccc; margin-bottom: 1rem;"></i>
                            <p>Henüz biletiniz bulunmuyor.</p>
                            <a href="events.php" class="btn-primary" style="margin-top: 1rem;">
                                <i class="fas fa-calendar-alt"></i> Etkinlikleri Keşfet
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Tab switching
        document.querySelectorAll('.tab-btn').forEach(button => {
            button.addEventListener('click', () => {
                // Remove active class from all buttons and contents
                document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
                document.querySelectorAll('.tab-content').forEach(content => content.classList.remove('active'));
                
                // Add active class to clicked button and corresponding content
                button.classList.add('active');
                document.getElementById(button.dataset.tab).classList.add('active');
                
                // Update URL
                const url = new URL(window.location);
                url.searchParams.set('tab', button.dataset.tab);
                window.history.pushState({}, '', url);
            });
        });
    </script>
</body>
</html> 