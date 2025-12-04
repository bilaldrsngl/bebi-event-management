<?php
session_start();
require_once 'config/db.php';

if (!isset($_GET['id'])) {
    echo '<p class="error">Etkinlik ID\'si gerekli.</p>';
    exit;
}

$event_id = (int)$_GET['id'];

// Etkinlik detaylarını getir
$query = "SELECT e.*, c.name as category_name, 
          (SELECT COUNT(*) FROM tickets t WHERE t.event_id = e.id) as sold_tickets 
          FROM events e 
          LEFT JOIN event_categories c ON e.category_id = c.id 
          WHERE e.id = ? AND e.event_date >= CURDATE()";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $event_id);
$stmt->execute();
$result = $stmt->get_result();
$event = $result->fetch_assoc();

if (!$event) {
    echo '<p class="error">Etkinlik bulunamadı.</p>';
    exit;
}

$remaining = $event['capacity'] - $event['sold_tickets'];
?>

<div class="event-detail">
    <div class="event-detail-header">
        <?php if ($event['image_url']): ?>
            <img src="<?php echo htmlspecialchars($event['image_url']); ?>" 
                 alt="<?php echo htmlspecialchars($event['title']); ?>" 
                 class="event-detail-image">
        <?php else: ?>
            <div class="event-detail-image-placeholder">
                <i class="fas fa-calendar-alt"></i>
            </div>
        <?php endif; ?>
        <div class="event-detail-info">
            <span class="event-category">
                <?php echo htmlspecialchars($event['category_name']); ?>
            </span>
            <h2><?php echo htmlspecialchars($event['title']); ?></h2>
            <div class="event-meta">
                <p>
                    <i class="far fa-calendar"></i>
                    <?php echo date('d.m.Y H:i', strtotime($event['event_date'])); ?>
                </p>
                <p>
                    <i class="fas fa-map-marker-alt"></i>
                    <?php echo htmlspecialchars($event['location']); ?>
                </p>
                <p>
                    <i class="fas fa-users"></i>
                    <?php echo $remaining . ' bilet kaldı'; ?>
                </p>
                <p>
                    <i class="fas fa-tag"></i>
                    <?php echo number_format($event['price'], 2); ?> TL
                </p>
            </div>
        </div>
    </div>

    <div class="event-detail-content">
        <div class="event-description">
            <h3>Etkinlik Açıklaması</h3>
            <p><?php echo nl2br(htmlspecialchars($event['description'])); ?></p>
        </div>

        <?php if (isset($_SESSION['user_id'])): ?>
            <?php if ($remaining > 0): ?>
                <form action="cart.php" method="POST" class="add-to-cart-form">
                    <input type="hidden" name="event_id" value="<?php echo $event['id']; ?>">
                    <div class="quantity-selector">
                        <button type="button" class="quantity-btn minus">-</button>
                        <input type="number" name="quantity" value="1" min="1" max="<?php echo $remaining; ?>" 
                               class="quantity-input" required>
                        <button type="button" class="quantity-btn plus">+</button>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">
                        <i class="fas fa-cart-plus"></i> Sepete Ekle
                    </button>
                </form>
            <?php else: ?>
                <div class="status-badge sold-out">Tükendi</div>
            <?php endif; ?>
        <?php else: ?>
            <div class="login-required">
                <i class="fas fa-lock"></i>
                <p>Bilet almak için giriş yapmalısınız</p>
                <a href="login.php" class="btn btn-primary">Giriş Yap</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Miktar seçici işlevselliği
    const quantityInput = document.querySelector('.quantity-input');
    if (quantityInput) {
        const minusBtn = quantityInput.previousElementSibling;
        const plusBtn = quantityInput.nextElementSibling;
        
        minusBtn.addEventListener('click', () => {
            const currentValue = parseInt(quantityInput.value);
            if (currentValue > 1) {
                quantityInput.value = currentValue - 1;
            }
        });
        
        plusBtn.addEventListener('click', () => {
            const currentValue = parseInt(quantityInput.value);
            const max = parseInt(quantityInput.getAttribute('max'));
            if (currentValue < max) {
                quantityInput.value = currentValue + 1;
            }
        });
    }

    // Sepete ekleme formu
    const addToCartForm = document.querySelector('.add-to-cart-form');
    if (addToCartForm) {
        addToCartForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const submitButton = this.querySelector('button[type="submit"]');
            const originalButtonText = submitButton.innerHTML;
            
            // Butonu devre dışı bırak ve yükleniyor göster
            submitButton.disabled = true;
            submitButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Ekleniyor...';
            
            fetch('cart.php', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Sepet sayısını güncelle
                    const cartCount = document.querySelector('.cart-count');
                    if (cartCount) {
                        cartCount.textContent = data.cart_count;
                    } else {
                        // Eğer sepet sayacı yoksa, yeni bir tane oluştur
                        const cartLink = document.querySelector('.cart-link');
                        if (cartLink) {
                            const newCartCount = document.createElement('span');
                            newCartCount.className = 'cart-count';
                            newCartCount.textContent = data.cart_count;
                            cartLink.appendChild(newCartCount);
                        }
                    }
                    
                    // Başarı mesajı göster
                    alert(data.message);
                    
                    // Modalı kapat
                    const modal = document.getElementById('eventModal');
                    if (modal) {
                        modal.style.display = 'none';
                        document.body.style.overflow = 'auto';
                    }
                } else {
                    // Hata mesajını göster
                    alert(data.message);
                    
                    // Eğer giriş yapılması gerekiyorsa yönlendir
                    if (data.redirect) {
                        window.location.href = data.redirect;
                    }
                }
            })
            .catch(error => {
                console.error('Hata:', error);
                alert('Bir hata oluştu. Lütfen tekrar deneyin.');
            })
            .finally(() => {
                // Butonu eski haline getir
                submitButton.disabled = false;
                submitButton.innerHTML = originalButtonText;
            });
        });
    }
});
</script> 