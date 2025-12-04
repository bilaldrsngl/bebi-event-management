<?php
session_start();
require_once 'config/db.php';
require_once 'config/weather.php';

// Etkinlik ID kontrolü
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: events.php');
    exit;
}

$event_id = (int)$_GET['id'];

// Etkinlik detaylarını getir
$event_query = "SELECT e.*, c.name as category_name,
                (SELECT COUNT(*) FROM tickets t WHERE t.event_id = e.id) as sold_tickets
                FROM events e 
                LEFT JOIN event_categories c ON e.category_id = c.id 
                WHERE e.id = ?";
$stmt = $conn->prepare($event_query);
$stmt->bind_param("i", $event_id);
$stmt->execute();
$event = $stmt->get_result()->fetch_assoc();

// Etkinlik bulunamadıysa ana sayfaya yönlendir
if (!$event) {
    header('Location: events.php');
    exit;
}

// Doluluk oranını hesapla
$occupancy_rate = ($event['sold_tickets'] / $event['capacity']) * 100;
$remaining_tickets = $event['capacity'] - $event['sold_tickets'];

// Etkinlik tarihine kalan süreyi hesapla
$event_date = new DateTime($event['event_date']);
$now = new DateTime();
$interval = $now->diff($event_date);
$days_left = $interval->days;
$hours_left = $interval->h;

