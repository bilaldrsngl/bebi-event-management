<?php
session_start();
require_once 'config/db.php';

// Kullanıcı kontrolü
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// OpenWeather API anahtarı
$api_key = 'b206babead7a2607de06edbf33dc7c4e'; // OpenWeather API anahtarınızı buraya ekleyin

// Erzurum için hava durumu bilgisini al
function getWeather($date) {
    global $api_key;
    $city = 'Erzurum';
    $timestamp = strtotime($date);
    $current_time = time();
    $diff_days = ceil(($timestamp - $current_time) / (60 * 60 * 24));
    
    // Eğer etkinlik 5 günden uzaksa veya geçmişteyse
    if ($diff_days > 5 || $diff_days < 0) {
        return null;
    }
    
    $url = "https://api.openweathermap.org/data/2.5/forecast?q={$city}&appid={$api_key}&units=metric&lang=tr";
    $response = file_get_contents($url);
    $data = json_decode($response, true);
    
    if ($data && isset($data['list'])) {
        foreach ($data['list'] as $forecast) {
            $forecast_time = strtotime($forecast['dt_txt']);
            if (abs($forecast_time - $timestamp) < 43200) { // 12 saatlik tolerans
                return [
                    'temp' => round($forecast['main']['temp']),
                    'description' => $forecast['weather'][0]['description'],
                    'icon' => $forecast['weather'][0]['icon']
                ];
            }
        }
    }
    return null;
}

// Biletleri satın alma sırasına göre getir
$query = "SELECT t.*, e.title, e.event_date, e.image_url, e.location, 
          ROW_NUMBER() OVER (PARTITION BY t.event_id ORDER BY t.purchase_date) as ticket_number,
          CONCAT('BEB', LPAD(t.id, 6, '0'), LPAD(t.event_id, 4, '0')) as ticket_code
          FROM tickets t 
          JOIN events e ON t.event_id = e.id 
          WHERE t.user_id = ? AND t.status = 'active'
          ORDER BY t.purchase_date DESC";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$tickets = $result->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Biletlerim - BeBi</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <main class="container">
        <section class="tickets-section">
            <h1>Biletlerim</h1>
            
            <?php if (empty($tickets)): ?>
                <div class="empty-tickets">
                    <i class="fas fa-ticket-alt"></i>
                    <p>Henüz biletiniz bulunmuyor</p>
                    <a href="events.php" class="btn btn-primary">Etkinliklere Göz At</a>
                </div>
            <?php else: ?>
                <div class="tickets-grid">
                    <?php foreach ($tickets as $ticket): 
                        $weather = getWeather($ticket['event_date']);
                    ?>
                        <div class="ticket-card">
                            <div class="ticket-header">
                                <h3><?php echo htmlspecialchars($ticket['title']); ?></h3>
                                <div class="ticket-codes">
                                    <span class="ticket-number">Bilet #<?php echo $ticket['ticket_number']; ?></span>
                                    <span class="ticket-code"><?php echo $ticket['ticket_code']; ?></span>
                                </div>
                            </div>
                            
                            <?php if ($ticket['image_url']): ?>
                                <img src="<?php echo htmlspecialchars($ticket['image_url']); ?>" 
                                     alt="<?php echo htmlspecialchars($ticket['title']); ?>" 
                                     class="ticket-image">
                            <?php else: ?>
                                <div class="ticket-image-placeholder">
                                    <i class="fas fa-calendar-alt"></i>
                                </div>
                            <?php endif; ?>
                            
                            <div class="ticket-details">
                                <p class="ticket-date">
                                    <i class="far fa-calendar"></i>
                                    <?php echo date('d.m.Y H:i', strtotime($ticket['event_date'])); ?>
                                </p>
                                <p class="ticket-location">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <?php echo htmlspecialchars($ticket['location']); ?>
                                </p>
                                <?php if ($weather): ?>
                                    <div class="ticket-weather">
                                        <img src="https://openweathermap.org/img/wn/<?php echo $weather['icon']; ?>@2x.png" 
                                             alt="<?php echo $weather['description']; ?>"
                                             class="weather-icon">
                                        <span class="weather-temp"><?php echo $weather['temp']; ?>°C</span>
                                        <span class="weather-desc"><?php echo $weather['description']; ?></span>
                                    </div>
                                <?php endif; ?>
                                <p class="ticket-status">
                                    <i class="fas fa-check-circle"></i>
                                    <?php echo ucfirst($ticket['status']); ?>
                                </p>
                                <p class="ticket-purchase-date">
                                    <i class="fas fa-shopping-cart"></i>
                                    Satın Alım: <?php echo date('d.m.Y H:i', strtotime($ticket['purchase_date'])); ?>
                                </p>
                            </div>
                            
                            <div class="ticket-actions">
                                <button type="button" class="btn btn-primary btn-sm" 
                                        onclick="window.print()">
                                    <i class="fas fa-print"></i> Yazdır
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <script src="assets/js/notifications.js"></script>
</body>
</html> 