<?php
require_once '../includes/db_connect.php';
session_start();

// Admin kontrolü
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    die('Yetkisiz erişim');
}

if (!isset($_GET['user_id'])) {
    die('Kullanıcı ID gerekli');
}

$user_id = mysqli_real_escape_string($conn, $_GET['user_id']);

// Kullanıcı bilgilerini al
$query = "SELECT * FROM users WHERE id = '$user_id' AND role = 'user'";
$result = mysqli_query($conn, $query);

if ($user = mysqli_fetch_assoc($result)) {
    // Kullanıcının bilet geçmişini al
    $query = "SELECT t.*, e.title as event_title, e.event_date 
              FROM tickets t 
              JOIN events e ON t.event_id = e.id 
              WHERE t.user_id = '$user_id' 
              ORDER BY t.purchase_date DESC";
    $tickets = mysqli_query($conn, $query);
    
    // Kullanıcının toplam harcamasını hesapla
    $query = "SELECT SUM(price) as total_spent 
              FROM tickets 
              WHERE user_id = '$user_id' AND status = 'sold'";
    $spent_result = mysqli_query($conn, $query);
    $total_spent = mysqli_fetch_assoc($spent_result)['total_spent'] ?? 0;
    ?>
    
    <div class="user-details">
        <div class="user-info">
            <h3>Kullanıcı Bilgileri</h3>
            <table class="details-table">
                <tr>
                    <th>Ad Soyad:</th>
                    <td><?php echo htmlspecialchars($user['name'] . ' ' . $user['surname']); ?></td>
                </tr>
                <tr>
                    <th>E-posta:</th>
                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                </tr>
                <tr>
                    <th>Telefon:</th>
                    <td><?php echo htmlspecialchars($user['phone']); ?></td>
                </tr>
                <tr>
                    <th>Kayıt Tarihi:</th>
                    <td><?php echo date('d.m.Y H:i', strtotime($user['created_at'])); ?></td>
                </tr>
                <tr>
                    <th>Son Giriş:</th>
                    <td><?php echo $user['last_login'] ? date('d.m.Y H:i', strtotime($user['last_login'])) : 'Henüz giriş yapmadı'; ?></td>
                </tr>
                <tr>
                    <th>Durum:</th>
                    <td>
                        <span class="status-badge <?php echo $user['is_approved'] ? 'approved' : 'pending'; ?>">
                            <?php echo $user['is_approved'] ? 'Onaylı' : 'Beklemede'; ?>
                        </span>
                    </td>
                </tr>
                <tr>
                    <th>Toplam Harcama:</th>
                    <td><?php echo number_format($total_spent, 2, ',', '.'); ?> ₺</td>
                </tr>
            </table>
        </div>

        <div class="user-tickets">
            <h3>Bilet Geçmişi</h3>
            <?php if (mysqli_num_rows($tickets) > 0): ?>
            <table class="tickets-table">
                <thead>
                    <tr>
                        <th>Etkinlik</th>
                        <th>Tarih</th>
                        <th>Bilet Türü</th>
                        <th>Fiyat</th>
                        <th>Satın Alma Tarihi</th>
                        <th>Durum</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($ticket = mysqli_fetch_assoc($tickets)): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($ticket['event_title']); ?></td>
                        <td><?php echo date('d.m.Y H:i', strtotime($ticket['event_date'])); ?></td>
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
            <p class="no-data">Henüz bilet satın alınmamış.</p>
            <?php endif; ?>
        </div>
    </div>
    <?php
} else {
    echo '<p class="error">Kullanıcı bulunamadı.</p>';
}
?> 