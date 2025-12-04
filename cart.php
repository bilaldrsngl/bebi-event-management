<?php
session_start();
require_once 'includes/db.php';

// Kullanıcı girişi kontrolü
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Sepete bilet ekleme işlemi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $event_id = (int)$_POST['event_id'];
    $quantity = (int)$_POST['quantity'];
    
    // Etkinlik ve bilet bilgilerini getir
    $stmt = $conn->prepare("
        SELECT e.id as event_id, e.title, e.price, e.event_date, e.location, e.image_url,
               t.id as ticket_id
        FROM events e
        LEFT JOIN tickets t ON e.id = t.event_id AND t.user_id = ?
        WHERE e.id = ?
        LIMIT 1
    ");
    $stmt->bind_param('ii', $_SESSION['user_id'], $event_id);
    $stmt->execute();
    $event = $stmt->get_result()->fetch_assoc();
    
    if ($event) {
        // Eğer ticket_id yoksa yeni bir bilet oluştur
        if (!$event['ticket_id']) {
            $stmt = $conn->prepare("
                INSERT INTO tickets (event_id, user_id, status, price)
                VALUES (?, ?, 'active', ?)
            ");
            $stmt->bind_param('iid', $event_id, $_SESSION['user_id'], $event['price']);
            $stmt->execute();
            $ticket_id = $conn->insert_id;
        } else {
            $ticket_id = $event['ticket_id'];
        }

        // Sepete ekle
        $_SESSION['cart'][$event_id] = [
            'event_id' => $event['event_id'],
            'ticket_id' => $ticket_id,
            'title' => $event['title'],
            'price' => $event['price'],
            'event_date' => $event['event_date'],
            'location' => $event['location'],
            'image_url' => $event['image_url'],
            'quantity' => $quantity
        ];
        
        $_SESSION['cart_success'] = "Bilet sepete eklendi.";
        
        // AJAX isteği kontrolü
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
            strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
            $response = [
                'success' => true,
                'message' => 'Bilet sepete eklendi.',
                'cart_count' => array_sum(array_column($_SESSION['cart'], 'quantity'))
            ];
            header('Content-Type: application/json');
            echo json_encode($response);
            exit;
        }
        
        header('Location: cart.php');
        exit;
    }
}

// Miktar güncelleme işlemi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_quantity'])) {
    $event_id = (int)$_POST['event_id'];
    $quantity = (int)$_POST['quantity'];
    
    if (isset($_SESSION['cart'][$event_id])) {
        if ($quantity > 0) {
            $_SESSION['cart'][$event_id]['quantity'] = $quantity;
            $_SESSION['cart_success'] = "Bilet miktarı güncellendi.";
        } else {
            unset($_SESSION['cart'][$event_id]);
            $_SESSION['cart_success'] = "Bilet sepetten çıkarıldı.";
        }
    }
    
    header("Location: cart.php");
    exit;
}

// Sepetten bilet silme işlemi
if (isset($_POST['remove_ticket'])) {
    $event_id = (int)$_POST['event_id'];
    if (isset($_SESSION['cart'][$event_id])) {
        unset($_SESSION['cart'][$event_id]);
        $_SESSION['cart_success'] = "Bilet sepetten kaldırıldı.";
    }
    header('Location: cart.php');
    exit();
}

// Sepetteki biletleri getir
$cart_items = [];
$total_price = 0;

