<?php
session_start();
require_once 'config/db.php';
require_once 'config/weather.php';

// Kategori filtresi
$category_filter = isset($_GET['category']) ? (int)$_GET['category'] : null;
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';

// Etkinlikleri getir
$query = "SELECT e.*, c.name as category_name,
          (SELECT COUNT(*) FROM tickets t WHERE t.event_id = e.id) as sold_tickets
          FROM events e 
          LEFT JOIN event_categories c ON e.category_id = c.id 
          WHERE e.event_date >= CURDATE()";

$params = [];
$types = "";

if ($category_filter) {
    $query .= " AND e.category_id = ?";
    $params[] = $category_filter;
    $types .= "i";
}

if ($search_query) {
    $query .= " AND (e.title LIKE ? OR e.description LIKE ? OR e.location LIKE ?)";
    $search_param = "%$search_query%";
    $params = array_merge($params, [$search_param, $search_param, $search_param]);
    $types .= "sss";
}

$query .= " ORDER BY e.event_date ASC";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$events = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Toplam etkinlik sayısı
$count_query = "SELECT COUNT(*) as total FROM events WHERE event_date >= CURDATE()";
if ($category_filter) {
    $count_query .= " AND category_id = ?";
    $count_stmt = $conn->prepare($count_query);
    $count_stmt->bind_param("i", $category_filter);
    $count_stmt->execute();
    $total_events = $count_stmt->get_result()->fetch_assoc()['total'];
} else {
    $total_events = $conn->query($count_query)->fetch_assoc()['total'];
}

// Kategorileri getir (etkinlik sayısı ile)
$categories_query = "SELECT c.*, COUNT(e.id) as event_count 
                      FROM event_categories c 
                      LEFT JOIN events e ON c.id = e.category_id AND e.event_date >= CURDATE()
                      GROUP BY c.id 
                      ORDER BY event_count DESC";
