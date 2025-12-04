<?php
require_once '../includes/db_connect.php';
session_start();

// Admin kontrolü
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    die('Yetkisiz erişim');
}

if (!isset($_GET['event_id'])) {
    die('Etkinlik ID gerekli');
}

$event_id = mysqli_real_escape_string($conn, $_GET['event_id']);

// Etkinlik bilgilerini al
$query = "SELECT * FROM events WHERE id = '$event_id'";
$result = mysqli_query($conn, $query);

if ($event = mysqli_fetch_assoc($result)) {
    // Bilet satış istatistiklerini al
    $query = "SELECT 
                COUNT(*) as total_tickets,
                SUM(CASE WHEN status = 'sold' THEN 1 ELSE 0 END) as sold_tickets,
                SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_tickets,
                SUM(CASE WHEN status = 'used' THEN 1 ELSE 0 END) as used_tickets,
                SUM(CASE WHEN status = 'sold' THEN price ELSE 0 END) as total_revenue
              FROM tickets 
              WHERE event_id = '$event_id'";
    $stats = mysqli_query($conn, $query);
    $ticket_stats = mysqli_fetch_assoc($stats);
    
    // Son bilet satışlarını al
    $query = "SELECT t.*, u.name, u.surname, u.email 
              FROM tickets t 
              JOIN users u ON t.user_id = u.id 
              WHERE t.event_id = '$event_id' 
              ORDER BY t.purchase_date DESC 
              LIMIT 5";
    $recent_tickets = mysqli_query($conn, $query);
    
    // Etkinlik durumunu belirle
    $now = new DateTime();
    $event_date = new DateTime($event['event_date']);
    $status = 'upcoming';
    $status_text = 'Yaklaşan';
    
    if ($now > $event_date) {
        $status = 'past';
        $status_text = 'Geçmiş';
    } elseif ($ticket_stats['sold_tickets'] >= $event['capacity']) {
        $status = 'sold-out';
        $status_text = 'Tükendi';
    }
    ?>
    
    <div class="event-details">
        <div class="event-info">
            <h3>Etkinlik Bilgileri</h3>
            <table class="details-table">
                <tr>
                    <th>Etkinlik Adı:</th>
                    <td><?php echo htmlspecialchars($event['title']); ?></td>
                </tr>
                <tr>
                    <th>Açıklama:</th>
                    <td><?php echo nl2br(htmlspecialchars($event['description'])); ?></td>
                </tr>
                <tr>
                    <th>Tarih:</th>
                    <td><?php echo date('d.m.Y H:i', strtotime($event['event_date'])); ?></td>
                </tr>
                <tr>
                    <th>Konum:</th>
                    <td><?php echo htmlspecialchars($event['location']); ?></td>
                </tr>
                <tr>
                    <th>Kapasite:</th>
                    <td><?php echo $event['capacity']; ?> kişi</td>
                </tr>
                <tr>
                    <th>Bilet Fiyatı:</th>
                    <td><?php echo number_format($event['price'], 2, ',', '.'); ?> ₺</td>
                </tr>
                <tr>
                    <th>Durum:</th>
                    <td>
                        <span class="status-badge <?php echo $status; ?>">
                            <?php echo $status_text; ?>
                        </span>
                    </td>
                </tr>
            </table>
        </div>

        <div class="event-stats">
            <h3>Bilet İstatistikleri</h3>
            <div class="stats-grid">
                <div class="stat-card">
                    <i class="fas fa-ticket-alt"></i>
                    <div class="stat-info">
                        <h4>Toplam Bilet</h4>
                        <p><?php echo $ticket_stats['total_tickets']; ?></p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <i class="fas fa-check-circle"></i>
                    <div class="stat-info">
                        <h4>Satılan Bilet</h4>
                        <p><?php echo $ticket_stats['sold_tickets']; ?></p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <i class="fas fa-times-circle"></i>
                    <div class="stat-info">
                        <h4>İptal Edilen</h4>
                        <p><?php echo $ticket_stats['cancelled_tickets']; ?></p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <i class="fas fa-user-check"></i>
                    <div class="stat-info">
                        <h4>Kullanılan</h4>
                        <p><?php echo $ticket_stats['used_tickets']; ?></p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <i class="fas fa-money-bill-wave"></i>
                    <div class="stat-info">
                        <h4>Toplam Gelir</h4>
                        <p><?php echo number_format($ticket_stats['total_revenue'], 2, ',', '.'); ?> ₺</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="recent-tickets">
            <h3>Son Bilet Satışları</h3>
            <?php if (mysqli_num_rows($recent_tickets) > 0): ?>
            <table class="tickets-table">
                <thead>
                    <tr>
                        <th>Kullanıcı</th>
                        <th>E-posta</th>
                        <th>Bilet Türü</th>
                        <th>Fiyat</th>
                        <th>Satın Alma Tarihi</th>
                        <th>Durum</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($ticket = mysqli_fetch_assoc($recent_tickets)): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($ticket['name'] . ' ' . $ticket['surname']); ?></td>
                        <td><?php echo htmlspecialchars($ticket['email']); ?></td>
                        <td><?php echo htmlspecialchars($ticket['ticket_type']); ?></td>
                        <td><?php echo number_format($ticket['price'], 2, ',', '.'); ?> ₺</td>
                        <td><?php echo date('d.m.Y H:i', strtotime($ticket['purchase_date'])); ?></td>
                        <td>
                            <span class="status-badge <?php echo $ticket['status']; ?>">
                                <?php 
                                switch($ticket['status']) {
                                    case 'sold':
                                        echo 'Satın Alındı';
                                        break;
                                    case 'cancelled':
                                        echo 'İptal Edildi';
                                        break;
                                    case 'used':
                                        echo 'Kullanıldı';
                                        break;
                                    default:
                                        echo ucfirst($ticket['status']);
                                }
                                ?>
                            </span>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
            <p class="no-data">Henüz bilet satışı yapılmamış.</p>
            <?php endif; ?>
        </div>
    </div>
    <?php
} else {
    echo '<p class="error">Etkinlik bulunamadı.</p>';
}
?> 