if (!empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $event_id => $item) {
        $subtotal = $item['price'] * $item['quantity'];
        $total_price += $subtotal;
        
        $cart_items[] = [
            'event_id' => $event_id,
            'title' => $item['title'],
            'event_date' => $item['event_date'],
            'location' => $item['location'],
            'image_url' => $item['image_url'],
            'price' => $item['price'],
            'quantity' => $item['quantity'],
            'subtotal' => $subtotal
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sepetim - BeBi</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .cart-page {
            padding-top: 80px;
            min-height: 100vh;
            background: #f5f5f5;
        }

        .cart-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem 1rem;
        }

        .cart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .cart-title {
            font-size: 2rem;
            color: #333;
            margin: 0;
        }

        .cart-items {
            display: grid;
            gap: 1.5rem;
        }

        .cart-item {
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            overflow: hidden;
            display: grid;
            grid-template-columns: 200px 1fr auto;
            gap: 1.5rem;
        }

        .cart-item-image {
            width: 200px;
            height: 200px;
            object-fit: cover;
        }

        .cart-item-content {
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .cart-item-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: #333;
            margin: 0;
        }

        .cart-item-info {
            color: #666;
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .cart-item-info i {
            width: 20px;
            color: #4CAF50;
        }

        .cart-item-actions {
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            align-items: flex-end;
            gap: 1rem;
            background: #f8f9fa;
        }

        .quantity-controls {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .quantity-btn {
            background: #fff;
            border: 1px solid #ddd;
            width: 32px;
            height: 32px;
            border-radius: 5px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s;
        }

        .quantity-btn:hover {
            background: #f0f0f0;
        }

        .quantity-input {
            width: 60px;
            text-align: center;
            border: 1px solid #ddd;
            border-radius: 5px;
            padding: 0.5rem;
            font-size: 1rem;
        }

        .remove-btn {
            background: #dc3545;
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .remove-btn:hover {
            background: #c82333;
        }

        .cart-item-price {
            font-size: 1.25rem;
            font-weight: 600;
            color: #4CAF50;
        }

        .cart-summary {
            background: #fff;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-top: 2rem;
        }

        .cart-total {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 1.5rem;
            padding-bottom: 1.5rem;
            border-bottom: 2px solid #eee;
        }

        .checkout-btn {
            background: #4CAF50;
            color: white;
            border: none;
            padding: 1rem 2rem;
            border-radius: 5px;
            font-size: 1.1rem;
            cursor: pointer;
            transition: all 0.2s;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .checkout-btn:hover {
            background: #45a049;
        }

        .empty-cart {
            text-align: center;
            padding: 4rem 2rem;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .empty-cart i {
            font-size: 4rem;
            color: #ddd;
            margin-bottom: 1rem;
        }

        .empty-cart p {
            color: #666;
            font-size: 1.2rem;
            margin-bottom: 2rem;
        }

        .continue-shopping {
            display: inline-block;
            background: #4CAF50;
            color: white;
            text-decoration: none;
            padding: 1rem 2rem;
            border-radius: 5px;
            transition: all 0.2s;
            font-size: 1.1rem;
        }

        .continue-shopping:hover {
            background: #45a049;
        }

        .alert {
            padding: 1rem;
            border-radius: 5px;
            margin-bottom: 1rem;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        @media (max-width: 768px) {
            .cart-item {
                grid-template-columns: 1fr;
            }

            .cart-item-image {
                width: 100%;
                height: 200px;
            }

            .cart-item-actions {
                align-items: center;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="cart-page">
        <div class="cart-container">
            <div class="cart-header">
                <h1 class="cart-title">Sepetim</h1>
            </div>

            <?php if (isset($_SESSION['cart_success'])): ?>
                <div class="alert alert-success">
                    <?php 
                    echo $_SESSION['cart_success'];
                    unset($_SESSION['cart_success']);
                    ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['cart_error'])): ?>
                <div class="alert alert-error">
                    <?php 
                    echo $_SESSION['cart_error'];
                    unset($_SESSION['cart_error']);
                    ?>
                </div>
            <?php endif; ?>

            <?php if (empty($cart_items)): ?>
                <div class="empty-cart">
                    <i class="fas fa-shopping-cart"></i>
                    <p>Sepetinizde henüz bilet bulunmuyor.</p>
                    <a href="events.php" class="continue-shopping">
                        <i class="fas fa-ticket-alt"></i> Etkinliklere Göz At
                    </a>
                </div>
            <?php else: ?>
                <div class="cart-items">
                    <?php foreach ($cart_items as $item): ?>
                        <div class="cart-item">
                            <img src="<?php echo htmlspecialchars($item['image_url']); ?>" 
                                 alt="<?php echo htmlspecialchars($item['title']); ?>" 
                                 class="cart-item-image">
                            
                            <div class="cart-item-content">
                                <h3 class="cart-item-title"><?php echo htmlspecialchars($item['title']); ?></h3>
                                <div class="cart-item-info">
                                    <p>
                                        <i class="far fa-calendar"></i>
                                        <?php echo date('d.m.Y H:i', strtotime($item['event_date'])); ?>
                                    </p>
                                    <p>
                                        <i class="fas fa-map-marker-alt"></i>
                                        <?php echo htmlspecialchars($item['location']); ?>
                                    </p>
                                    <p>
                                        <i class="fas fa-ticket-alt"></i>
                                        Birim Fiyat: <?php echo number_format($item['price'], 2, ',', '.'); ?> TL
                                    </p>
                                </div>
                            </div>

                            <div class="cart-item-actions">
                                <form method="POST" class="quantity-controls">
                                    <input type="hidden" name="event_id" value="<?php echo $item['event_id']; ?>">
                                    <button type="submit" name="update_quantity" class="quantity-btn" onclick="this.form.quantity.value--">
                                        <i class="fas fa-minus"></i>
                                    </button>
                                    <input type="number" name="quantity" value="<?php echo $item['quantity']; ?>" 
                                           min="1" class="quantity-input" onchange="this.form.submit()">
                                    <button type="submit" name="update_quantity" class="quantity-btn" onclick="this.form.quantity.value++">
                                        <i class="fas fa-plus"></i>
                                    </button>
                                </form>

                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="event_id" value="<?php echo $item['event_id']; ?>">
                                    <button type="submit" name="remove_ticket" class="remove-btn">
                                        <i class="fas fa-trash"></i> Kaldır
                                    </button>
                                </form>

                                <div class="cart-item-price">
                                    Toplam: <?php echo number_format($item['subtotal'], 2, ',', '.'); ?> TL
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="cart-summary">
                    <div class="cart-total">
                        <span>Toplam Tutar:</span>
                        <span><?php echo number_format($total_price, 2, ',', '.'); ?> TL</span>
                    </div>
                    <a href="checkout.php" class="checkout-btn">
                        <i class="fas fa-credit-card"></i> Ödemeye Geç
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
    // Miktar değişikliğinde form otomatik submit
    document.querySelectorAll('.quantity-input').forEach(input => {
        input.addEventListener('change', function() {
            if (this.value < 1) this.value = 1;
            this.form.submit();
        });
    });

    // Artır/Azalt butonları için form submit
    document.querySelectorAll('.quantity-btn').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const input = this.parentElement.querySelector('.quantity-input');
            const currentValue = parseInt(input.value);
            
            if (this.querySelector('.fa-minus')) {
                if (currentValue > 1) input.value = currentValue - 1;
            } else {
                input.value = currentValue + 1;
            }
            
            this.form.submit();
        });
    });
    </script>
</body>
</html> 