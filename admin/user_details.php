<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth_check.php';

// Kullanıcı ID kontrolü
if (!isset($_GET['id'])) {
    header('Location: users.php');
    exit;
}

$user_id = (int)$_GET['id'];

// Kullanıcı bilgilerini getir
$user_query = "SELECT u.*, 
               COUNT(t.id) as total_tickets,
               SUM(CASE WHEN t.status = 'sold' THEN 1 ELSE 0 END) as active_tickets,
               SUM(e.price) as total_spent
               FROM users u 
               LEFT JOIN tickets t ON u.id = t.user_id 
               LEFT JOIN events e ON t.event_id = e.id
               WHERE u.id = ? AND u.role = 'user'
               GROUP BY u.id";
$stmt = $conn->prepare($user_query);
$stmt->bind_param('i', $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    header('Location: users.php');
    exit;
}

// Kullanıcının biletlerini getir
$tickets_query = "SELECT t.*, e.title, e.event_date, e.price, e.image_url, c.name as category,
                 CASE 
                    WHEN t.status = 'sold' AND e.event_date > CURDATE() THEN 'active'
                    WHEN t.status = 'sold' AND e.event_date <= CURDATE() THEN 'used'
                    ELSE t.status
                 END as display_status
                 FROM tickets t
                 JOIN events e ON t.event_id = e.id
                 LEFT JOIN event_categories c ON e.category_id = c.id
                 WHERE t.user_id = ?
                 ORDER BY e.event_date DESC";
