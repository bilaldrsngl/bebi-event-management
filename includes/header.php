<?php
// Aktif sayfayı belirle
$current_page = basename($_SERVER['PHP_SELF']);

// Kullanıcı adını getir
$user_name = '';
if (isset($_SESSION['user_id'])) {
    $stmt = $conn->prepare("SELECT name FROM users WHERE id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($user = $result->fetch_assoc()) {
        $user_name = $user['name'];
    }
}

// Sepetteki bilet sayısını hesapla
$cart_count = 0;
if (isset($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $cart_count += $item['quantity'];
    }
}
?>

<header class="header">
    <nav class="navbar">
        <div class="container">
            <div class="nav-left">
                <a href="index.php" class="logo">BeBi</a>
            </div>
            
            <div class="nav-right">
                <a href="events.php" class="nav-link <?php echo $current_page == 'events.php' ? 'active' : ''; ?>">
                    <i class="fas fa-calendar-alt"></i> Etkinlikler
                </a>
                
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="profile.php" class="nav-link <?php echo $current_page == 'profile.php' ? 'active' : ''; ?>">
                        <i class="fas fa-user"></i> <?php echo htmlspecialchars($user_name); ?>
                    </a>
                    <a href="cart.php" class="nav-link cart-link <?php echo $current_page == 'cart.php' ? 'active' : ''; ?>">
                        <i class="fas fa-shopping-cart"></i>
                        <?php if ($cart_count > 0): ?>
                            <span class="cart-count"><?php echo $cart_count; ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="logout.php" class="nav-link">
                        <i class="fas fa-sign-out-alt"></i> Çıkış
                    </a>
                <?php else: ?>
                    <a href="login.php" class="nav-link <?php echo $current_page == 'login.php' ? 'active' : ''; ?>">
                        <i class="fas fa-sign-in-alt"></i> Giriş
                    </a>
                    <a href="register.php" class="nav-link <?php echo $current_page == 'register.php' ? 'active' : ''; ?>">
                        <i class="fas fa-user-plus"></i> Kayıt Ol
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </nav>
</header>

<style>
.header {
    background: #fff;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    z-index: 1000;
}

.navbar {
    padding: 1rem 0;
}

.container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 1rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.nav-left {
    display: flex;
    align-items: center;
}

.logo {
    font-size: 2rem;
    font-weight: 700;
    color: #4CAF50;
    text-decoration: none;
    transition: color 0.2s;
}

.logo:hover {
    color: #45a049;
}

.nav-right {
    display: flex;
    align-items: center;
    gap: 1.5rem;
}

.nav-link {
    color: #333;
    text-decoration: none;
    font-weight: 500;
    padding: 0.5rem 1rem;
    border-radius: 5px;
    transition: all 0.2s;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.nav-link:hover {
    background: #f5f5f5;
    color: #4CAF50;
}

.nav-link.active {
    background: #4CAF50;
    color: white;
}

.nav-link i {
    font-size: 1.1rem;
}

.cart-link {
    position: relative;
}

.cart-count {
    position: absolute;
    top: -8px;
    right: -8px;
    background: #dc3545;
    color: white;
    font-size: 0.75rem;
    font-weight: 600;
    width: 20px;
    height: 20px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}

@media (max-width: 768px) {
    .container {
        flex-direction: column;
        gap: 1rem;
    }

    .nav-right {
        width: 100%;
        justify-content: center;
        flex-wrap: wrap;
    }

    .nav-link {
        font-size: 0.9rem;
        padding: 0.5rem;
    }

    .logo {
        font-size: 1.75rem;
    }
}
</style>

<script>
// Sepete ekleme başarılı mesajını göster
<?php if (isset($_SESSION['cart_success'])): ?>
    alert('<?php echo $_SESSION['cart_success']; ?>');
    <?php unset($_SESSION['cart_success']); ?>
<?php endif; ?>
</script> 