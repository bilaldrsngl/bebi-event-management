<?php
session_start();
require_once 'includes/db.php';

// Kullanıcı girişi kontrolü
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Başarılı ödeme mesajını göster
$show_success_message = false;
if (isset($_SESSION['payment_success']) && $_SESSION['payment_success']) {
    $show_success_message = true;
    unset($_SESSION['payment_success']); // Mesajı bir kez gösterdikten sonra temizle
}

// Kullanıcının biletlerini getir
$stmt = $conn->prepare("
    SELECT t.*, e.title, e.event_date, e.location, e.image_url, e.price,
           tp.purchase_date, tp.status as purchase_status
    FROM tickets t
    JOIN events e ON t.event_id = e.id
    LEFT JOIN ticket_purchases tp ON t.id = tp.ticket_id
    WHERE t.user_id = ? AND t.status = 'active'
    ORDER BY e.event_date DESC
");

$stmt->bind_param('i', $_SESSION['user_id']);
$stmt->execute();
$tickets = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Biletlerim - BeBi</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .tickets-page {
            padding-top: 80px;
            min-height: 100vh;
            background: #f5f5f5;
        }

        .tickets-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem 1rem;
        }

        .tickets-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .tickets-title {
            font-size: 2rem;
            color: #333;
            margin: 0;
        }

        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            animation: slideIn 0.5s ease-out;
        }

        @keyframes slideIn {
            from {
                transform: translateY(-20px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .tickets-grid {
            display: grid;
            gap: 1.5rem;
        }

        .ticket-card {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            overflow: hidden;
            display: grid;
            grid-template-columns: 200px 1fr;
            transition: transform 0.2s;
        }

        .ticket-card:hover {
            transform: translateY(-5px);
        }

        .ticket-image {
            width: 200px;
            height: 200px;
            object-fit: cover;
        }

        .ticket-content {
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .ticket-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: #333;
            margin: 0;
        }

        .ticket-info {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            color: #666;
        }

        .ticket-info i {
            width: 20px;
            color: #4CAF50;
        }

        .ticket-status {
            display: inline-block;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 500;
            background: #e8f5e9;
            color: #2e7d32;
        }

        .ticket-date {
            font-size: 1.1rem;
            color: #4CAF50;
            font-weight: 500;
        }

        .empty-tickets {
            text-align: center;
            padding: 4rem 2rem;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .empty-tickets i {
            font-size: 4rem;
            color: #ddd;
            margin-bottom: 1rem;
        }

        .empty-tickets p {
            color: #666;
            font-size: 1.2rem;
            margin-bottom: 2rem;
        }

        .browse-events {
            display: inline-block;
            background: #4CAF50;
            color: white;
            text-decoration: none;
            padding: 1rem 2rem;
            border-radius: 8px;
            transition: all 0.2s;
        }

        .browse-events:hover {
            background: #45a049;
            transform: translateY(-2px);
        }

        @media (max-width: 768px) {
            .ticket-card {
                grid-template-columns: 1fr;
            }

            .ticket-image {
                width: 100%;
                height: 200px;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="tickets-page">
        <div class="tickets-container">
            <div class="tickets-header">
                <h1 class="tickets-title">Biletlerim</h1>
            </div>

            <?php if ($show_success_message && isset($_SESSION['success_message'])): ?>
                <div class="success-message">
                    <i class="fas fa-check-circle"></i>
                    <?php 
                    echo $_SESSION['success_message'];
                    unset($_SESSION['success_message']);
                    ?>
                </div>
            <?php endif; ?>

            <?php if (empty($tickets)): ?>
                <div class="empty-tickets">
                    <i class="fas fa-ticket-alt"></i>
                    <p>Henüz aktif biletiniz bulunmuyor.</p>
                    <a href="events.php" class="browse-events">
                        <i class="fas fa-calendar-alt"></i> Etkinliklere Göz At
                    </a>
                </div>
            <?php else: ?>
                <div class="tickets-grid">
                    <?php foreach ($tickets as $ticket): ?>
                        <div class="ticket-card">
                            <img src="<?php echo htmlspecialchars($ticket['image_url']); ?>" 
                                 alt="<?php echo htmlspecialchars($ticket['title']); ?>" 
                                 class="ticket-image">
                            
                            <div class="ticket-content">
                                <h3 class="ticket-title"><?php echo htmlspecialchars($ticket['title']); ?></h3>
                                
                                <div class="ticket-info">
                                    <p>
                                        <i class="far fa-calendar"></i>
                                        <?php echo date('d.m.Y H:i', strtotime($ticket['event_date'])); ?>
                                    </p>
                                    <p>
                                        <i class="fas fa-map-marker-alt"></i>
                                        <?php echo htmlspecialchars($ticket['location']); ?>
                                    </p>
                                    <p>
                                        <i class="fas fa-tag"></i>
                                        Fiyat: <?php echo number_format($ticket['price'], 2, ',', '.'); ?> TL
                                    </p>
                                    <p>
                                        <i class="fas fa-clock"></i>
                                        Satın Alım: <?php echo date('d.m.Y H:i', strtotime($ticket['purchase_date'])); ?>
                                    </p>
                                </div>

                                <div class="ticket-status">
                                    <i class="fas fa-check-circle"></i> Aktif Bilet
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html> 