$stmt = $conn->prepare($tickets_query);
$stmt->bind_param('i', $user_id);
$stmt->execute();
$tickets = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Kullanıcı silme işlemi
if (isset($_POST['delete_user'])) {
    try {
        $conn->begin_transaction();
        
        // Önce biletleri sil
        $delete_tickets = "DELETE FROM tickets WHERE user_id = ?";
        $stmt = $conn->prepare($delete_tickets);
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        
        // Sonra kullanıcıyı sil
        $delete_user = "DELETE FROM users WHERE id = ? AND role = 'user'";
        $stmt = $conn->prepare($delete_user);
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        
        $conn->commit();
        header('Location: users.php?success=Kullanıcı başarıyla silindi');
        exit;
    } catch (Exception $e) {
        $conn->rollback();
        $error = "Kullanıcı silinirken bir hata oluştu: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kullanıcı Detayları - Admin Panel</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/aos@next/dist/aos.css" />
    <style>
        :root {
            --primary-color: #4CAF50;
            --primary-dark: #45a049;
            --danger-color: #dc3545;
            --danger-dark: #c82333;
            --warning-color: #ffc107;
            --warning-dark: #e0a800;
            --success-color: #28a745;
            --success-dark: #218838;
            --text-dark: #333;
            --text-light: #666;
            --bg-light: #f8f9fa;
            --white: #ffffff;
            --shadow-sm: 0 2px 8px rgba(0, 0, 0, 0.1);
            --shadow-md: 0 5px 15px rgba(0, 0, 0, 0.1);
            --shadow-lg: 0 8px 25px rgba(0, 0, 0, 0.1);
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: var(--bg-light);
            margin: 0;
            padding: 0;
            color: var(--text-dark);
        }

        .admin-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #eee;
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .page-title {
            font-size: 1.8rem;
            font-weight: 600;
            color: var(--text-dark);
            margin: 0;
        }

        .user-profile {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .profile-card {
            background: var(--white);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: var(--shadow-sm);
        }

        .profile-header {
            padding: 2rem;
            background: var(--primary-color);
            color: var(--white);
            text-align: center;
        }

        .profile-avatar {
            width: 120px;
            height: 120px;
            background: var(--white);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 3rem;
            color: var(--primary-color);
            border: 4px solid var(--white);
        }

        .profile-name {
            font-size: 1.5rem;
            font-weight: 600;
            margin: 0;
        }

        .profile-email {
            font-size: 1rem;
            opacity: 0.9;
            margin: 0.5rem 0 0;
        }

        .profile-content {
            padding: 1.5rem;
        }

        .profile-stats {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .stat-item {
            text-align: center;
            padding: 1rem;
            background: var(--bg-light);
            border-radius: 8px;
        }

        .stat-value {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--primary-color);
            margin: 0;
        }

        .stat-label {
            font-size: 0.9rem;
            color: var(--text-light);
            margin: 0.5rem 0 0;
        }

        .profile-info {
            margin-bottom: 1.5rem;
        }

        .info-item {
            display: flex;
            align-items: center;
            gap: 0.8rem;
            padding: 0.8rem 0;
            border-bottom: 1px solid #eee;
        }

        .info-item:last-child {
            border-bottom: none;
        }

        .info-icon {
            width: 24px;
            color: var(--primary-color);
        }

        .info-content {
            flex: 1;
        }

        .info-label {
            font-size: 0.9rem;
            color: var(--text-light);
            margin: 0;
        }

        .info-value {
            font-size: 1rem;
            color: var(--text-dark);
            margin: 0.2rem 0 0;
        }

        .profile-actions {
            display: flex;
            gap: 1rem;
        }

        .action-btn {
            flex: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.8rem;
            border: none;
            border-radius: 6px;
            font-size: 1rem;
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
        }

        .delete-btn {
            background: var(--danger-color);
            color: var(--white);
        }

        .delete-btn:hover {
            background: var(--danger-dark);
        }

        .tickets-section {
            background: var(--white);
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: var(--shadow-sm);
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .section-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--text-dark);
            margin: 0;
        }

        .tickets-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
        }

        .ticket-card {
            background: var(--bg-light);
            border-radius: 8px;
            overflow: hidden;
            transition: var(--transition);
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
            padding: 1rem;
        }

        .ticket-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--text-dark);
            margin: 0 0 0.5rem;
        }

        .ticket-category {
            font-size: 0.9rem;
            color: var(--text-light);
            margin: 0 0 0.5rem;
        }

        .ticket-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid #eee;
        }

        .ticket-date {
            font-size: 0.9rem;
            color: var(--text-light);
        }

        .ticket-price {
            font-weight: 600;
            color: var(--primary-color);
        }

        .ticket-status {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
            margin-top: 0.5rem;
        }

        .status-active {
            background: #e8f5e9;
            color: #2e7d32;
        }

        .status-used {
            background: #e3f2fd;
            color: #1565c0;
        }

        .status-cancelled {
            background: #ffebee;
            color: #c62828;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: var(--white);
            border-radius: 12px;
            padding: 2rem;
            width: 90%;
            max-width: 500px;
            position: relative;
            animation: modalSlideIn 0.3s ease;
        }

        @keyframes modalSlideIn {
            from {
                transform: translateY(-20px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .modal-header {
            margin-bottom: 1.5rem;
        }

        .modal-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--text-dark);
            margin: 0;
        }

        .modal-body {
            margin-bottom: 1.5rem;
        }

        .modal-text {
            color: var(--text-light);
            margin: 0;
            line-height: 1.6;
        }

        .modal-footer {
            display: flex;
            justify-content: flex-end;
            gap: 1rem;
        }

        .modal-btn {
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 6px;
            font-size: 1rem;
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
        }

        .cancel-btn {
            background: #e9ecef;
            color: var(--text-dark);
        }

        .cancel-btn:hover {
            background: #dee2e6;
        }

        .confirm-btn {
            background: var(--danger-color);
            color: var(--white);
        }

        .confirm-btn:hover {
            background: var(--danger-dark);
        }

        /* Alert Styles */
        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            animation: slideIn 0.3s ease;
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

        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .alert i {
            font-size: 1.2rem;
        }

        /* Responsive Design */
        @media (max-width: 1200px) {
            .user-profile {
                grid-template-columns: 1fr;
            }

            .profile-card {
                max-width: 500px;
                margin: 0 auto;
            }
        }

        @media (max-width: 768px) {
            .admin-container {
                padding: 1rem;
            }

            .page-header {
                flex-direction: column;
                gap: 1rem;
                align-items: flex-start;
            }

            .header-left {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.5rem;
            }

            .profile-stats {
                grid-template-columns: 1fr;
            }

            .profile-actions {
                flex-direction: column;
            }

            .tickets-grid {
                grid-template-columns: 1fr;
            }

            .modal-content {
                width: 95%;
                margin: 1rem;
            }
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <div class="page-header">
            <div class="header-left">
                <a href="users.php" class="btn btn-secondary" style="margin-right: 1rem;">
                    <i class="fas fa-arrow-left"></i> Kullanıcılara Dön
                </a>
                <h1 class="page-title">Kullanıcı Detayları</h1>
            </div>
        </div>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <div class="user-profile">
            <div class="profile-card">
                <div class="profile-header">
                    <div class="profile-avatar">
                        <i class="fas fa-user"></i>
                    </div>
                    <h2 class="profile-name"><?php echo htmlspecialchars($user['name'] . ' ' . $user['surname']); ?></h2>
                    <p class="profile-email"><?php echo htmlspecialchars($user['email']); ?></p>
                </div>

                <div class="profile-content">
                    <div class="profile-stats">
                        <div class="stat-item">
                            <h3 class="stat-value"><?php echo $user['total_tickets']; ?></h3>
                            <p class="stat-label">Toplam Bilet</p>
                        </div>
                        <div class="stat-item">
                            <h3 class="stat-value"><?php echo $user['active_tickets']; ?></h3>
                            <p class="stat-label">Aktif Bilet</p>
                        </div>
                    </div>

                    <div class="profile-info">
                        <div class="info-item">
                            <i class="fas fa-phone info-icon"></i>
                            <div class="info-content">
                                <p class="info-label">Telefon</p>
                                <p class="info-value"><?php echo htmlspecialchars($user['phone']); ?></p>
                            </div>
                        </div>
                        <div class="info-item">
                            <i class="fas fa-calendar-alt info-icon"></i>
                            <div class="info-content">
                                <p class="info-label">Kayıt Tarihi</p>
                                <p class="info-value"><?php echo date('d.m.Y H:i', strtotime($user['created_at'])); ?></p>
                            </div>
                        </div>
                        <div class="info-item">
                            <i class="fas fa-money-bill-wave info-icon"></i>
                            <div class="info-content">
                                <p class="info-label">Toplam Harcama</p>
                                <p class="info-value"><?php echo number_format($user['total_spent'], 2, ',', '.'); ?> ₺</p>
                            </div>
                        </div>
                        <div class="info-item">
                            <i class="fas fa-info-circle info-icon"></i>
                            <div class="info-content">
                                <p class="info-label">Durum</p>
                                <p class="info-value">
                                    <span class="ticket-status <?php echo $user['is_approved'] ? 'status-active' : 'status-cancelled'; ?>">
                                        <?php echo $user['is_approved'] ? 'Onaylı' : 'Onay Bekliyor'; ?>
                                    </span>
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="profile-actions">
                        <button class="action-btn delete-btn" onclick="showDeleteModal()">
                            <i class="fas fa-trash"></i>
                            Kullanıcıyı Sil
                        </button>
                    </div>
                </div>
            </div>

            <div class="tickets-section">
                <div class="section-header">
                    <h2 class="section-title">Bilet Geçmişi</h2>
                </div>

                <div class="tickets-grid">
                    <?php foreach ($tickets as $ticket): ?>
                        <div class="ticket-card" data-aos="fade-up">
                            <img src="<?php echo htmlspecialchars($ticket['image_url']); ?>" 
                                 alt="<?php echo htmlspecialchars($ticket['title']); ?>" 
                                 class="ticket-image">
                            <div class="ticket-content">
                                <h3 class="ticket-title"><?php echo htmlspecialchars($ticket['title']); ?></h3>
                                <p class="ticket-category"><?php echo htmlspecialchars($ticket['category']); ?></p>
                                <span class="ticket-status <?php 
                                    switch($ticket['display_status']) {
                                        case 'active':
                                            echo 'status-active';
                                            break;
                                        case 'used':
                                            echo 'status-used';
                                            break;
                                        case 'cancelled':
                                            echo 'status-cancelled';
                                            break;
                                        default:
                                            echo 'status-active';
                                    }
                                ?>">
                                    <?php 
                                    switch($ticket['display_status']) {
                                        case 'active':
                                            echo 'Aktif';
                                            break;
                                        case 'used':
                                            echo 'Kullanıldı';
                                            break;
                                        case 'cancelled':
                                            echo 'İptal Edildi';
                                            break;
                                        default:
                                            echo 'Aktif';
                                    }
                                    ?>
                                </span>
                                <div class="ticket-meta">
                                    <span class="ticket-date">
                                        <?php echo date('d.m.Y', strtotime($ticket['event_date'])); ?>
                                    </span>
                                    <span class="ticket-price">
                                        <?php echo number_format($ticket['price'], 2, ',', '.'); ?> ₺
                                    </span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Modal -->
    <div class="modal" id="deleteModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Kullanıcıyı Sil</h3>
            </div>
            <div class="modal-body">
                <p class="modal-text">
                    "<strong><?php echo htmlspecialchars($user['name'] . ' ' . $user['surname']); ?></strong>" 
                    kullanıcısını ve tüm biletlerini silmek istediğinizden emin misiniz?
                    Bu işlem geri alınamaz.
                </p>
            </div>
            <div class="modal-footer">
                <button class="modal-btn cancel-btn" onclick="hideDeleteModal()">İptal</button>
                <form method="POST" style="display: inline;">
                    <button type="submit" name="delete_user" class="modal-btn confirm-btn">
                        <i class="fas fa-trash"></i>
                        Kullanıcıyı Sil
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script src="https://unpkg.com/aos@next/dist/aos.js"></script>
    <script>
        // Initialize AOS
        AOS.init({
            duration: 800,
            once: true,
            offset: 100
        });

        // Modal functions
        function showDeleteModal() {
            document.getElementById('deleteModal').classList.add('active');
        }

        function hideDeleteModal() {
            document.getElementById('deleteModal').classList.remove('active');
        }

        // Close modal when clicking outside
        document.getElementById('deleteModal').addEventListener('click', function(e) {
            if (e.target === this) {
                hideDeleteModal();
            }
        });

        // Auto-hide alerts after 5 seconds
        document.querySelectorAll('.alert').forEach(alert => {
            setTimeout(() => {
                alert.style.opacity = '0';
                alert.style.transform = 'translateY(-10px)';
                setTimeout(() => alert.remove(), 300);
            }, 5000);
        });
    </script>
</body>
</html> 