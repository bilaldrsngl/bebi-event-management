<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/includes/header.php';

// Genel istatistikler
$stats = [
    'total_events' => $conn->query("SELECT COUNT(*) as count FROM events")->fetch_assoc()['count'],
    'total_users' => $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'user'")->fetch_assoc()['count'],
    'total_tickets' => $conn->query("SELECT COUNT(*) as count FROM tickets WHERE status = 'sold'")->fetch_assoc()['count'],
    'total_revenue' => $conn->query("
        SELECT SUM(e.price) as total 
        FROM tickets t 
        JOIN events e ON t.event_id = e.id 
        WHERE t.status = 'sold'
    ")->fetch_assoc()['total'] ?? 0
];

// Kategori bazlı etkinlik ve bilet satış analizi
$category_stats = $conn->query("
    SELECT 
        c.name as category,
        COUNT(DISTINCT e.id) as event_count,
        COUNT(DISTINCT t.id) as ticket_count,
        SUM(e.price) as revenue,
        COUNT(DISTINCT t.user_id) as unique_buyers
    FROM event_categories c
    LEFT JOIN events e ON c.id = e.category_id
    LEFT JOIN tickets t ON e.id = t.event_id AND t.status = 'sold'
    GROUP BY c.id
    ORDER BY revenue DESC
")->fetch_all(MYSQLI_ASSOC);

// Kullanıcı davranış analizi (en çok hangi kategorilerde bilet alıyorlar)
$user_category_preferences = $conn->query("
    SELECT 
        c.name as category,
        COUNT(DISTINCT t.user_id) as user_count,
        COUNT(t.id) as ticket_count,
        AVG(e.price) as avg_spend
    FROM event_categories c
    JOIN events e ON c.id = e.category_id
    JOIN tickets t ON e.id = t.event_id AND t.status = 'sold'
    GROUP BY c.id
    ORDER BY user_count DESC
    LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

// Zaman bazlı satış analizi (son 30 gün)
$daily_sales = $conn->query("
    SELECT 
        DATE(t.purchase_date) as date,
        COUNT(DISTINCT t.id) as ticket_count,
        SUM(e.price) as revenue,
        COUNT(DISTINCT t.user_id) as unique_buyers
    FROM tickets t
    JOIN events e ON t.event_id = e.id
    WHERE t.purchase_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
    AND t.status = 'sold'
    GROUP BY DATE(t.purchase_date)
    ORDER BY date ASC
")->fetch_all(MYSQLI_ASSOC);

// En çok satan etkinlikler (detaylı ve güncel)
$top_events = $conn->query("
    SELECT 
        e.*,
        c.name as category,
        COUNT(DISTINCT t.id) as total_tickets,
        SUM(e.price) as total_revenue,
        COUNT(DISTINCT t.user_id) as unique_buyers,
        AVG(e.price) as avg_ticket_price,
        MIN(t.purchase_date) as first_sale,
        MAX(t.purchase_date) as last_sale
    FROM events e
    LEFT JOIN event_categories c ON e.category_id = c.id
    LEFT JOIN tickets t ON e.id = t.event_id AND t.status = 'sold'
    WHERE e.event_date >= CURDATE()
    GROUP BY e.id
    HAVING total_tickets > 0
    ORDER BY total_revenue DESC
    LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

// Her etkinlik için ek istatistikleri ayrı sorgularla alalım
foreach ($top_events as &$event) {
    // Son 30 günlük satışlar
    $last_month = $conn->query("
        SELECT COUNT(DISTINCT id) as count
        FROM tickets
        WHERE event_id = {$event['id']}
        AND purchase_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        AND status = 'sold'
    ")->fetch_assoc();
    $event['last_month_sales'] = $last_month['count'];

    // İptal edilen biletler
    $cancelled = $conn->query("
        SELECT COUNT(DISTINCT id) as count
        FROM tickets
        WHERE event_id = {$event['id']}
        AND status = 'cancelled'
    ")->fetch_assoc();
    $event['cancelled_tickets'] = $cancelled['count'];

    // Kullanılmış biletler
    $used = $conn->query("
        SELECT COUNT(DISTINCT t.id) as count
        FROM tickets t
        JOIN events e ON t.event_id = e.id
        WHERE t.event_id = {$event['id']}
        AND t.status = 'sold'
        AND e.event_date < CURDATE()
    ")->fetch_assoc();
    $event['used_tickets'] = $used['count'];

    // Aktif biletler
    $active = $conn->query("
        SELECT COUNT(DISTINCT t.id) as count
        FROM tickets t
        JOIN events e ON t.event_id = e.id
        WHERE t.event_id = {$event['id']}
        AND t.status = 'sold'
        AND e.event_date >= CURDATE()
    ")->fetch_assoc();
    $event['active_tickets'] = $active['count'];

    // Son alıcılar
    $recent_buyers = $conn->query("
        SELECT u.name, COUNT(t.id) as ticket_count
        FROM tickets t
        JOIN users u ON t.user_id = u.id
        WHERE t.event_id = {$event['id']}
        AND t.purchase_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        AND t.status = 'sold'
        GROUP BY t.user_id
        ORDER BY ticket_count DESC
        LIMIT 3
    ")->fetch_all(MYSQLI_ASSOC);
    
    $buyers_list = [];
    foreach ($recent_buyers as $buyer) {
        $buyers_list[] = $buyer['name'] . ' (' . $buyer['ticket_count'] . ' bilet)';
    }
    $event['recent_buyers_with_tickets'] = implode(', ', $buyers_list);

    // Son 7 günlük satışlar
    $last_week = $conn->query("
        SELECT COUNT(DISTINCT id) as count
        FROM tickets
        WHERE event_id = {$event['id']}
        AND purchase_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
        AND status = 'sold'
    ")->fetch_assoc();
    $event['last_week_sales'] = $last_week['count'];
    $event['last_week_revenue'] = $last_week['count'] * $event['price'];

    // Son 24 saatlik satışlar
    $last_24h = $conn->query("
        SELECT COUNT(DISTINCT id) as count
        FROM tickets
        WHERE event_id = {$event['id']}
        AND purchase_date >= DATE_SUB(CURDATE(), INTERVAL 24 HOUR)
        AND status = 'sold'
    ")->fetch_assoc();
    $event['last_24h_sales'] = $last_24h['count'];
    $event['last_24h_revenue'] = $last_24h['count'] * $event['price'];
}

// En aktif kullanıcılar (detaylı ve güncel)
$top_users = $conn->query("
    SELECT 
        u.id,
        u.name,
        u.email,
        COUNT(DISTINCT t.id) as total_tickets,
        SUM(e.price) as total_spent,
        COUNT(DISTINCT e.category_id) as category_count,
        AVG(e.price) as avg_spend,
        MAX(t.purchase_date) as last_purchase,
        MIN(t.purchase_date) as first_purchase,
        (
            SELECT COUNT(DISTINCT t2.id)
            FROM tickets t2
            JOIN events e2 ON t2.event_id = e2.id
            WHERE t2.user_id = u.id
            AND t2.purchase_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
            AND t2.status = 'sold'
        ) as last_month_tickets,
        (
            SELECT SUM(e2.price)
            FROM tickets t2
            JOIN events e2 ON t2.event_id = e2.id
            WHERE t2.user_id = u.id
            AND t2.purchase_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
            AND t2.status = 'sold'
        ) as last_month_spent,
        (
            SELECT GROUP_CONCAT(DISTINCT c.name SEPARATOR ', ')
            FROM tickets t2
            JOIN events e2 ON t2.event_id = e2.id
            JOIN event_categories c ON e2.category_id = c.id
            WHERE t2.user_id = u.id
            AND t2.purchase_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
            AND t2.status = 'sold'
            GROUP BY t2.user_id
            LIMIT 3
        ) as recent_categories,
        (
            SELECT COUNT(DISTINCT t2.id)
            FROM tickets t2
            JOIN events e2 ON t2.event_id = e2.id
            WHERE t2.user_id = u.id
            AND t2.status = 'cancelled'
        ) as cancelled_tickets,
        (
            SELECT COUNT(DISTINCT t2.id)
            FROM tickets t2
            JOIN events e2 ON t2.event_id = e2.id
            WHERE t2.user_id = u.id
            AND t2.status = 'sold'
            AND e2.event_date < CURDATE()
        ) as used_tickets,
        (
            SELECT COUNT(DISTINCT t2.id)
            FROM tickets t2
            JOIN events e2 ON t2.event_id = e2.id
            WHERE t2.user_id = u.id
            AND t2.status = 'sold'
            AND e2.event_date >= CURDATE()
        ) as active_tickets
    FROM users u
    LEFT JOIN tickets t ON u.id = t.user_id AND t.status = 'sold'
    LEFT JOIN events e ON t.event_id = e.id
    WHERE u.role = 'user'
    GROUP BY u.id
    HAVING total_tickets > 0
    ORDER BY total_spent DESC, last_month_spent DESC
    LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

// Bilet satış trendi (son 6 ay)
$monthly_trends = $conn->query("
    SELECT 
        DATE_FORMAT(t.purchase_date, '%Y-%m') as month,
        COUNT(DISTINCT e.id) as event_count,
        COUNT(DISTINCT t.id) as ticket_count,
        SUM(e.price) as revenue,
        COUNT(DISTINCT t.user_id) as unique_buyers,
        AVG(e.price) as avg_ticket_price
    FROM tickets t
    JOIN events e ON t.event_id = e.id
    WHERE t.purchase_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    AND t.status = 'sold'
    GROUP BY DATE_FORMAT(t.purchase_date, '%Y-%m')
    ORDER BY month ASC
")->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analitik - Admin Panel</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/aos@next/dist/aos.css" />
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary-color: #4CAF50;
            --primary-dark: #45a049;
            --secondary-color: #2196F3;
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
            margin-bottom: 2rem;
        }

        .page-title {
            font-size: 1.8rem;
            font-weight: 600;
            color: var(--text-dark);
            margin: 0;
        }

        .analytics-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .analytics-card {
            background: var(--white);
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: var(--shadow-sm);
            transition: var(--transition);
        }

        .analytics-card:hover {
            box-shadow: var(--shadow-md);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .card-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--text-dark);
            margin: 0;
        }

        .chart-container {
            position: relative;
            height: 300px;
            width: 100%;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: var(--white);
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: var(--shadow-sm);
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-md);
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: var(--white);
        }

        .stat-icon.primary {
            background: var(--primary-color);
        }

        .stat-icon.secondary {
            background: var(--secondary-color);
        }

        .stat-content {
            flex: 1;
        }

        .stat-value {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--text-dark);
            margin: 0;
            line-height: 1.2;
        }

        .stat-label {
            font-size: 0.9rem;
            color: var(--text-light);
            margin: 0;
        }

        .tables-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 2rem;
        }

        .table-card {
            background: var(--white);
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: var(--shadow-sm);
        }

        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .table-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--text-dark);
            margin: 0;
        }

        .table-container {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        th {
            font-weight: 600;
            color: var(--text-dark);
            background: var(--bg-light);
        }

        tr:hover {
            background: var(--bg-light);
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }

        .user-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: var(--primary-color);
            color: var(--white);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.9rem;
            font-weight: 500;
        }

        .user-name {
            font-weight: 500;
            color: var(--text-dark);
        }

        .user-email {
            font-size: 0.9rem;
            color: var(--text-light);
        }

        .event-title {
            font-weight: 500;
            color: var(--text-dark);
        }

        .event-category {
            font-size: 0.9rem;
            color: var(--text-light);
        }

        .ticket-count {
            font-weight: 600;
            color: var(--primary-color);
        }

        .revenue {
            font-weight: 600;
            color: var(--primary-color);
        }

        .event-date {
            font-size: 0.9rem;
            color: var(--text-light);
        }

        .last-month-sales,
        .last-month-tickets {
            font-weight: 600;
            color: var(--secondary-color);
        }

        .last-month-spent {
            font-weight: 600;
            color: var(--secondary-color);
        }

        .recent-categories {
            font-size: 0.9rem;
            color: var(--text-light);
            max-width: 150px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .active-tickets {
            color: #4CAF50;
            font-weight: 600;
        }

        .used-tickets {
            color: #2196F3;
            font-weight: 600;
        }

        .cancelled-tickets {
            color: #F44336;
            font-weight: 600;
        }

        .event-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .event-thumbnail {
            width: 50px;
            height: 50px;
            border-radius: 8px;
            object-fit: cover;
        }

        .event-title {
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 0.25rem;
        }

        .event-location {
            font-size: 0.9rem;
            color: var(--text-light);
        }

        .last-week-sales {
            font-weight: 600;
            color: var(--secondary-color);
        }

        .last-week-sales small {
            display: block;
            font-size: 0.85rem;
            color: var(--text-light);
            font-weight: normal;
        }

        .last-week-revenue {
            font-weight: 600;
            color: var(--secondary-color);
        }

        .recent-buyers {
            font-size: 0.9rem;
            color: var(--text-light);
            max-width: 150px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* Responsive Design */
        @media (max-width: 1200px) {
            .analytics-grid,
            .tables-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .admin-container {
                padding: 1rem;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .chart-container {
                height: 250px;
            }
        }

        .detailed-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 1rem;
        }

        .detailed-table td {
            padding: 1.5rem;
            background: var(--white);
            border: none;
            vertical-align: top;
        }

        .detailed-table tr {
            box-shadow: var(--shadow-sm);
            border-radius: 12px;
            transition: var(--transition);
        }

        .detailed-table tr:hover {
            box-shadow: var(--shadow-md);
            transform: translateY(-2px);
        }

        .event-details {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .event-details i {
            width: 16px;
            color: var(--text-light);
            margin-right: 0.5rem;
        }

        .ticket-status-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
        }

        .status-item {
            padding: 1rem;
            border-radius: 8px;
            background: var(--bg-light);
        }

        .status-item.total {
            background: rgba(76, 175, 80, 0.1);
            border: 1px solid rgba(76, 175, 80, 0.2);
        }

        .status-item.active {
            background: rgba(33, 150, 243, 0.1);
            border: 1px solid rgba(33, 150, 243, 0.2);
        }

        .status-item.used {
            background: rgba(255, 193, 7, 0.1);
            border: 1px solid rgba(255, 193, 7, 0.2);
        }

        .status-item.cancelled {
            background: rgba(244, 67, 54, 0.1);
            border: 1px solid rgba(244, 67, 54, 0.2);
        }

        .status-label {
            font-size: 0.9rem;
            color: var(--text-light);
            margin-bottom: 0.5rem;
        }

        .status-value {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--text-dark);
        }

        .status-subtext {
            font-size: 0.85rem;
            color: var(--text-light);
            margin-top: 0.25rem;
        }

        .sales-performance {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
        }

        .performance-item {
            padding: 1rem;
            border-radius: 8px;
            background: var(--bg-light);
        }

        .performance-item.total {
            grid-column: 1 / -1;
            background: rgba(76, 175, 80, 0.1);
            border: 1px solid rgba(76, 175, 80, 0.2);
        }

        .performance-item.last-24h {
            background: rgba(33, 150, 243, 0.1);
            border: 1px solid rgba(33, 150, 243, 0.2);
        }

        .performance-item.last-week {
            background: rgba(255, 193, 7, 0.1);
            border: 1px solid rgba(255, 193, 7, 0.2);
        }

        .performance-item.last-month {
            background: rgba(156, 39, 176, 0.1);
            border: 1px solid rgba(156, 39, 176, 0.2);
        }

        .performance-label {
            font-size: 0.9rem;
            color: var(--text-light);
            margin-bottom: 0.5rem;
        }

        .performance-value {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--text-dark);
        }

        .performance-value small {
            display: block;
            font-size: 0.85rem;
            color: var(--text-light);
            font-weight: normal;
            margin-top: 0.25rem;
        }

        .performance-subtext {
            font-size: 0.85rem;
            color: var(--text-light);
            margin-top: 0.25rem;
        }

        .recent-buyers {
            background: var(--bg-light);
            padding: 1rem;
            border-radius: 8px;
            border: 1px solid rgba(0, 0, 0, 0.1);
        }

        .buyers-header {
            font-size: 0.9rem;
            color: var(--text-light);
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 1px solid rgba(0, 0, 0, 0.1);
        }

        .buyer-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 0;
            font-size: 0.9rem;
            color: var(--text-dark);
        }

        .buyer-item i {
            color: var(--text-light);
        }

        .no-buyers {
            font-size: 0.9rem;
            color: var(--text-light);
            font-style: italic;
        }

        @media (max-width: 1200px) {
            .detailed-table td {
                display: block;
                width: 100%;
            }

            .ticket-status-grid,
            .sales-performance {
                grid-template-columns: 1fr;
            }

            .performance-item.total {
                grid-column: auto;
            }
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
                <h1 class="page-title">Analitik</h1>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-card" data-aos="fade-up">
                <div class="stat-icon primary">
                    <i class="fas fa-calendar-alt"></i>
                </div>
                <div class="stat-content">
                    <h3 class="stat-value"><?php echo number_format($stats['total_events']); ?></h3>
                    <p class="stat-label">Toplam Etkinlik</p>
                </div>
            </div>

            <div class="stat-card" data-aos="fade-up" data-aos-delay="100">
                <div class="stat-icon secondary">
                    <i class="fas fa-ticket-alt"></i>
                </div>
                <div class="stat-content">
                    <h3 class="stat-value"><?php echo number_format($stats['total_tickets']); ?></h3>
                    <p class="stat-label">Satılan Bilet</p>
                </div>
            </div>

            <div class="stat-card" data-aos="fade-up" data-aos-delay="200">
                <div class="stat-icon primary">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
                <div class="stat-content">
                    <h3 class="stat-value"><?php echo number_format($stats['total_revenue'], 2, ',', '.'); ?> ₺</h3>
                    <p class="stat-label">Toplam Gelir</p>
                </div>
            </div>

            <div class="stat-card" data-aos="fade-up" data-aos-delay="300">
                <div class="stat-icon secondary">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-content">
                    <h3 class="stat-value"><?php echo number_format($stats['total_users']); ?></h3>
                    <p class="stat-label">Toplam Kullanıcı</p>
                </div>
            </div>
        </div>

        <div class="analytics-grid">
            <!-- Kategori Bazlı Analiz -->
            <div class="analytics-card" data-aos="fade-up">
                <div class="card-header">
                    <h2 class="card-title">Kategori Bazlı Analiz</h2>
                </div>
                <div class="chart-container">
                    <canvas id="categoryChart"></canvas>
                </div>
                <div class="table-container" style="margin-top: 1rem;">
                    <table>
                        <thead>
                            <tr>
                                <th>Kategori</th>
                                <th>Etkinlik Sayısı</th>
                                <th>Bilet Sayısı</th>
                                <th>Gelir</th>
                                <th>Benzersiz Alıcı</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($category_stats as $category): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($category['category']); ?></td>
                                    <td><?php echo number_format($category['event_count']); ?></td>
                                    <td><?php echo number_format($category['ticket_count']); ?></td>
                                    <td><?php echo number_format($category['revenue'], 2, ',', '.'); ?> ₺</td>
                                    <td><?php echo number_format($category['unique_buyers']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Günlük Satış Trendi -->
            <div class="analytics-card" data-aos="fade-up" data-aos-delay="100">
                <div class="card-header">
                    <h2 class="card-title">Günlük Satış Trendi</h2>
                </div>
                <div class="chart-container">
                    <canvas id="dailySalesChart"></canvas>
                </div>
                <div class="table-container" style="margin-top: 1rem;">
                    <table>
                        <thead>
                            <tr>
                                <th>Tarih</th>
                                <th>Bilet Sayısı</th>
                                <th>Gelir</th>
                                <th>Benzersiz Alıcı</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($daily_sales as $sale): ?>
                                <tr>
                                    <td><?php echo date('d.m.Y', strtotime($sale['date'])); ?></td>
                                    <td><?php echo number_format($sale['ticket_count']); ?></td>
                                    <td><?php echo number_format($sale['revenue'], 2, ',', '.'); ?> ₺</td>
                                    <td><?php echo number_format($sale['unique_buyers']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Kullanıcı Davranış Analizi -->
            <div class="analytics-card" data-aos="fade-up" data-aos-delay="200">
                <div class="card-header">
                    <h2 class="card-title">Kullanıcı Kategori Tercihleri</h2>
                </div>
                <div class="chart-container">
                    <canvas id="userPreferencesChart"></canvas>
                </div>
                <div class="table-container" style="margin-top: 1rem;">
                    <table>
                        <thead>
                            <tr>
                                <th>Kategori</th>
                                <th>Kullanıcı Sayısı</th>
                                <th>Bilet Sayısı</th>
                                <th>Ort. Harcama</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($user_category_preferences as $pref): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($pref['category']); ?></td>
                                    <td><?php echo number_format($pref['user_count']); ?></td>
                                    <td><?php echo number_format($pref['ticket_count']); ?></td>
                                    <td><?php echo number_format($pref['avg_spend'], 2, ',', '.'); ?> ₺</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Aylık Trend Analizi -->
            <div class="analytics-card" data-aos="fade-up" data-aos-delay="300">
                <div class="card-header">
                    <h2 class="card-title">Aylık Trend Analizi</h2>
                </div>
                <div class="chart-container">
                    <canvas id="monthlyTrendChart"></canvas>
                </div>
                <div class="table-container" style="margin-top: 1rem;">
                    <table>
                        <thead>
                            <tr>
                                <th>Ay</th>
                                <th>Etkinlik Sayısı</th>
                                <th>Bilet Sayısı</th>
                                <th>Gelir</th>
                                <th>Ort. Bilet Fiyatı</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($monthly_trends as $trend): ?>
                                <tr>
                                    <td><?php echo date('F Y', strtotime($trend['month'] . '-01')); ?></td>
                                    <td><?php echo number_format($trend['event_count']); ?></td>
                                    <td><?php echo number_format($trend['ticket_count']); ?></td>
                                    <td><?php echo number_format($trend['revenue'], 2, ',', '.'); ?> ₺</td>
                                    <td><?php echo number_format($trend['avg_ticket_price'], 2, ',', '.'); ?> ₺</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="tables-grid">
            <!-- En Çok Satan Etkinlikler -->
            <div class="table-card" data-aos="fade-up">
                <div class="table-header">
                    <h2 class="table-title">En Çok Satan Etkinlikler</h2>
                </div>
                <div class="table-container">
                    <table class="detailed-table">
                        <thead>
                            <tr>
                                <th>Etkinlik Bilgileri</th>
                                <th>Bilet Durumu</th>
                                <th>Satış Performansı</th>
                                <th>Son Alıcılar</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($top_events as $event): ?>
                                <tr>
                                    <td>
                                        <div class="event-info">
                                            <?php if ($event['image_url']): ?>
                                                <img src="<?php echo htmlspecialchars($event['image_url']); ?>" 
                                                     alt="<?php echo htmlspecialchars($event['title']); ?>"
                                                     class="event-thumbnail">
                                            <?php endif; ?>
                                            <div class="event-details">
                                                <div class="event-title"><?php echo htmlspecialchars($event['title']); ?></div>
                                                <div class="event-category"><?php echo htmlspecialchars($event['category']); ?></div>
                                                <div class="event-location">
                                                    <i class="fas fa-map-marker-alt"></i>
                                                    <?php echo htmlspecialchars($event['location']); ?>
                                                </div>
                                                <div class="event-date">
                                                    <i class="fas fa-calendar-alt"></i>
                                                    <?php echo date('d.m.Y H:i', strtotime($event['event_date'])); ?>
                                                </div>
                                                <div class="event-capacity">
                                                    <i class="fas fa-ticket-alt"></i>
                                                    Kapasite: <?php echo number_format($event['capacity']); ?> kişi
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="ticket-status-grid">
                                            <div class="status-item total">
                                                <div class="status-label">Toplam Satış</div>
                                                <div class="status-value"><?php echo number_format($event['total_tickets']); ?> bilet</div>
                                                <div class="status-subtext"><?php echo number_format(($event['total_tickets'] / $event['capacity']) * 100, 1); ?>% doluluk</div>
                                            </div>
                                            <div class="status-item active">
                                                <div class="status-label">Aktif Biletler</div>
                                                <div class="status-value"><?php echo number_format($event['active_tickets']); ?></div>
                                                <div class="status-subtext">Kullanılmayı Bekleyen</div>
                                            </div>
                                            <div class="status-item used">
                                                <div class="status-label">Kullanılmış</div>
                                                <div class="status-value"><?php echo number_format($event['used_tickets']); ?></div>
                                                <div class="status-subtext">Tamamlanan</div>
                                            </div>
                                            <div class="status-item cancelled">
                                                <div class="status-label">İptal Edilen</div>
                                                <div class="status-value"><?php echo number_format($event['cancelled_tickets']); ?></div>
                                                <div class="status-subtext">İade Edilen</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="sales-performance">
                                            <div class="performance-item total">
                                                <div class="performance-label">Toplam Gelir</div>
                                                <div class="performance-value"><?php echo number_format($event['total_revenue'], 2, ',', '.'); ?> ₺</div>
                                                <div class="performance-subtext">
                                                    Ort. <?php echo number_format($event['avg_ticket_price'], 2, ',', '.'); ?> ₺/bilet
                                                </div>
                                            </div>
                                            <div class="performance-item last-24h">
                                                <div class="performance-label">Son 24 Saat</div>
                                                <div class="performance-value">
                                                    <?php echo number_format($event['last_24h_sales']); ?> bilet
                                                    <br>
                                                    <small><?php echo number_format($event['last_24h_revenue'], 2, ',', '.'); ?> ₺</small>
                                                </div>
                                            </div>
                                            <div class="performance-item last-week">
                                                <div class="performance-label">Son 7 Gün</div>
                                                <div class="performance-value">
                                                    <?php echo number_format($event['last_week_sales']); ?> bilet
                                                    <br>
                                                    <small><?php echo number_format($event['last_week_revenue'], 2, ',', '.'); ?> ₺</small>
                                                </div>
                                            </div>
                                            <div class="performance-item last-month">
                                                <div class="performance-label">Son 30 Gün</div>
                                                <div class="performance-value">
                                                    <?php echo number_format($event['last_month_sales']); ?> bilet
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="recent-buyers">
                                            <div class="buyers-header">Son Alıcılar (30 gün)</div>
                                            <?php if ($event['recent_buyers_with_tickets']): ?>
                                                <?php foreach (explode(', ', $event['recent_buyers_with_tickets']) as $buyer): ?>
                                                    <div class="buyer-item">
                                                        <i class="fas fa-user"></i>
                                                        <?php echo htmlspecialchars($buyer); ?>
                                                    </div>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <div class="no-buyers">Son 30 günde alıcı yok</div>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- En Aktif Kullanıcılar -->
            <div class="table-card" data-aos="fade-up" data-aos-delay="100">
                <div class="table-header">
                    <h2 class="table-title">En Aktif Kullanıcılar</h2>
                </div>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Kullanıcı</th>
                                <th>Toplam Bilet</th>
                                <th>Aktif</th>
                                <th>Kullanılmış</th>
                                <th>İptal</th>
                                <th>Son 30 Gün</th>
                                <th>Toplam Harcama</th>
                                <th>Son 30 Gün</th>
                                <th>Ort. Harcama</th>
                                <th>Son Kategoriler</th>
                                <th>Son Alışveriş</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($top_users as $user): ?>
                                <tr>
                                    <td>
                                        <div class="user-info">
                                            <div class="user-avatar">
                                                <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                                            </div>
                                            <div>
                                                <div class="user-name"><?php echo htmlspecialchars($user['name']); ?></div>
                                                <div class="user-email"><?php echo htmlspecialchars($user['email']); ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="ticket-count"><?php echo number_format($user['total_tickets']); ?></div>
                                    </td>
                                    <td>
                                        <div class="active-tickets"><?php echo number_format($user['active_tickets']); ?></div>
                                    </td>
                                    <td>
                                        <div class="used-tickets"><?php echo number_format($user['used_tickets']); ?></div>
                                    </td>
                                    <td>
                                        <div class="cancelled-tickets"><?php echo number_format($user['cancelled_tickets']); ?></div>
                                    </td>
                                    <td>
                                        <div class="last-month-tickets"><?php echo number_format($user['last_month_tickets']); ?></div>
                                    </td>
                                    <td>
                                        <div class="revenue"><?php echo number_format($user['total_spent'], 2, ',', '.'); ?> ₺</div>
                                    </td>
                                    <td>
                                        <div class="last-month-spent"><?php echo number_format($user['last_month_spent'], 2, ',', '.'); ?> ₺</div>
                                    </td>
                                    <td>
                                        <div class="avg-spend"><?php echo number_format($user['avg_spend'], 2, ',', '.'); ?> ₺</div>
                                    </td>
                                    <td>
                                        <div class="recent-categories"><?php echo htmlspecialchars($user['recent_categories'] ?? 'Veri yok'); ?></div>
                                    </td>
                                    <td>
                                        <div class="last-purchase">
                                            <?php echo $user['last_purchase'] ? date('d.m.Y H:i', strtotime($user['last_purchase'])) : 'Veri yok'; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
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

        // Kategori Bazlı Analiz Grafiği
        const categoryCtx = document.getElementById('categoryChart').getContext('2d');
        new Chart(categoryCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode(array_map(function($item) {
                    return $item['category'];
                }, $category_stats)); ?>,
                datasets: [{
                    label: 'Gelir (₺)',
                    data: <?php echo json_encode(array_map(function($item) {
                        return $item['revenue'];
                    }, $category_stats)); ?>,
                    backgroundColor: 'rgba(76, 175, 80, 0.7)',
                    borderColor: '#4CAF50',
                    borderWidth: 1,
                    yAxisID: 'y'
                }, {
                    label: 'Bilet Sayısı',
                    data: <?php echo json_encode(array_map(function($item) {
                        return $item['ticket_count'];
                    }, $category_stats)); ?>,
                    backgroundColor: 'rgba(33, 150, 243, 0.7)',
                    borderColor: '#2196F3',
                    borderWidth: 1,
                    yAxisID: 'y1'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top'
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let label = context.dataset.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                if (context.dataset.yAxisID === 'y') {
                                    label += new Intl.NumberFormat('tr-TR', { style: 'currency', currency: 'TRY' }).format(context.raw);
                                } else {
                                    label += new Intl.NumberFormat('tr-TR').format(context.raw);
                                }
                                return label;
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        type: 'linear',
                        position: 'left',
                        title: {
                            display: true,
                            text: 'Gelir (₺)'
                        },
                        ticks: {
                            callback: function(value) {
                                return new Intl.NumberFormat('tr-TR', { style: 'currency', currency: 'TRY' }).format(value);
                            }
                        }
                    },
                    y1: {
                        type: 'linear',
                        position: 'right',
                        title: {
                            display: true,
                            text: 'Bilet Sayısı'
                        },
                        grid: {
                            drawOnChartArea: false
                        },
                        ticks: {
                            callback: function(value) {
                                return new Intl.NumberFormat('tr-TR').format(value);
                            }
                        }
                    }
                }
            }
        });

        // Günlük Satış Trendi Grafiği
        const dailySalesCtx = document.getElementById('dailySalesChart').getContext('2d');
        new Chart(dailySalesCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode(array_map(function($item) {
                    return date('d.m.Y', strtotime($item['date']));
                }, $daily_sales)); ?>,
                datasets: [{
                    label: 'Gelir (₺)',
                    data: <?php echo json_encode(array_map(function($item) {
                        return $item['revenue'];
                    }, $daily_sales)); ?>,
                    borderColor: '#4CAF50',
                    backgroundColor: 'rgba(76, 175, 80, 0.1)',
                    tension: 0.4,
                    fill: true,
                    yAxisID: 'y'
                }, {
                    label: 'Benzersiz Alıcı',
                    data: <?php echo json_encode(array_map(function($item) {
                        return $item['unique_buyers'];
                    }, $daily_sales)); ?>,
                    borderColor: '#2196F3',
                    backgroundColor: 'rgba(33, 150, 243, 0.1)',
                    tension: 0.4,
                    fill: true,
                    yAxisID: 'y1'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top'
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let label = context.dataset.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                if (context.dataset.yAxisID === 'y') {
                                    label += new Intl.NumberFormat('tr-TR', { style: 'currency', currency: 'TRY' }).format(context.raw);
                                } else {
                                    label += new Intl.NumberFormat('tr-TR').format(context.raw);
                                }
                                return label;
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        type: 'linear',
                        position: 'left',
                        title: {
                            display: true,
                            text: 'Gelir (₺)'
                        },
                        ticks: {
                            callback: function(value) {
                                return new Intl.NumberFormat('tr-TR', { style: 'currency', currency: 'TRY' }).format(value);
                            }
                        }
                    },
                    y1: {
                        type: 'linear',
                        position: 'right',
                        title: {
                            display: true,
                            text: 'Benzersiz Alıcı'
                        },
                        grid: {
                            drawOnChartArea: false
                        },
                        ticks: {
                            callback: function(value) {
                                return new Intl.NumberFormat('tr-TR').format(value);
                            }
                        }
                    }
                }
            }
        });

        // Kullanıcı Kategori Tercihleri Grafiği
        const userPreferencesCtx = document.getElementById('userPreferencesChart').getContext('2d');
        new Chart(userPreferencesCtx, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode(array_map(function($item) {
                    return $item['category'];
                }, $user_category_preferences)); ?>,
                datasets: [{
                    data: <?php echo json_encode(array_map(function($item) {
                        return $item['user_count'];
                    }, $user_category_preferences)); ?>,
                    backgroundColor: [
                        '#4CAF50',
                        '#2196F3',
                        '#FFC107',
                        '#9C27B0',
                        '#F44336'
                    ],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'right'
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let label = context.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                label += new Intl.NumberFormat('tr-TR').format(context.raw) + ' kullanıcı';
                                return label;
                            }
                        }
                    }
                }
            }
        });

        // Aylık Trend Analizi Grafiği
        const monthlyTrendCtx = document.getElementById('monthlyTrendChart').getContext('2d');
        new Chart(monthlyTrendCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode(array_map(function($item) {
                    return date('F Y', strtotime($item['month'] . '-01'));
                }, $monthly_trends)); ?>,
                datasets: [{
                    label: 'Gelir (₺)',
                    data: <?php echo json_encode(array_map(function($item) {
                        return $item['revenue'];
                    }, $monthly_trends)); ?>,
                    borderColor: '#4CAF50',
                    backgroundColor: 'rgba(76, 175, 80, 0.1)',
                    tension: 0.4,
                    fill: true,
                    yAxisID: 'y'
                }, {
                    label: 'Ortalama Bilet Fiyatı (₺)',
                    data: <?php echo json_encode(array_map(function($item) {
                        return $item['avg_ticket_price'];
                    }, $monthly_trends)); ?>,
                    borderColor: '#FFC107',
                    backgroundColor: 'rgba(255, 193, 7, 0.1)',
                    tension: 0.4,
                    fill: true,
                    yAxisID: 'y1'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top'
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let label = context.dataset.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                label += new Intl.NumberFormat('tr-TR', { style: 'currency', currency: 'TRY' }).format(context.raw);
                                return label;
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        type: 'linear',
                        position: 'left',
                        title: {
                            display: true,
                            text: 'Gelir (₺)'
                        },
                        ticks: {
                            callback: function(value) {
                                return new Intl.NumberFormat('tr-TR', { style: 'currency', currency: 'TRY' }).format(value);
                            }
                        }
                    },
                    y1: {
                        type: 'linear',
                        position: 'right',
                        title: {
                            display: true,
                            text: 'Ortalama Bilet Fiyatı (₺)'
                        },
                        grid: {
                            drawOnChartArea: false
                        },
                        ticks: {
                            callback: function(value) {
                                return new Intl.NumberFormat('tr-TR', { style: 'currency', currency: 'TRY' }).format(value);
                            }
                        }
                    }
                }
            }
        });
    </script>
</body>
</html> 