// Kullanıcının bu etkinlik için bilet alıp almadığını kontrol et
$has_ticket = false;
if (isset($_SESSION['user_id'])) {
    $ticket_check_query = "SELECT id FROM tickets WHERE user_id = ? AND event_id = ?";
    $stmt = $conn->prepare($ticket_check_query);
    $stmt->bind_param("ii", $_SESSION['user_id'], $event_id);
    $stmt->execute();
    $has_ticket = $stmt->get_result()->num_rows > 0;
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($event['title']); ?> - BeBi</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <main class="container">
        <div class="event-detail-page">
            <div class="event-detail-header">
                <div class="event-detail-image">
                    <?php if ($event['image_url']): ?>
                        <img src="<?php echo htmlspecialchars($event['image_url']); ?>" 
                             alt="<?php echo htmlspecialchars($event['title']); ?>">
                    <?php else: ?>
                        <div class="event-image-placeholder">
                            <i class="fas fa-calendar-alt"></i>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="event-detail-info">
                    <h1><?php echo htmlspecialchars($event['title']); ?></h1>
                    
                    <div class="event-meta">
                        <div class="meta-item">
                            <i class="fas fa-calendar"></i>
                            <span><?php echo date('d.m.Y H:i', strtotime($event['event_date'])); ?></span>
                        </div>
                        <div class="meta-item">
                            <i class="fas fa-map-marker-alt"></i>
                            <span><?php echo htmlspecialchars($event['location']); ?></span>
                        </div>
                        <div class="meta-item">
                            <i class="fas fa-tag"></i>
                            <span><?php echo htmlspecialchars($event['category_name']); ?></span>
                        </div>
                    </div>

                    <?php
                    // Hava durumu bilgisi
                    $city = explode(',', $event['location'])[0];
                    $weather = getWeatherByCity(trim($city), $event['event_date']);
                    ?>
                    <div class="event-weather-detail">
                        <div class="weather-icon">
                            <i class="fas <?php echo $weather['icon']; ?>"></i>
                        </div>
                        <div class="weather-info">
                            <div class="weather-temp"><?php echo $weather['temperature']; ?>°C</div>
                            <div class="weather-desc"><?php echo $weather['description']; ?></div>
                            <div class="weather-details">
                                <span><i class="fas fa-tint"></i> Nem: %<?php echo $weather['humidity']; ?></span>
                                <span><i class="fas fa-wind"></i> Rüzgar: <?php echo $weather['wind_speed']; ?> km/h</span>
                            </div>
                        </div>
                    </div>

                    <div class="event-stats">
                        <div class="stat-item">
                            <div class="stat-label">Doluluk Oranı</div>
                            <div class="progress-bar">
                                <div class="progress" style="width: <?php echo $occupancy_rate; ?>%"></div>
                            </div>
                            <div class="stat-value"><?php echo number_format($occupancy_rate, 1); ?>%</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-label">Kalan Bilet</div>
                            <div class="stat-value"><?php echo $remaining_tickets; ?></div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-label">Kalan Süre</div>
                            <div class="stat-value">
                                <?php 
                                if ($days_left > 0) {
                                    echo $days_left . ' gün';
                                } else {
                                    echo $hours_left . ' saat';
                                }
                                ?>
                            </div>
                        </div>
                    </div>

                    <div class="event-price">
                        <span class="price-label">Bilet Fiyatı:</span>
                        <span class="price-value"><?php echo number_format($event['price'], 2, ',', '.'); ?> TL</span>
                    </div>

                    <?php if (isset($_SESSION['user_id'])): ?>
                        <?php if ($remaining_tickets > 0 && strtotime($event['event_date']) > time()): ?>
                            <div class="ticket-purchase-section">
                                <form action="cart.php" method="POST" class="ticket-form">
                                    <input type="hidden" name="event_id" value="<?php echo $event['id']; ?>">
                                    <input type="hidden" name="add_to_cart" value="1">
                                    <div class="ticket-options">
                                        <div class="form-group">
                                            <label for="quantity">Bilet Adedi:</label>
                                            <div class="quantity-selector">
                                                <button type="button" class="quantity-btn minus" onclick="updateQuantity(-1)">-</button>
                                                <input type="number" name="quantity" id="quantity" value="1" min="1" 
                                                       max="<?php echo min(4, $remaining_tickets); ?>" readonly>
                                                <button type="button" class="quantity-btn plus" onclick="updateQuantity(1)">+</button>
                                            </div>
                                            <small class="form-text text-muted">
                                                Maksimum <?php echo min(4, $remaining_tickets); ?> bilet alabilirsiniz.
                                            </small>
                                        </div>
                                        <div class="total-price">
                                            <span>Toplam Tutar:</span>
                                            <span class="price" id="totalPrice"><?php echo number_format($event['price'], 2, ',', '.'); ?> TL</span>
                                        </div>
                                    </div>
                                    <button type="submit" class="btn btn-primary btn-block btn-lg">
                                        <i class="fas fa-shopping-cart"></i> Sepete Ekle
                                    </button>
                                </form>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-warning">
                                <?php if ($remaining_tickets <= 0): ?>
                                    <i class="fas fa-exclamation-circle"></i>
                                    Bu etkinlik için bilet kalmamıştır.
                                <?php else: ?>
                                    <i class="fas fa-clock"></i>
                                    Bu etkinlik sona ermiştir.
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i>
                            Bilet almak için lütfen <a href="login.php">giriş yapın</a>.
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="event-detail-content">
                <div class="event-description">
                    <h2>Etkinlik Hakkında</h2>
                    <p><?php echo nl2br(htmlspecialchars($event['description'])); ?></p>
                </div>

                <?php if (!empty($event['additional_info'])): ?>
                    <div class="event-additional-info">
                        <h2>Ek Bilgiler</h2>
                        <p><?php echo nl2br(htmlspecialchars($event['additional_info'])); ?></p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <style>
    .event-detail-page {
        padding: 2rem 0;
    }

    .event-detail-header {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 2rem;
        margin-bottom: 2rem;
    }

    .event-detail-image img {
        width: 100%;
        height: 400px;
        object-fit: cover;
        border-radius: 10px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    }

    .event-detail-info {
        display: flex;
        flex-direction: column;
        gap: 1.5rem;
    }

    .event-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 1rem;
    }

    .meta-item {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        background: #f8f9fa;
        padding: 0.5rem 1rem;
        border-radius: 20px;
        font-size: 0.9rem;
    }

    .meta-item i {
        color: #007bff;
    }

    .event-stats {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 1rem;
        background: #f8f9fa;
        padding: 1.5rem;
        border-radius: 10px;
    }

    .stat-item {
        text-align: center;
    }

    .stat-label {
        font-size: 0.9rem;
        color: #6c757d;
        margin-bottom: 0.5rem;
    }

    .stat-value {
        font-size: 1.2rem;
        font-weight: 600;
        color: #212529;
    }

    .progress-bar {
        width: 100%;
        height: 8px;
        background: #e9ecef;
        border-radius: 4px;
        overflow: hidden;
        margin: 0.5rem 0;
    }

    .progress {
        height: 100%;
        background: #28a745;
        transition: width 0.3s ease;
    }

    .event-price {
        font-size: 1.5rem;
        font-weight: 600;
        color: #28a745;
        padding: 1rem;
        background: #f8f9fa;
        border-radius: 10px;
        text-align: center;
    }

    .price-label {
        color: #6c757d;
        margin-right: 0.5rem;
    }

    .event-weather-detail {
        background: linear-gradient(135deg, #2196F3 0%, #1976D2 100%);
        color: white;
        padding: 1.5rem;
        border-radius: 10px;
        display: flex;
        align-items: center;
        gap: 1.5rem;
        margin-top: 1rem;
        box-shadow: 0 4px 15px rgba(33, 150, 243, 0.3);
    }

    .weather-icon {
        font-size: 3rem;
        opacity: 0.9;
    }

    .weather-info {
        flex: 1;
    }

    .weather-temp {
        font-size: 2rem;
        font-weight: 700;
        margin-bottom: 0.3rem;
    }

    .weather-desc {
        font-size: 1.1rem;
        margin-bottom: 0.8rem;
        opacity: 0.9;
    }

    .weather-details {
        display: flex;
        gap: 1.5rem;
        font-size: 0.9rem;
        opacity: 0.8;
    }

    .weather-details span {
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .event-detail-content {
        background: #fff;
        padding: 2rem;
        border-radius: 10px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    }

    .event-description h2,
    .event-additional-info h2 {
        color: #212529;
        margin-bottom: 1rem;
        font-size: 1.5rem;
    }

    .event-description p,
    .event-additional-info p {
        color: #495057;
        line-height: 1.6;
        white-space: pre-line;
    }

    .ticket-purchase-section {
        background: #f8f9fa;
        padding: 1.5rem;
        border-radius: 10px;
        margin-top: 1rem;
    }

    .ticket-options {
        margin-bottom: 1.5rem;
    }

    .quantity-selector {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        margin: 0.5rem 0;
    }

    .quantity-btn {
        width: 36px;
        height: 36px;
        border: 1px solid #ced4da;
        background: #fff;
        border-radius: 5px;
        font-size: 1.2rem;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.2s;
    }

    .quantity-btn:hover {
        background: #e9ecef;
    }

    .quantity-btn:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }

    #quantity {
        width: 60px;
        text-align: center;
        font-size: 1.1rem;
        padding: 0.5rem;
        border: 1px solid #ced4da;
        border-radius: 5px;
        background: #fff;
    }

    .total-price {
        margin-top: 1rem;
        padding-top: 1rem;
        border-top: 1px solid #dee2e6;
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 1.2rem;
    }

    .total-price .price {
        font-weight: 600;
        color: #28a745;
    }

    .btn-lg {
        padding: 1rem;
        font-size: 1.1rem;
    }

    .form-text {
        font-size: 0.85rem;
        color: #6c757d;
        margin-top: 0.25rem;
    }

    @media (max-width: 768px) {
        .event-detail-header {
            grid-template-columns: 1fr;
        }

        .event-detail-image img {
            height: 300px;
        }

        .event-stats {
            grid-template-columns: 1fr;
        }

        .event-weather-detail {
            flex-direction: column;
            text-align: center;
        }

        .weather-details {
            flex-direction: column;
            gap: 0.5rem;
        }
    }
    </style>

    <script>
    function updateQuantity(change) {
        const input = document.getElementById('quantity');
        const currentValue = parseInt(input.value);
        const maxValue = parseInt(input.getAttribute('max'));
        const newValue = currentValue + change;
        
        if (newValue >= 1 && newValue <= maxValue) {
            input.value = newValue;
            updateTotalPrice(newValue);
        }
    }

    function updateTotalPrice(quantity) {
        const price = <?php echo $event['price']; ?>;
        const total = price * quantity;
        document.getElementById('totalPrice').textContent = total.toLocaleString('tr-TR', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }) + ' TL';
    }

    // Sayfa yüklendiğinde toplam fiyatı güncelle
    document.addEventListener('DOMContentLoaded', function() {
        const quantity = document.getElementById('quantity').value;
        updateTotalPrice(parseInt(quantity));
    });
    </script>
</body>
</html> 