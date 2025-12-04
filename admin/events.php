<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth_check.php';

// Etkinlik silme işlemi
if (isset($_POST['delete_event']) && isset($_POST['event_id'])) {
    $event_id = (int)$_POST['event_id'];
    
    // Önce etkinliğin biletlerini kontrol et
    $check_tickets = "SELECT COUNT(*) as ticket_count FROM tickets WHERE event_id = $event_id";
    $result = $conn->query($check_tickets);
    $ticket_count = $result->fetch_assoc()['ticket_count'];
    
    if ($ticket_count > 0) {
        $error = "Bu etkinliğe ait biletler bulunduğu için silinemez. Önce biletleri iptal etmelisiniz.";
    } else {
        // Etkinlik resmini sil
        $get_image = "SELECT image_url FROM events WHERE id = $event_id";
        $result = $conn->query($get_image);
        if ($event = $result->fetch_assoc()) {
            if (!empty($event['image_url']) && file_exists("../" . $event['image_url'])) {
                unlink("../" . $event['image_url']);
            }
        }
        
        // Etkinliği sil
        $delete_event = "DELETE FROM events WHERE id = $event_id";
        if ($conn->query($delete_event)) {
            $_SESSION['success'] = "Etkinlik başarıyla silindi.";
            echo "<script>window.location.href = 'events.php';</script>";
            exit;
        } else {
            $error = "Etkinlik silinirken bir hata oluştu.";
        }
    }
}

require_once __DIR__ . '/includes/header.php';

// Etkinlikleri getir
$events_query = "SELECT e.*, c.name as category_name, 
                (SELECT COUNT(*) FROM tickets t WHERE t.event_id = e.id) as sold_tickets 
                FROM events e 
                LEFT JOIN event_categories c ON e.category_id = c.id 
                ORDER BY e.event_date DESC";
$events = $conn->query($events_query)->fetch_all(MYSQLI_ASSOC);

// Session mesajlarını kontrol et
if (isset($_SESSION['success'])) {
    $success = $_SESSION['success'];
    unset($_SESSION['success']);
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Etkinlik Yönetimi - Admin Panel</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/aos@next/dist/aos.css" />
    <style>
        :root {
            --primary-color: #4CAF50;
            --primary-dark: #45a049;
            --danger-color: #dc3545;
            --danger-dark: #c82333;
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

        .add-event-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.8rem 1.5rem;
            background: var(--primary-color);
            color: var(--white);
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 500;
            text-decoration: none;
            transition: var(--transition);
        }

        .add-event-btn:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }

        .events-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-top: 2rem;
        }

        .event-card {
            background: var(--white);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: var(--shadow-sm);
            transition: var(--transition);
            border: 1px solid #eee;
        }

        .event-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-md);
        }

        .event-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
        }

        .event-content {
            padding: 1.5rem;
        }

        .event-title {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 1rem;
            color: var(--text-dark);
        }

        .event-meta {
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

        .event-actions {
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

        .edit-btn {
            background: var(--primary-color);
            color: var(--white);
        }

        .edit-btn:hover {
            background: var(--primary-dark);
        }

        .delete-btn {
            background: var(--danger-color);
            color: var(--white);
        }

        .delete-btn:hover {
            background: var(--danger-dark);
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

        /* Loading State */
        .loading {
            text-align: center;
            padding: 2rem;
            color: var(--text-light);
        }

        .loading-spinner {
            width: 40px;
            height: 40px;
            border: 3px solid var(--bg-light);
            border-top: 3px solid var(--primary-color);
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin: 0 auto 1rem;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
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
            
            .header-left .btn {
                margin-bottom: 0.5rem;
            }

            .events-grid {
                grid-template-columns: 1fr;
            }

            .modal-content {
                width: 95%;
                margin: 1rem;
            }
        }

        .delete-all-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.8rem 1.5rem;
            background: var(--danger-color);
            color: var(--white);
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
        }

        .delete-all-btn:hover {
            background: var(--danger-dark);
            transform: translateY(-2px);
        }

        .delete-all-btn i {
            font-size: 1.1rem;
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
                <h1 class="page-title">Etkinlik Yönetimi</h1>
            </div>
            <a href="add_event.php" class="add-event-btn">
                <i class="fas fa-plus"></i>
                Yeni Etkinlik Ekle
            </a>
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

        <div class="events-grid">
            <?php foreach ($events as $event): ?>
                <div class="event-card" data-aos="fade-up">
                    <?php if (!empty($event['image_url'])): ?>
                        <img src="../<?php echo htmlspecialchars($event['image_url']); ?>" 
                             alt="<?php echo htmlspecialchars($event['title']); ?>" 
                             class="event-image">
                    <?php else: ?>
                        <div class="event-image" style="background: #f0f0f0; display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-calendar-alt" style="font-size: 3rem; color: #ccc;"></i>
                        </div>
                    <?php endif; ?>

                    <div class="event-content">
                        <h3 class="event-title"><?php echo htmlspecialchars($event['title']); ?></h3>
                        
                        <div class="event-meta">
                            <div class="meta-item">
                                <i class="far fa-calendar"></i>
                                <?php echo date('d.m.Y H:i', strtotime($event['event_date'])); ?>
                            </div>
                            <div class="meta-item">
                                <i class="fas fa-map-marker-alt"></i>
                                <?php echo htmlspecialchars($event['location']); ?>
                            </div>
                            <div class="meta-item">
                                <i class="fas fa-tag"></i>
                                <?php echo htmlspecialchars($event['category_name']); ?>
                            </div>
                            <div class="meta-item">
                                <i class="fas fa-ticket-alt"></i>
                                <?php echo $event['sold_tickets']; ?> / <?php echo $event['capacity']; ?> Bilet Satıldı
                            </div>
                        </div>

                        <div class="event-actions">
                            <a href="edit_event.php?id=<?php echo $event['id']; ?>" class="action-btn edit-btn">
                                <i class="fas fa-edit"></i>
                                Düzenle
                            </a>
                            <button class="action-btn delete-btn" 
                                    onclick="showDeleteModal(<?php echo $event['id']; ?>, '<?php echo htmlspecialchars($event['title']); ?>')">
                                <i class="fas fa-trash"></i>
                                Sil
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Delete Modal -->
    <div class="modal" id="deleteModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Etkinliği Sil</h3>
            </div>
            <div class="modal-body">
                <p class="modal-text">
                    "<span id="eventTitle"></span>" etkinliğini silmek istediğinizden emin misiniz?
                    Bu işlem geri alınamaz.
                </p>
            </div>
            <div class="modal-footer">
                <button class="modal-btn cancel-btn" onclick="hideDeleteModal()">İptal</button>
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="event_id" id="eventId">
                    <button type="submit" name="delete_event" class="modal-btn confirm-btn">
                        <i class="fas fa-trash"></i>
                        Etkinliği Sil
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
        function showDeleteModal(eventId, eventTitle) {
            document.getElementById('eventId').value = eventId;
            document.getElementById('eventTitle').textContent = eventTitle;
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