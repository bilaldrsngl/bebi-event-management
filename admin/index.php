<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth_check.php';

// Son 7 günün istatistikleri
$daily_stats = $conn->query("
    SELECT 
        DATE(created_at) as date,
        COUNT(*) as count,
        'users' as type
    FROM users 
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    GROUP BY DATE(created_at)
    UNION ALL
    SELECT 
        DATE(created_at) as date,
        COUNT(*) as count,
        'tickets' as type
    FROM ticket_purchases 
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    GROUP BY DATE(created_at)
    ORDER BY date ASC, type
")->fetch_all(MYSQLI_ASSOC);

// Son 5 etkinlik
$recent_events = $conn->query("
    SELECT e.*, c.name as category,
           COUNT(tp.id) as ticket_count
    FROM events e
    LEFT JOIN event_categories c ON e.category_id = c.id
    LEFT JOIN ticket_purchases tp ON e.id = tp.ticket_id
    GROUP BY e.id
    ORDER BY e.created_at DESC
    LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

// Son 5 kullanıcı
$recent_users = $conn->query("
    SELECT u.*, 
           COUNT(tp.id) as ticket_count
    FROM users u
    LEFT JOIN ticket_purchases tp ON u.id = tp.user_id
    WHERE u.role = 'user'
    GROUP BY u.id
    ORDER BY u.created_at DESC
    LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

// Genel istatistikler
$stats = [
    'total_events' => $conn->query("SELECT COUNT(*) as count FROM events")->fetch_assoc()['count'],
    'total_users' => $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'user'")->fetch_assoc()['count'],
    'total_tickets' => $conn->query("SELECT COUNT(*) as count FROM tickets")->fetch_assoc()['count'],
    'total_revenue' => $conn->query("
        SELECT SUM(e.price) as total 
        FROM tickets t 
        JOIN events e ON t.event_id = e.id
    ")->fetch_assoc()['total'] ?? 0
];
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/aos@next/dist/aos.css" />
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary-color: #4CAF50;
            --primary-dark: #45a049;
            --secondary-color: #2196F3;
            --secondary-dark: #1976D2;
            --danger-color: #dc3545;
            --danger-dark: #c82333;
            --warning-color: #ffc107;
            --warning-dark: #e0a800;
            --success-color: #28a745;
            --success-dark: #218838;
            --text-dark: #333;
            --text-light: #666;
            --bg-light: #f8f9fa;
            --white: #ffffff;
            --shadow-sm: 0 2px 8px rgba(0, 0, 0, 0.1);
            --shadow-md: 0 5px 15px rgba(0, 0, 0, 0.1);
            --shadow-lg: 0 8px 25px rgba(0, 0, 0, 0.1);
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        /* Top Navigation Bar */
        .top-nav {
            background: var(--white);
            box-shadow: var(--shadow-sm);
            padding: 1rem 2rem;
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .nav-container {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .nav-brand {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--primary-color);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .nav-brand i {
            font-size: 1.8rem;
        }

        .nav-menu {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }

        .nav-link {
            color: var(--text-dark);
            text-decoration: none;
            font-weight: 500;
            padding: 0.5rem 1rem;
            border-radius: 6px;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .nav-link:hover {
            background: var(--bg-light);
            color: var(--primary-color);
        }

        .nav-link.logout {
            color: var(--danger-color);
        }

        .nav-link.logout:hover {
            background: #fff5f5;
            color: var(--danger-dark);
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            background: var(--bg-light);
            border-radius: 20px;
            font-weight: 500;
        }

        .user-info i {
            color: var(--primary-color);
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
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #eee;
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .page-title {
            font-size: 1.8rem;
            font-weight: 600;
            color: var(--text-dark);
            margin: 0;
        }

        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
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

        .stat-icon.warning {
            background: var(--warning-color);
        }

        .stat-icon.success {
            background: var(--success-color);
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

        .dashboard-content {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 1.5rem;
        }

        .chart-card {
            background: var(--white);
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: var(--shadow-sm);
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
        }

        .recent-section {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .recent-card {
            background: var(--white);
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: var(--shadow-sm);
        }

        .recent-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .recent-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem;
            background: var(--bg-light);
            border-radius: 8px;
            transition: var(--transition);
        }

        .recent-item:hover {
            transform: translateX(5px);
            box-shadow: var(--shadow-sm);
        }

        .item-icon {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            color: var(--white);
        }

        .item-icon.event {
            background: var(--primary-color);
        }

        .item-icon.user {
            background: var(--secondary-color);
        }

        .item-content {
            flex: 1;
        }

        .item-title {
            font-weight: 500;
            color: var(--text-dark);
            margin: 0;
        }

        .item-meta {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-top: 0.5rem;
            font-size: 0.9rem;
            color: var(--text-light);
        }

        .item-meta i {
            width: 16px;
        }

        .item-status {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }

        .status-active {
            background: #e8f5e9;
            color: var(--success-color);
        }

        .status-pending {
            background: #fff3e0;
            color: var(--warning-color);
        }

        .quick-actions {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
            margin-top: 1rem;
        }

        .action-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.8rem;
            border: none;
            border-radius: 8px;
            font-size: 0.9rem;
            font-weight: 500;
            color: var(--white);
            text-decoration: none;
            transition: var(--transition);
            cursor: pointer;
        }

        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-sm);
        }

        .action-btn.primary {
            background: var(--primary-color);
        }

        .action-btn.primary:hover {
            background: var(--primary-dark);
        }

        .action-btn.secondary {
            background: var(--secondary-color);
        }

        .action-btn.secondary:hover {
            background: var(--secondary-dark);
        }

        /* Responsive Design */
        @media (max-width: 1200px) {
            .dashboard-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .dashboard-content {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .nav-container {
                flex-direction: column;
                gap: 1rem;
                padding: 0.5rem;
            }

            .nav-menu {
                width: 100%;
                justify-content: space-between;
            }

            .nav-link {
                padding: 0.5rem;
            }

            .user-info {
                display: none;
            }

            .admin-container {
                padding: 1rem;
            }

            .dashboard-grid {
                grid-template-columns: 1fr;
            }

            .quick-actions {
                grid-template-columns: 1fr;
            }

            .chart-container {
                height: 250px;
            }
        }
    </style>
</head>
<body>
    <!-- Top Navigation Bar -->
    <nav class="top-nav">
        <div class="nav-container">
            <a href="index.php" class="nav-brand">
                <i class="fas fa-ticket-alt"></i>
                Admin Panel
            </a>
            <div class="nav-menu">
                <a href="../index.php" class="nav-link">
                    <i class="fas fa-home"></i>
                    Ana Sayfa
                </a>
                <a href="events.php" class="nav-link">
                    <i class="fas fa-calendar-alt"></i>
                    Etkinlikler
                </a>
                <a href="users.php" class="nav-link">
                    <i class="fas fa-users"></i>
                    Kullanıcılar
                </a>
                <a href="analytics.php" class="nav-link">
                    <i class="fas fa-chart-bar"></i>
                    Analitik
                </a>
                <div class="user-info">
                    <i class="fas fa-user-circle"></i>
                    <?php echo htmlspecialchars($_SESSION['user_name']); ?>
                </div>
                <a href="../logout.php" class="nav-link logout">
                    <i class="fas fa-sign-out-alt"></i>
                    Çıkış
                </a>
            </div>
        </div>
    </nav>

    <div class="admin-container">
        <div class="page-header">
            <div class="header-left">
                <h1 class="page-title">Dashboard</h1>
            </div>
        </div>

        <div class="dashboard-grid">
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
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-content">
                    <h3 class="stat-value"><?php echo number_format($stats['total_users']); ?></h3>
                    <p class="stat-label">Toplam Kullanıcı</p>
                </div>
            </div>

            <div class="stat-card" data-aos="fade-up" data-aos-delay="200">
                <div class="stat-icon warning">
                    <i class="fas fa-ticket-alt"></i>
                </div>
                <div class="stat-content">
                    <h3 class="stat-value"><?php echo number_format($stats['total_tickets']); ?></h3>
                    <p class="stat-label">Satılan Bilet</p>
                </div>
            </div>

            <div class="stat-card" data-aos="fade-up" data-aos-delay="300">
                <div class="stat-icon success">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
                <div class="stat-content">
                    <h3 class="stat-value"><?php echo number_format($stats['total_revenue'], 2, ',', '.'); ?> ₺</h3>
                    <p class="stat-label">Toplam Gelir</p>
                </div>
            </div>
        </div>

        <div class="dashboard-content">
            <div class="chart-card" data-aos="fade-up">
                <div class="card-header">
                    <h2 class="card-title">Son 7 Gün İstatistikleri</h2>
                </div>
                <div class="chart-container">
                    <canvas id="dailyStatsChart"></canvas>
                </div>
            </div>

            <div class="recent-section">
                <div class="recent-card" data-aos="fade-up" data-aos-delay="100">
                    <div class="card-header">
                        <h2 class="card-title">Son Etkinlikler</h2>
                        <a href="events.php" class="action-btn secondary">
                            <i class="fas fa-plus"></i>
                            Yeni Etkinlik
                        </a>
                    </div>
                    <div class="recent-list">
                        <?php foreach ($recent_events as $event): ?>
                            <div class="recent-item">
                                <div class="item-icon event">
                                    <i class="fas fa-calendar"></i>
                                </div>
                                <div class="item-content">
                                    <h3 class="item-title"><?php echo htmlspecialchars($event['title']); ?></h3>
                                    <div class="item-meta">
                                        <span><i class="fas fa-tag"></i> <?php echo htmlspecialchars($event['category']); ?></span>
                                        <span><i class="fas fa-ticket-alt"></i> <?php echo $event['ticket_count']; ?> Bilet</span>
                                        <span><i class="fas fa-calendar"></i> <?php echo date('d.m.Y', strtotime($event['created_at'])); ?></span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="recent-card" data-aos="fade-up" data-aos-delay="200">
                    <div class="card-header">
                        <h2 class="card-title">Son Kullanıcılar</h2>
                        <a href="users.php" class="action-btn secondary">
                            <i class="fas fa-users"></i>
                            Tüm Kullanıcılar
                        </a>
                    </div>
                    <div class="recent-list">
                        <?php foreach ($recent_users as $user): ?>
                            <div class="recent-item">
                                <div class="item-icon user">
                                    <i class="fas fa-user"></i>
                                </div>
                                <div class="item-content">
                                    <h3 class="item-title"><?php echo htmlspecialchars($user['name'] . ' ' . $user['surname']); ?></h3>
                                    <div class="item-meta">
                                        <span><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($user['email']); ?></span>
                                        <span><i class="fas fa-ticket-alt"></i> <?php echo $user['ticket_count']; ?> Bilet</span>
                                        <span class="item-status <?php echo $user['is_approved'] ? 'status-active' : 'status-pending'; ?>">
                                            <?php echo $user['is_approved'] ? 'Onaylı' : 'Onay Bekliyor'; ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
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

        // Daily Statistics Chart
        const ctx = document.getElementById('dailyStatsChart').getContext('2d');
        
        // Verileri düzenle
        const dates = [...new Set(<?php echo json_encode(array_map(function($item) {
            return $item['date'];
        }, $daily_stats)); ?>)];
        
        const userData = dates.map(date => {
            const stat = <?php echo json_encode($daily_stats); ?>.find(s => s.date === date && s.type === 'users');
            return stat ? stat.count : 0;
        });
        
        const ticketData = dates.map(date => {
            const stat = <?php echo json_encode($daily_stats); ?>.find(s => s.date === date && s.type === 'tickets');
            return stat ? stat.count : 0;
        });

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: dates.map(date => new Date(date).toLocaleDateString('tr-TR', { 
                    day: 'numeric',
                    month: 'short'
                })),
                datasets: [{
                    label: 'Yeni Kullanıcılar',
                    data: userData,
                    borderColor: '#2196F3',
                    backgroundColor: 'rgba(33, 150, 243, 0.1)',
                    tension: 0.4,
                    fill: true
                }, {
                    label: 'Satılan Biletler',
                    data: ticketData,
                    borderColor: '#4CAF50',
                    backgroundColor: 'rgba(76, 175, 80, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                },
                plugins: {
                    legend: {
                        position: 'top'
                    }
                }
            }
        });
    </script>
</body>
</html> 