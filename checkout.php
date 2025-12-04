<?php
session_start();
require_once 'includes/db.php';

// Kullanıcı girişi kontrolü
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Sepet boşsa sepete yönlendir
if (empty($_SESSION['cart'])) {
    header('Location: cart.php');
    exit();
}

// Kullanıcı bilgilerini getir
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Sepetteki biletleri getir
$cart_items = [];
$total_price = 0;

foreach ($_SESSION['cart'] as $event_id => $item) {
    $subtotal = $item['price'] * $item['quantity'];
    $total_price += $subtotal;
    
    $cart_items[] = [
        'event_id' => $event_id,
        'ticket_id' => $item['ticket_id'],
        'title' => $item['title'],
        'event_date' => $item['event_date'],
        'location' => $item['location'],
        'image_url' => $item['image_url'],
        'price' => $item['price'],
        'quantity' => $item['quantity'],
        'subtotal' => $subtotal
    ];
}

// Ödeme işlemi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Kart bilgilerini kontrol et
    if (!isset($_POST['card_number']) || !isset($_POST['card_name']) || 
        !isset($_POST['expiry']) || !isset($_POST['cvv']) || !isset($_POST['address'])) {
        $error = "Lütfen tüm kart bilgilerini doldurun.";
    } else {
        // Kart numarası kontrolü
        $card_number = preg_replace('/\D/', '', $_POST['card_number']);
        if (strlen($card_number) < 16) {
            $error = "Geçerli bir kart numarası giriniz.";
        }
        
        // Kart sahibi kontrolü
        if (empty($_POST['card_name'])) {
            $error = "Kart sahibi adı gereklidir.";
        }
        
        // Son kullanma tarihi kontrolü
        if (!preg_match('/^(0[1-9]|1[0-2])\/([0-9]{2})$/', $_POST['expiry'])) {
            $error = "Geçerli bir son kullanma tarihi giriniz (AA/YY).";
        }
        
        // CVV kontrolü
        if (!preg_match('/^[0-9]{3,4}$/', $_POST['cvv'])) {
            $error = "Geçerli bir CVV giriniz.";
        }
        
        // Adres kontrolü
        if (empty($_POST['address'])) {
            $error = "Adres bilgisi gereklidir.";
        }
        
        if (empty($error)) {
            try {
                // Ödeme işlemini simüle et (2 saniye bekle)
                sleep(2);
                
                // Transaction başlat
                mysqli_autocommit($conn, false);
                
                try {
                    // Sepetteki her bilet için işlem yap
                    foreach ($_SESSION['cart'] as $event_id => $item) {
                        // Her bilet için quantity kadar kayıt oluştur
                        for ($i = 0; $i < $item['quantity']; $i++) {
                            // 1. Önce bilet kaydını oluştur
                            $stmt = $conn->prepare("
                                INSERT INTO tickets (event_id, user_id, status, price, purchase_date)
                                VALUES (?, ?, 'active', ?, CURRENT_TIMESTAMP)
                            ");
                            
                            if (!$stmt) {
                                throw new Exception("Bilet kaydı oluşturulamadı: " . $conn->error);
                            }
                            
                            $stmt->bind_param('iid', $event_id, $_SESSION['user_id'], $item['price']);
                            
                            if (!$stmt->execute()) {
                                throw new Exception("Bilet kaydı eklenemedi: " . $stmt->error);
                            }
                            
                            $ticket_id = $conn->insert_id;
                            
                            // 2. Satın alma kaydını oluştur
                            $payment_details = json_encode([
                                'card_last4' => substr($card_number, -4),
                                'cardholder_name' => $_POST['card_name'],
                                'payment_date' => date('Y-m-d H:i:s'),
                                'payment_method' => 'credit_card',
                                'status' => 'completed',
                                'ticket_number' => $i + 1,
                                'total_tickets' => $item['quantity'],
                                'ticket_status' => 'active'
                            ]);
                            
                            $purchase_stmt = $conn->prepare("
                                INSERT INTO ticket_purchases 
                                (user_id, ticket_id, quantity, total_price, status, payment_details)
                                VALUES (?, ?, 1, ?, 'completed', ?)
                            ");
                            
                            if (!$purchase_stmt) {
                                throw new Exception("Satın alma kaydı oluşturulamadı: " . $conn->error);
                            }
                            
                            $purchase_stmt->bind_param('iids', 
                                $_SESSION['user_id'],
                                $ticket_id,
                                $item['price'],
                                $payment_details
                            );
                            
                            if (!$purchase_stmt->execute()) {
                                throw new Exception("Satın alma kaydı eklenemedi: " . $purchase_stmt->error);
                            }
                        }
                    }
                    
                    // Transaction'ı tamamla
                    mysqli_commit($conn);
                    mysqli_autocommit($conn, true);
                    
                    // Sepeti temizle
                    unset($_SESSION['cart']);
                    
                    // Başarılı mesajını session'a kaydet
                    $_SESSION['payment_success'] = true;
                    $_SESSION['success_message'] = "Ödeme başarıyla tamamlandı! Biletleriniz hesabınıza eklendi.";
                    
                    // Ana sayfaya yönlendir
                    header("Location: index.php");
                    exit;
                    
                } catch (Exception $e) {
                    // Hata durumunda transaction'ı geri al
                    mysqli_rollback($conn);
                    mysqli_autocommit($conn, true);
                    
                    $error = "Ödeme işlemi sırasında bir hata oluştu: " . $e->getMessage();
                }
            } catch (Exception $e) {
                // Hata durumunda transaction'ı geri al
                mysqli_rollback($conn);
                mysqli_autocommit($conn, true);
                $error = "Ödeme işlemi sırasında bir hata oluştu: " . $e->getMessage();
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
    <title>Ödeme - BeBi</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .checkout-page {
            padding-top: 80px;
            min-height: 100vh;
            background: #f8f9fa;
        }

        .checkout-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem 1rem;
            display: grid;
            grid-template-columns: 1fr 400px;
            gap: 2rem;
        }

        .checkout-form {
            background: #fff;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .form-title {
            font-size: 1.5rem;
            color: #333;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #eee;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #555;
            font-weight: 500;
        }

        .form-control {
            width: 100%;
            padding: 0.8rem 1rem;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            border-color: #4CAF50;
            box-shadow: 0 0 0 2px rgba(76, 175, 80, 0.1);
            outline: none;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        .pay-button {
            width: 100%;
            padding: 1rem;
            background: #4CAF50;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 1.1rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .pay-button:hover {
            background: #45a049;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(76, 175, 80, 0.2);
        }

        .order-summary {
            background: #fff;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            position: sticky;
            top: 100px;
        }

        .summary-title {
            font-size: 1.5rem;
            color: #333;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #eee;
        }

        .summary-items {
            margin-bottom: 1.5rem;
        }

        .summary-item {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding: 1rem 0;
            border-bottom: 1px solid #eee;
        }

        .item-details {
            flex: 1;
        }

        .item-title {
            font-weight: 500;
            color: #333;
            margin-bottom: 0.3rem;
        }

        .item-meta {
            font-size: 0.9rem;
            color: #666;
        }

        .item-price {
            font-weight: 600;
            color: #4CAF50;
        }

        .summary-total {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 1rem;
            font-size: 1.2rem;
            font-weight: 600;
            color: #333;
        }

        @media (max-width: 992px) {
            .checkout-container {
                grid-template-columns: 1fr;
            }

            .order-summary {
                position: static;
            }
        }

        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }

        .payment-form {
            max-width: 600px;
            margin: 0 auto;
        }

        .card-input-wrapper,
        .cvv-input-wrapper {
            position: relative;
        }

        .card-icon,
        .cvv-icon {
            position: absolute;
            right: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #666;
        }

        .payment-summary {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 8px;
            margin: 1.5rem 0;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 1.1rem;
            font-weight: 500;
        }

        .total-amount {
            color: #4CAF50;
            font-size: 1.2rem;
            font-weight: 600;
        }

        .pay-button:disabled {
            background: #ccc;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="checkout-page">
        <div class="checkout-container">
            <div class="checkout-form">
                <h2 class="form-title">Ödeme Bilgileri</h2>

                <form method="POST" id="payment-form" class="payment-form">
                    <div class="form-group">
                        <label for="card_name">Kart Üzerindeki İsim</label>
                        <input type="text" 
                               id="card_name" 
                               name="card_name" 
                               class="form-control" 
                               required 
                               placeholder="Kart üzerindeki isim"
                               pattern="[A-Za-z\s]+"
                               title="Sadece harf ve boşluk kullanınız">
                    </div>

                    <div class="form-group">
                        <label for="card_number">Kart Numarası</label>
                        <div class="card-input-wrapper">
                            <input type="text" 
                                   id="card_number" 
                                   name="card_number" 
                                   class="form-control" 
                                   required 
                                   placeholder="1234 5678 9012 3456"
                                   maxlength="19"
                                   pattern="[0-9\s]{19}"
                                   title="16 haneli kart numarası">
                            <i class="fas fa-credit-card card-icon"></i>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="expiry">Son Kullanma Tarihi</label>
                            <input type="text" 
                                   id="expiry" 
                                   name="expiry" 
                                   class="form-control" 
                                   required 
                                   placeholder="AA/YY"
                                   maxlength="5"
                                   pattern="(0[1-9]|1[0-2])\/([0-9]{2})"
                                   title="Geçerli bir son kullanma tarihi giriniz (AA/YY)">
                        </div>

                        <div class="form-group">
                            <label for="cvv">CVV</label>
                            <div class="cvv-input-wrapper">
                                <input type="text" 
                                       id="cvv" 
                                       name="cvv" 
                                       class="form-control" 
                                       required 
                                       placeholder="123"
                                       maxlength="3"
                                       pattern="[0-9]{3}"
                                       title="3 haneli CVV kodu">
                                <i class="fas fa-lock cvv-icon"></i>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="address">Adres</label>
                        <textarea id="address" 
                                  name="address" 
                                  class="form-control" 
                                  rows="3" 
                                  required 
                                  placeholder="Teslimat adresinizi giriniz"></textarea>
                    </div>

                    <div class="payment-summary">
                        <div class="summary-row">
                            <span>Toplam Tutar:</span>
                            <span class="total-amount"><?php echo number_format($total_price, 2, ',', '.'); ?> TL</span>
                        </div>
                    </div>

                    <button type="submit" class="pay-button">
                        <i class="fas fa-lock"></i> Güvenli Ödeme Yap
                    </button>
                </form>
            </div>

            <div class="order-summary">
                <h2 class="summary-title">Sipariş Özeti</h2>
                
                <div class="summary-items">
                    <?php foreach ($cart_items as $item): ?>
                        <div class="summary-item">
                            <div class="item-details">
                                <div class="item-title"><?php echo htmlspecialchars($item['title']); ?></div>
                                <div class="item-meta">
                                    <?php echo date('d.m.Y H:i', strtotime($item['event_date'])); ?> |
                                    <?php echo $item['quantity']; ?> Bilet
                                </div>
                            </div>
                            <div class="item-price">
                                <?php echo number_format($item['subtotal'], 2, ',', '.'); ?> TL
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="summary-total">
                    <span>Toplam Tutar:</span>
                    <span><?php echo number_format($total_price, 2, ',', '.'); ?> TL</span>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Kart numarası formatı
        document.getElementById('card_number').addEventListener('input', function(e) {
            let value = this.value.replace(/\D/g, '');
            if (value.length > 0) {
                value = value.match(new RegExp('.{1,4}', 'g')).join(' ');
            }
            this.value = value;
        });

        // Son kullanma tarihi formatı
        document.getElementById('expiry').addEventListener('input', function(e) {
            let value = this.value.replace(/\D/g, '');
            if (value.length >= 2) {
                value = value.slice(0,2) + '/' + value.slice(2);
            }
            this.value = value;
        });

        // CVV formatı
        document.getElementById('cvv').addEventListener('input', function(e) {
            this.value = this.value.replace(/\D/g, '');
        });

        // Form gönderimi öncesi kontrol
        document.getElementById('payment-form').addEventListener('submit', function(e) {
            const submitButton = this.querySelector('button[type="submit"]');
            submitButton.disabled = true;
            
            // Loading mesajlarını sırayla göster
            const messages = [
                'Ödeme İşlemi Başlatılıyor...',
                'Ödeme Onaylanıyor...',
                'Biletleriniz Hazırlanıyor...'
            ];
            
            let messageIndex = 0;
            submitButton.innerHTML = `<i class="fas fa-spinner fa-spin"></i> ${messages[messageIndex]}`;
            
            // Her 2 saniyede bir mesajı değiştir
            const messageInterval = setInterval(() => {
                messageIndex++;
                if (messageIndex < messages.length) {
                    submitButton.innerHTML = `<i class="fas fa-spinner fa-spin"></i> ${messages[messageIndex]}`;
                } else {
                    clearInterval(messageInterval);
                }
            }, 2000);
        });
    </script>
</body>
</html> 