$categories = $conn->query($categories_query)->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Etkinlikler - BeBi</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/aos@next/dist/aos.css" />
    <link rel="stylesheet" href="assets/css/style.css">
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

        .events-page {
            padding: 2rem;
            background: var(--bg-light);
            min-height: 100vh;
        }

        .events-container {
            max-width: 1400px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 2rem;
        }

        /* Sidebar Styles */
        .events-sidebar {
            background: var(--white);
            border-radius: 20px;
            padding: 2rem;
            box-shadow: var(--shadow-sm);
            height: fit-content;
            position: sticky;
            top: 2rem;
        }

        .sidebar-section {
            margin-bottom: 2rem;
        }

        .sidebar-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--primary-color);
        }

        .search-box {
            position: relative;
            margin-bottom: 1.5rem;
        }

        .search-input {
            width: 100%;
            padding: 1rem 1rem 1rem 3rem;
            border: 2px solid #eee;
            border-radius: 10px;
            font-size: 1rem;
            transition: var(--transition);
        }

        .search-input:focus {
            border-color: var(--primary-color);
            outline: none;
            box-shadow: 0 0 0 3px rgba(76, 175, 80, 0.1);
        }

        .search-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-light);
        }

        .category-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .category-item {
            margin-bottom: 0.5rem;
        }

        .category-link {
            display: flex;
            align-items: center;
            padding: 0.8rem 1rem;
            color: var(--text-dark);
            text-decoration: none;
            border-radius: 8px;
            transition: var(--transition);
        }

        .category-link:hover,
        .category-link.active {
            background: var(--primary-color);
            color: var(--white);
        }

        .category-link i {
            margin-right: 0.8rem;
            font-size: 1.1rem;
        }

        .category-count {
            margin-left: auto;
            background: rgba(255, 255, 255, 0.2);
            padding: 0.2rem 0.6rem;
            border-radius: 12px;
            font-size: 0.9rem;
        }

        /* Events Grid */
        .events-content {
            background: var(--white);
            border-radius: 20px;
            padding: 2rem;
            box-shadow: var(--shadow-sm);
        }

        .events-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #eee;
        }

        .events-title {
            font-size: 2.2rem;
            font-weight: 700;
            color: var(--text-dark);
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            letter-spacing: -0.5px;
        }

        .events-count {
            color: var(--text-light);
            font-size: 1rem;
        }

        .events-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 2rem;
        }

        .event-card {
            background: var(--white);
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            transition: var(--transition);
            text-decoration: none;
            color: inherit;
            position: relative;
            border: 1px solid rgba(0, 0, 0, 0.05);
        }

        .event-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--primary-color);
            transform: scaleX(0);
            transition: var(--transition);
            transform-origin: left;
        }

        .event-card:hover {
            transform: translateY(-12px) scale(1.02);
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.15);
            border-color: rgba(76, 175, 80, 0.2);
        }

        .event-card:hover::before {
            transform: scaleX(1);
        }

        .event-image {
            width: 100%;
            height: 220px;
            object-fit: cover;
            transition: var(--transition);
            image-rendering: -webkit-optimize-contrast;
            image-rendering: crisp-edges;
            image-rendering: high-quality;
            -webkit-backface-visibility: hidden;
            backface-visibility: hidden;
            -webkit-transform: translateZ(0);
            transform: translateZ(0);
            will-change: transform;
            filter: brightness(1) contrast(1.05) saturate(1.1);
        }

        .event-card:hover .event-image {
            transform: scale(1.08);
            filter: brightness(1.05) contrast(1.1) saturate(1.15);
        }

        .event-content {
            padding: 1.8rem;
            background: linear-gradient(to bottom, rgba(255,255,255,1) 0%, rgba(255,255,255,0.98) 100%);
        }

        .event-date {
            font-size: 0.9rem;
            color: var(--primary-color);
            font-weight: 500;
            margin-bottom: 0.8rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .event-title {
            font-size: 1.4rem;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 1rem;
            line-height: 1.4;
            letter-spacing: -0.3px;
            transition: color 0.3s ease;
        }

        .event-card:hover .event-title {
            color: var(--primary-color);
        }

        .event-location {
            font-size: 0.95rem;
            color: var(--text-light);
            margin-bottom: 0.8rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .event-weather {
            font-size: 0.9rem;
            color: var(--secondary-color);
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem;
            background: rgba(33, 150, 243, 0.1);
            border-radius: 8px;
        }

        .event-weather i {
            font-size: 1rem;
        }

        .event-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 1rem;
            border-top: 1px solid #eee;
        }

        .event-price {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--primary-color);
            letter-spacing: -0.5px;
        }

        .event-button {
            padding: 0.7rem 1.5rem;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: var(--white);
            border-radius: 30px;
            font-size: 0.95rem;
            font-weight: 600;
            text-decoration: none;
            transition: var(--transition);
            box-shadow: 0 4px 15px rgba(76, 175, 80, 0.25);
            letter-spacing: 0.3px;
        }

        .event-button:hover {
            background: linear-gradient(135deg, var(--primary-dark), var(--primary-color));
            transform: translateY(-3px) scale(1.05);
            box-shadow: 0 6px 20px rgba(76, 175, 80, 0.4);
        }

        /* Filter Tags */
        .filter-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 0.8rem;
            margin-bottom: 2rem;
        }

        .filter-tag {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            background: var(--bg-light);
            border-radius: 20px;
            font-size: 0.9rem;
            color: var(--text-dark);
            transition: var(--transition);
        }

        .filter-tag:hover {
            background: var(--primary-color);
            color: var(--white);
        }

        .filter-tag i {
            font-size: 0.8rem;
        }

        /* Loading State */
        .loading-state {
            text-align: center;
            padding: 3rem;
            color: var(--text-light);
        }

        .loading-spinner {
            width: 40px;
            height: 40px;
            border: 3px solid var(--bg-light);
            border-top: 3px solid var(--primary-color);
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin: 0 auto 1rem;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* No Results State */
        .no-results {
            text-align: center;
            padding: 3rem;
            color: var(--text-light);
        }

        .no-results i {
            font-size: 3rem;
            color: var(--primary-color);
            margin-bottom: 1rem;
        }

        /* Responsive Design */
        @media (max-width: 1024px) {
            .events-container {
                grid-template-columns: 250px 1fr;
            }
        }

        @media (max-width: 768px) {
            .events-container {
                grid-template-columns: 1fr;
            }

            .events-sidebar {
                position: static;
                margin-bottom: 2rem;
            }

            .events-grid {
                grid-template-columns: 1fr;
            }

            .events-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="events-page">
        <div class="events-container">
            <!-- Sidebar -->
            <aside class="events-sidebar" data-aos="fade-right">
                <div class="sidebar-section">
                    <form method="GET" action="events.php" class="search-box">
                        <i class="fas fa-search search-icon"></i>
                        <input type="text" class="search-input" placeholder="Etkinlik ara..." 
                               id="searchInput" name="search" value="<?php echo htmlspecialchars($search_query); ?>">
                        <?php if ($category_filter): ?>
                            <input type="hidden" name="category" value="<?php echo $category_filter; ?>">
                        <?php endif; ?>
                    </form>
                </div>

                <div class="sidebar-section">
                    <h3 class="sidebar-title">Kategoriler</h3>
                    <ul class="category-list">
                        <?php
                        foreach ($categories as $category):
                            $is_active = isset($_GET['category']) && $_GET['category'] == $category['id'];
                        ?>
                            <li class="category-item">
                                <a href="?category=<?php echo $category['id']; ?>" 
                                   class="category-link <?php echo $is_active ? 'active' : ''; ?>">
                                    <i class="fas fa-music"></i>
                                    <?php echo htmlspecialchars($category['name']); ?>
                                    <span class="category-count"><?php echo $category['event_count']; ?></span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </aside>

            <!-- Main Content -->
            <main class="events-content" data-aos="fade-up">
                <div class="events-header">
                    <div>
                        <h1 class="events-title">
                            <?php
                            if (isset($_GET['category'])) {
                                $category_query = "SELECT name FROM event_categories WHERE id = ?";
                                $stmt = $conn->prepare($category_query);
                                $stmt->bind_param("i", $_GET['category']);
                                $stmt->execute();
                                $category_name = $stmt->get_result()->fetch_assoc()['name'];
                                echo htmlspecialchars($category_name) . " Etkinlikleri";
                            } else {
                                echo "Tüm Etkinlikler";
                            }
                            ?>
                        </h1>
                        <p class="events-count">
                            <?php echo $total_events . " etkinlik bulundu"; ?>
                        </p>
                    </div>
                </div>

                <?php if (isset($_GET['category'])): ?>
                <div class="filter-tags">
                    <a href="events.php" class="filter-tag">
                        <i class="fas fa-times"></i>
                        Kategori Filtresini Kaldır
                    </a>
                </div>
                <?php endif; ?>

                <div class="events-grid">
                    <?php
                    if (empty($events)):
                    ?>
                        <div class="no-results">
                            <i class="fas fa-calendar-times"></i>
                            <h3>Etkinlik Bulunamadı</h3>
                            <p>Aradığınız kriterlere uygun etkinlik bulunamadı.</p>
                        </div>
                    <?php else:
                        foreach ($events as $event):
                    ?>
                            <a href="event_detail.php?id=<?php echo $event['id']; ?>" class="event-card" data-aos="fade-up">
                                <?php if (!empty($event['image_url'])): ?>
                                    <img src="<?php echo htmlspecialchars($event['image_url']); ?>" 
                                         alt="<?php echo htmlspecialchars($event['title']); ?>" 
                                         class="event-image">
                                <?php else: ?>
                                    <div class="event-image" style="background: #f0f0f0; display: flex; align-items: center; justify-content: center;">
                                        <i class="fas fa-calendar-alt" style="font-size: 3rem; color: #ccc;"></i>
                                    </div>
                                <?php endif; ?>
                                <div class="event-content">
                                    <div class="event-date">
                                        <i class="far fa-calendar"></i>
                                        <?php echo date('d.m.Y H:i', strtotime($event['event_date'])); ?>
                                    </div>
                                    <h3 class="event-title"><?php echo htmlspecialchars($event['title']); ?></h3>
                            <div class="event-location">
                                <i class="fas fa-map-marker-alt"></i>
                                <?php echo htmlspecialchars($event['location']); ?>
                            </div>
                            <?php
                            // Hava durumu bilgisi
                            $city = explode(',', $event['location'])[0]; // Şehir adını al
                            $weather = getWeatherByCity(trim($city), $event['event_date']);
                            ?>
                            <div class="event-weather">
                                <i class="fas <?php echo $weather['icon']; ?>"></i>
                                <span><?php echo $weather['description']; ?>, <?php echo $weather['temperature']; ?>°C</span>
                            </div>
                            <div class="event-footer">
                                <div class="event-price">
                                    <?php echo number_format($event['price'], 2, ',', '.'); ?> ₺
                                </div>
                                <span class="event-button">Bilet Al</span>
                            </div>
                                </div>
                            </a>
                    <?php 
                        endforeach;
                    endif;
                    ?>
                </div>
            </main>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script src="https://unpkg.com/aos@next/dist/aos.js"></script>
    <script>
        // Initialize AOS
        AOS.init({
            duration: 800,
            once: true,
            offset: 100
        });

        // Search functionality - Submit form on Enter or after delay
        const searchInput = document.getElementById('searchInput');
        const searchForm = searchInput.closest('form');
        let searchTimeout;

        searchInput.addEventListener('input', function(e) {
            clearTimeout(searchTimeout);
            // Auto-submit after 500ms of no typing
            searchTimeout = setTimeout(function() {
                if (searchInput.value.length === 0 || searchInput.value.length >= 2) {
                    searchForm.submit();
                }
            }, 500);
        });

        searchInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                clearTimeout(searchTimeout);
                searchForm.submit();
            }
        });
    </script>
</body>
</html> 