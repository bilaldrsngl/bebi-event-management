<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/includes/header.php';

// Kullanıcıları getir
$users_query = "SELECT u.*, 
                COUNT(t.id) as total_tickets,
                SUM(CASE WHEN t.status = 'sold' THEN 1 ELSE 0 END) as active_tickets
                FROM users u 
                LEFT JOIN tickets t ON u.id = t.user_id 
                WHERE u.role = 'user'
                GROUP BY u.id 
                ORDER BY u.created_at DESC";
$users = $conn->query($users_query)->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kullanıcı Yönetimi - Admin Panel</title>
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

        .users-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-top: 2rem;
        }

        .user-card {
            background: var(--white);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: var(--shadow-sm);
            transition: var(--transition);
            border: 1px solid #eee;
        }

        .user-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-md);
        }

        .user-header {
            padding: 1.5rem;
            background: var(--primary-color);
            color: var(--white);
            position: relative;
        }

        .user-avatar {
            width: 80px;
            height: 80px;
            background: var(--white);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1rem;
            font-size: 2rem;
            color: var(--primary-color);
            border: 3px solid var(--white);
        }

        .user-name {
            font-size: 1.2rem;
            font-weight: 600;
            margin: 0;
        }

        .user-email {
            font-size: 0.9rem;
            opacity: 0.9;
            margin: 0.5rem 0 0;
        }

        .user-content {
            padding: 1.5rem;
        }

        .user-meta {
            display: flex;
            flex-direction: column;
            gap: 0.8rem;
            margin-bottom: 1.5rem;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--text-light);
            font-size: 0.9rem;
        }

        .meta-item i {
            width: 20px;
            color: var(--primary-color);
        }

        .user-status {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }

        .status-active {
            background: #e8f5e9;
            color: var(--success-color);
        }

        .status-pending {
            background: #fff3e0;
            color: var(--warning-color);
        }

        .status-inactive {
            background: #ffebee;
            color: var(--danger-color);
        }

        .user-actions {
            display: flex;
            gap: 1rem;
            padding-top: 1rem;
            border-top: 1px solid #eee;
        }

        .action-btn {
            flex: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.6rem;
            border: none;
            border-radius: 6px;
            font-size: 0.9rem;
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
        }

        .approve-btn {
            background: var(--success-color);
            color: var(--white);
        }

        .approve-btn:hover {
            background: var(--success-dark);
        }

        .reject-btn {
            background: var(--danger-color);
            color: var(--white);
        }

        .reject-btn:hover {
            background: var(--danger-dark);
        }

        .view-btn {
            background: var(--primary-color);
            color: var(--white);
        }

        .view-btn:hover {
            background: var(--primary-dark);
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

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .alert i {
            font-size: 1.2rem;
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

        /* Responsive Design */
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

            .users-grid {
                grid-template-columns: 1fr;
            }

            .modal-content {
                width: 95%;
                margin: 1rem;
            }

            .user-actions {
                flex-direction: column;
            }

            .action-btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <div class="page-header">
            <div class="header-left">
                <a href="index.php" class="back-btn">
                    <i class="fas fa-arrow-left"></i>
                    Dashboard'a Dön
                </a>
                <h1 class="page-title">Kullanıcı Yönetimi</h1>
            </div>
        </div>

        <?php if (isset($success)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <div class="users-grid">
            <?php foreach ($users as $user): ?>
                <div class="user-card" data-aos="fade-up">
                    <div class="user-header">
                        <div class="user-avatar">
                            <i class="fas fa-user"></i>
                        </div>
                        <h3 class="user-name"><?php echo htmlspecialchars($user['name'] . ' ' . $user['surname']); ?></h3>
                        <p class="user-email"><?php echo htmlspecialchars($user['email']); ?></p>
                    </div>

                    <div class="user-content">
                        <div class="user-meta">
                            <div class="meta-item">
                                <i class="fas fa-calendar-alt"></i>
                                Kayıt: <?php echo date('d.m.Y', strtotime($user['created_at'])); ?>
                            </div>
                            <div class="meta-item">
                                <i class="fas fa-ticket-alt"></i>
                                Toplam Bilet: <?php echo $user['total_tickets']; ?>
                            </div>
                            <div class="meta-item">
                                <i class="fas fa-check-circle"></i>
                                Aktif Bilet: <?php echo $user['active_tickets']; ?>
                            </div>
                            <div class="meta-item">
                                <i class="fas fa-info-circle"></i>
                                Durum: 
                                <span class="user-status <?php 
                                    echo $user['is_approved'] ? 'status-active' : 'status-pending'; 
                                ?>">
                                    <?php echo $user['is_approved'] ? 'Onaylı' : 'Onay Bekliyor'; ?>
                                </span>
                            </div>
                        </div>

                        <div class="user-actions">
                            <?php if (!$user['is_approved']): ?>
                                <form method="POST" action="approve_user.php" style="flex: 1;">
                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                    <button type="submit" name="approve_user" class="action-btn approve-btn">
                                        <i class="fas fa-check"></i>
                                        Onayla
                                    </button>
                                </form>
                                <button class="action-btn reject-btn" 
                                        onclick="showRejectModal(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['name'] . ' ' . $user['surname']); ?>')">
                                    <i class="fas fa-times"></i>
                                    Reddet
                                </button>
                            <?php else: ?>
                                <a href="user_details.php?id=<?php echo $user['id']; ?>" class="action-btn view-btn">
                                    <i class="fas fa-eye"></i>
                                    Detaylar
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Reject Modal -->
    <div class="modal" id="rejectModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Kullanıcıyı Reddet</h3>
            </div>
            <div class="modal-body">
                <p class="modal-text">
                    "<span id="userName"></span>" kullanıcısını reddetmek istediğinizden emin misiniz?
                    Bu işlem geri alınamaz.
                </p>
            </div>
            <div class="modal-footer">
                <button class="modal-btn cancel-btn" onclick="hideRejectModal()">İptal</button>
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="user_id" id="userId">
                    <button type="submit" name="reject_user" class="modal-btn confirm-btn">
                        <i class="fas fa-times"></i>
                        Kullanıcıyı Reddet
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
        function showRejectModal(userId, userName) {
            document.getElementById('userId').value = userId;
            document.getElementById('userName').textContent = userName;
            document.getElementById('rejectModal').classList.add('active');
        }

        function hideRejectModal() {
            document.getElementById('rejectModal').classList.remove('active');
        }

        // Close modal when clicking outside
        document.getElementById('rejectModal').addEventListener('click', function(e) {
            if (e.target === this) {
                hideRejectModal();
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