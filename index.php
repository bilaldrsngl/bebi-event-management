<?php
session_start();
require_once 'config/db.php';
require_once 'config/weather.php';

// Kullanıcı girişi kontrolü
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Admin kontrolü ve yönlendirme
if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin') {
    header('Location: admin/index.php');
    exit();
}

// Kullanıcının biletlerini getir
$tickets_stmt = $conn->prepare("
    SELECT t.*, e.title, e.event_date, e.location, e.image_url, e.price,
           tp.purchase_date, tp.status as purchase_status,
           DATEDIFF(e.event_date, CURRENT_TIMESTAMP) as days_remaining
    FROM tickets t
    JOIN events e ON t.event_id = e.id
    LEFT JOIN ticket_purchases tp ON t.id = tp.ticket_id
    WHERE t.user_id = ? AND t.status = 'active'
    ORDER BY e.event_date ASC
    LIMIT 10
");
$tickets_stmt->bind_param("i", $_SESSION['user_id']);
$tickets_stmt->execute();
$tickets_result = $tickets_stmt->get_result();
$tickets = $tickets_result->fetch_all(MYSQLI_ASSOC);

// Kullanıcı bilgilerini getir
$stmt = $conn->prepare("SELECT name FROM users WHERE id = ?");
$stmt->bind_param('i', $_SESSION['user_id']);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Öne çıkan etkinlikleri getir
$featured_query = "SELECT e.*, c.name as category_name,
                  (SELECT COUNT(*) FROM tickets t WHERE t.event_id = e.id) as sold_tickets
                  FROM events e 
                  LEFT JOIN event_categories c ON e.category_id = c.id 
                  WHERE e.event_date >= CURDATE() 
                  ORDER BY e.event_date ASC 
                  LIMIT 3";
$featured_events = $conn->query($featured_query)->fetch_all(MYSQLI_ASSOC);


// Kategorileri getir
$categories_query = "SELECT c.*, COUNT(e.id) as event_count 
                    FROM event_categories c 
                    LEFT JOIN events e ON c.id = e.category_id 
                    WHERE e.event_date >= CURDATE() 
                    GROUP BY c.id 
                    ORDER BY c.name ASC 
                    LIMIT 6";
$categories = $conn->query($categories_query)->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ana Sayfa - BeBi</title>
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

        /* Hero Section - Yeni Tasarım */
        .hero-section {
            position: relative;
            min-height: 55vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #f093fb 100%);
            background-size: 400% 400%;
            animation: gradientBG 20s ease infinite;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 3rem 1.5rem;
            overflow: hidden;
            margin-bottom: 3rem;
            border-radius: 0 0 40px 40px;
        }

        .hero-section::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 600px;
            height: 600px;
            background: radial-gradient(circle, rgba(255,255,255,0.15) 0%, transparent 70%);
            border-radius: 50%;
            animation: float 20s ease-in-out infinite;
        }

        .hero-section::after {
            content: '';
            position: absolute;
            bottom: -30%;
            left: -10%;
            width: 500px;
            height: 500px;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            border-radius: 50%;
            animation: float 25s ease-in-out infinite reverse;
        }


        .hero-content {
            max-width: 900px;
            color: var(--white);
            z-index: 2;
            position: relative;
            animation: fadeInUp 1s ease-out;
            background: rgba(255, 255, 255, 0.12);
            backdrop-filter: blur(30px) saturate(180%);
            -webkit-backdrop-filter: blur(30px) saturate(180%);
            padding: 4rem 3rem;
            border-radius: 32px;
            border: 2px solid rgba(255, 255, 255, 0.25);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2), 
                        inset 0 1px 0 rgba(255, 255, 255, 0.4),
                        0 0 0 1px rgba(255, 255, 255, 0.1);
            transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .hero-content:hover {
            transform: translateY(-8px) scale(1.02);
            background: rgba(255, 255, 255, 0.18);
            box-shadow: 0 25px 70px rgba(0, 0, 0, 0.25), 
                        inset 0 1px 0 rgba(255, 255, 255, 0.5),
                        0 0 0 1px rgba(255, 255, 255, 0.2);
            border-color: rgba(255, 255, 255, 0.4);
        }

        .hero-title {
            font-size: 3.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
            line-height: 1.2;
            text-shadow: 0 4px 20px rgba(0,0,0,0.2), 0 2px 8px rgba(0,0,0,0.15);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 1rem;
            letter-spacing: -1px;
            animation: fadeInUp 1s ease-out 0.2s both;
        }

        .hero-title i {
            font-size: 3rem;
            color: rgba(255, 255, 255, 1);
            animation: wave 2s ease-in-out infinite;
            filter: drop-shadow(0 4px 8px rgba(0,0,0,0.2));
        }

        @keyframes wave {
            0%, 100% { transform: rotate(0deg); }
            25% { transform: rotate(15deg); }
            75% { transform: rotate(-15deg); }
        }

        .hero-subtitle {
            font-size: 1.3rem;
            font-weight: 400;
            margin-bottom: 2.5rem;
            line-height: 1.6;
            opacity: 0.95;
            text-shadow: 0 2px 10px rgba(0,0,0,0.15);
            animation: fadeInUp 1s ease-out 0.4s both;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }

        .hero-buttons {
            display: flex;
            gap: 1.2rem;
            justify-content: center;
            flex-wrap: wrap;
            animation: fadeInUp 1s ease-out 0.6s both;
        }

        .hero-button {
            padding: 1rem 2.2rem;
            border-radius: 50px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            display: inline-flex;
            align-items: center;
            gap: 0.7rem;
            font-size: 1rem;
            position: relative;
            overflow: hidden;
            letter-spacing: 0.3px;
        }

        .hero-button.primary {
            background: var(--white);
            color: #667eea;
            box-shadow: 0 8px 25px rgba(255, 255, 255, 0.3);
        }

        .hero-button.secondary {
            background: rgba(255, 255, 255, 0.15);
            color: var(--white);
            border: 2px solid rgba(255, 255, 255, 0.3);
            backdrop-filter: blur(10px);
        }

        .hero-button::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            background: rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            transform: translate(-50%, -50%);
            transition: width 0.6s ease, height 0.6s ease;
        }

        .hero-button:hover::before {
            width: 400px;
            height: 400px;
        }

        .hero-button:hover {
            transform: translateY(-4px) scale(1.08);
            box-shadow: 0 12px 35px rgba(0, 0, 0, 0.25);
        }

        .hero-button.primary:hover {
            box-shadow: 0 12px 35px rgba(255, 255, 255, 0.4);
            background: rgba(255, 255, 255, 0.95);
        }

        .hero-button.secondary:hover {
            background: rgba(255, 255, 255, 0.25);
            border-color: rgba(255, 255, 255, 0.5);
        }

        .hero-button i {
            font-size: 1.1rem;
            transition: transform 0.3s ease;
        }

        .hero-button:hover i {
            transform: scale(1.2);
        }

        @media (max-width: 768px) {
            .hero-section {
                min-height: 45vh;
                padding: 2rem 1rem;
                border-radius: 0 0 30px 30px;
            }

            .hero-content {
                padding: 2.5rem 1.5rem;
                border-radius: 24px;
            }

            .hero-title {
                font-size: 2.2rem;
                gap: 0.8rem;
            }

            .hero-title i {
                font-size: 2rem;
            }

            .hero-subtitle {
                font-size: 1.1rem;
                margin-bottom: 2rem;
            }

            .hero-button {
                padding: 0.9rem 1.8rem;
                font-size: 0.95rem;
            }

            .hero-buttons {
                gap: 1rem;
            }
        }

        /* Events Section */
        .section {
            padding: 6rem 2rem;
            position: relative;
        }

        .featured-events {
            padding: 5rem 2rem;
            background: linear-gradient(to bottom, #ffffff 0%, #f8f9fa 100%);
        }

        .section-header {
            text-align: center;
            margin-bottom: 2rem;
            position: relative;
        }

        .section-title {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 0.8rem;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            letter-spacing: -0.5px;
        }

        .section-subtitle {
            font-size: 1.15rem;
            color: var(--text-light);
            max-width: 650px;
            margin: 0 auto;
            line-height: 1.7;
            font-weight: 400;
        }

        .events-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 2rem;
            margin-top: 2rem;
            max-width: 1200px;
            margin-left: auto;
            margin-right: auto;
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
            height: 100%;
            display: flex;
            flex-direction: column;
            isolation: isolate;
            border: 1px solid rgba(0, 0, 0, 0.05);
        }

        .event-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
            transform: scaleX(0);
            transition: var(--transition);
            transform-origin: left;
            z-index: 2;
        }

        .event-card::after {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, 
                rgba(76, 175, 80, 0.1),
                rgba(33, 150, 243, 0.1),
                rgba(156, 39, 176, 0.1),
                rgba(255, 152, 0, 0.1));
            opacity: 0;
            transition: opacity 0.3s ease;
            z-index: 1;
            pointer-events: none;
        }

        .event-card:hover {
            transform: translateY(-12px) scale(1.02);
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.15);
            border-color: rgba(76, 175, 80, 0.2);
        }

        .event-card:hover::before {
            transform: scaleX(1);
        }

        .event-card:hover::after {
            opacity: 1;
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
            flex: 1;
            display: flex;
            flex-direction: column;
            background: linear-gradient(to bottom, rgba(255,255,255,1) 0%, rgba(255,255,255,0.98) 100%);
        }

        .event-date {
            font-size: 0.95rem;
            color: var(--primary-color);
            font-weight: 500;
            margin-bottom: 0.8rem;
            display: flex;
            align-items: center;
            gap: 0.6rem;
        }

        .event-title {
            font-size: 1.5rem;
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
            font-size: 1rem;
            color: var(--text-light);
            margin-bottom: 0.8rem;
            display: flex;
            align-items: center;
            gap: 0.6rem;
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
            margin-top: auto;
            padding-top: 1.2rem;
            border-top: 1px solid rgba(0,0,0,0.1);
        }

        .event-price {
            font-size: 1.4rem;
            font-weight: 700;
            color: var(--primary-color);
            letter-spacing: -0.5px;
        }

        .event-button {
            padding: 0.9rem 1.8rem;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: var(--white);
            border-radius: 30px;
            font-size: 1rem;
            font-weight: 600;
            text-decoration: none;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(76, 175, 80, 0.25);
            letter-spacing: 0.3px;
        }

        .event-button::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, 
                rgba(255, 255, 255, 0.2),
                rgba(255, 255, 255, 0));
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .event-button:hover {
            transform: translateY(-3px) scale(1.05);
            box-shadow: 0 6px 20px rgba(76, 175, 80, 0.4);
        }

        .event-button:hover::before {
            opacity: 1;
        }

        /* Hava Durumu Widget */
        .weather-widget-section {
            padding: 2rem;
            margin-bottom: 2rem;
        }

        .weather-widget {
            max-width: 1200px;
            margin: 0 auto;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 24px;
            padding: 2.5rem;
            box-shadow: 0 10px 40px rgba(102, 126, 234, 0.3);
            color: white;
            position: relative;
            overflow: hidden;
        }

        .weather-widget::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -10%;
            width: 300px;
            height: 300px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            filter: blur(40px);
        }

        .weather-widget::after {
            content: '';
            position: absolute;
            bottom: -30%;
            left: -5%;
            width: 250px;
            height: 250px;
            background: rgba(255, 255, 255, 0.08);
            border-radius: 50%;
            filter: blur(30px);
        }

        .weather-main {
            display: flex;
            align-items: center;
            gap: 2rem;
            margin-bottom: 2rem;
            position: relative;
            z-index: 1;
        }

        .weather-icon-large {
            font-size: 5rem;
            opacity: 0.9;
            animation: float 3s ease-in-out infinite;
        }

        .weather-info-main {
            flex: 1;
        }

        .weather-city {
            font-size: 1.2rem;
            opacity: 0.9;
            margin-bottom: 0.5rem;
            font-weight: 500;
        }

        .weather-temp-large {
            font-size: 4rem;
            font-weight: 700;
            line-height: 1;
            margin-bottom: 0.5rem;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
        }

        .weather-desc-large {
            font-size: 1.3rem;
            opacity: 0.95;
            font-weight: 500;
        }

        .weather-details {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.5rem;
            position: relative;
            z-index: 1;
        }

        .weather-detail-item {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            padding: 1.2rem;
            border-radius: 16px;
            text-align: center;
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: all 0.3s ease;
        }

        .weather-detail-item:hover {
            background: rgba(255, 255, 255, 0.25);
            transform: translateY(-5px);
        }

        .weather-detail-item i {
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
            display: block;
            opacity: 0.9;
        }

        .weather-detail-item span {
            display: block;
            font-size: 0.9rem;
            opacity: 0.8;
            margin-bottom: 0.3rem;
        }

        .weather-detail-item strong {
            display: block;
            font-size: 1.2rem;
            font-weight: 600;
        }

        @media (max-width: 768px) {
            .weather-widget {
                padding: 2rem 1.5rem;
            }

            .weather-main {
                flex-direction: column;
                text-align: center;
                gap: 1rem;
            }

            .weather-icon-large {
                font-size: 4rem;
            }

            .weather-temp-large {
                font-size: 3rem;
            }

            .weather-details {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
        }

        /* Categories Section */
        .categories-section {
            background: var(--bg-light);
            position: relative;
            overflow: hidden;
            padding: 3rem 0;
        }

        .categories-grid {
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            gap: 1.5rem;
            max-width: 1200px;
            margin: 2rem auto 0;
            padding: 0 1rem;
            position: relative;
            z-index: 1;
        }

        .category-card {
            background: var(--white);
            border-radius: 16px;
            padding: 1.5rem;
            text-align: center;
            text-decoration: none;
            color: inherit;
            transition: var(--transition);
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
            position: relative;
            overflow: visible;
            aspect-ratio: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            border: 1px solid rgba(0,0,0,0.08);
            z-index: 1;
        }

        .category-card::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, 
                rgba(76, 175, 80, 0.2),
                rgba(33, 150, 243, 0.2),
                rgba(156, 39, 176, 0.2),
                rgba(255, 152, 0, 0.2));
            opacity: 0;
            transition: opacity 0.3s ease;
            z-index: 2;
            border-radius: 16px;
        }

        .category-card::after {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, 
                var(--primary-color),
                var(--secondary-color));
            opacity: 0;
            transition: opacity 0.3s ease;
            z-index: 1;
            border-radius: 16px;
        }

        .category-card:hover {
            transform: translateY(-8px) scale(1.05);
            box-shadow: 0 8px 28px rgba(0, 0, 0, 0.15);
            color: var(--white);
            border-color: transparent;
        }

        .category-card:hover::before {
            opacity: 0.3;
        }

        .category-card:hover::after {
            opacity: 1;
        }

        .category-card:hover .category-icon {
            background: var(--white);
            color: var(--primary-color);
            transform: scale(1.1);
        }

        .category-card:hover .category-name,
        .category-card:hover .category-count {
            color: var(--white);
        }

        .category-icon {
            width: 80px;
            height: 50px;
            background: var(--primary-color);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 0.8rem;
            color: var(--white);
            font-size: 1.4rem;
            transition: var(--transition);
            position: relative;
            z-index: 3;
        }

        .category-name {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 0.4rem;
            transition: var(--transition);
            position: relative;
            z-index: 3;
        }

        .category-count {
            font-size: 0.9rem;
            color: var(--text-light);
            transition: var(--transition);
            position: relative;
            z-index: 3;
        }

        /* CTA Section */
        .cta-section {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            padding: 6rem 2rem;
            text-align: center;
            color: var(--white);
            position: relative;
            overflow: hidden;
        }

        .cta-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg width="100" height="100" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg"><circle cx="50" cy="50" r="40" fill="none" stroke="rgba(255,255,255,0.1)" stroke-width="2"/></svg>') repeat;
            opacity: 0.1;
            animation: rotate 60s linear infinite;
        }

        .cta-content {
            max-width: 800px;
            margin: 0 auto;
            position: relative;
            z-index: 1;
        }

        .cta-title {
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            text-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .cta-text {
            font-size: 1.2rem;
            margin-bottom: 2.5rem;
            opacity: 0.9;
            line-height: 1.6;
        }

        .cta-button {
            display: inline-flex;
            align-items: center;
            gap: 0.8rem;
            padding: 1.2rem 2.5rem;
            background: linear-gradient(135deg, var(--white), #f8f9fa);
            color: var(--primary-color);
            border-radius: 50px;
            font-weight: 600;
            font-size: 1.1rem;
            text-decoration: none;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .cta-button::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, 
                rgba(76, 175, 80, 0.1),
                rgba(76, 175, 80, 0));
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .cta-button:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-lg);
        }

        .cta-button:hover::before {
            opacity: 1;
        }

        /* View All Button */
        .view-all-container {
            text-align: center;
            margin-top: 3rem;
        }

        .view-all-button {
            display: inline-flex;
            align-items: center;
            gap: 0.8rem;
            padding: 1rem 2rem;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: var(--white);
            border-radius: 50px;
            font-weight: 500;
            text-decoration: none;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .view-all-button::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, 
                rgba(255, 255, 255, 0.2),
                rgba(255, 255, 255, 0));
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .view-all-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(76, 175, 80, 0.3);
        }

        .view-all-button:hover::before {
            opacity: 1;
        }

        /* Responsive Design */
        @media (max-width: 1200px) {
            .events-grid {
                gap: 1.5rem;
                padding: 0 1rem;
            }
        }

        @media (max-width: 992px) {
            .events-grid {
                grid-template-columns: repeat(3, 1fr);
                gap: 1rem;
            }

            .event-content {
                padding: 1.2rem;
            }

            .event-title {
                font-size: 1.2rem;
            }
        }

        @media (max-width: 768px) {
            .events-grid {
                grid-template-columns: repeat(3, 1fr);
                gap: 0.8rem;
            }

            .event-content {
                padding: 1rem;
            }

            .event-title {
                font-size: 1.1rem;
                margin-bottom: 0.5rem;
            }

            .event-date, .event-location {
                font-size: 0.9rem;
            }

            .event-price {
                font-size: 1.1rem;
            }

            .event-button {
                padding: 0.5rem 1rem;
                font-size: 0.9rem;
            }
        }

        @media (max-width: 576px) {
            .events-grid {
                grid-template-columns: repeat(3, 1fr);
                gap: 0.5rem;
            }

            .event-content {
                padding: 0.8rem;
            }

            .event-title {
                font-size: 0.9rem;
                margin-bottom: 0.3rem;
            }

            .event-date, .event-location {
                font-size: 0.8rem;
            }

            .event-price {
                font-size: 1rem;
            }

            .event-button {
                padding: 0.4rem 0.8rem;
                font-size: 0.8rem;
            }
        }


        /* Responsive Design for Categories */
        @media (max-width: 1200px) {
            .categories-grid {
                grid-template-columns: repeat(6, 1fr);
                gap: 0.8rem;
            }
        }

        @media (max-width: 992px) {
            .categories-grid {
                grid-template-columns: repeat(3, 1fr);
                gap: 0.8rem;
            }
        }

        @media (max-width: 576px) {
            .categories-grid {
                grid-template-columns: repeat(3, 1fr);
                gap: 0.5rem;
            }

            .category-card {
                padding: 0.8rem;
            }

            .category-icon {
                width: 60px;
                height: 40px;
                font-size: 1.2rem;
                margin-bottom: 0.5rem;
            }

            .category-name {
                font-size: 0.9rem;
            }

            .category-count {
                font-size: 0.8rem;
            }
        }


        .tickets-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
        }

        .ticket-card {
            background: var(--white);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 6px 24px rgba(0,0,0,0.1);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            isolation: isolate;
            border: 1px solid rgba(0, 0, 0, 0.05);
        }

        .ticket-card::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, 
                rgba(76, 175, 80, 0.1),
                rgba(33, 150, 243, 0.1),
                rgba(156, 39, 176, 0.1),
                rgba(255, 152, 0, 0.1));
            opacity: 0;
            transition: opacity 0.3s ease;
            z-index: 1;
            pointer-events: none;
        }

        .ticket-card:hover {
            transform: translateY(-8px) scale(1.01);
            box-shadow: 0 12px 36px rgba(0,0,0,0.18);
            border-color: rgba(76, 175, 80, 0.2);
        }

        .ticket-card:hover::before {
            opacity: 1;
        }

        .ticket-card:hover .ticket-image img {
            transform: scale(1.08);
            filter: brightness(1.05) contrast(1.1) saturate(1.15);
        }

        .countdown-badge {
            position: absolute;
            bottom: 1rem;
            left: 50%;
            transform: translateX(-50%);
            padding: 0.8rem 1.5rem;
            border-radius: 25px;
            font-size: 1rem;
            font-weight: 500;
            color: var(--white);
            background: linear-gradient(135deg, 
                rgba(0, 0, 0, 0.8),
                rgba(0, 0, 0, 0.6));
            backdrop-filter: blur(5px);
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
            transition: all 0.3s ease;
            z-index: 2;
        }

        .countdown-badge.urgent {
            background: linear-gradient(135deg, 
                rgba(220, 53, 69, 0.9),
                rgba(200, 35, 51, 0.9));
        }

        .countdown-badge.warning {
            background: linear-gradient(135deg, 
                rgba(255, 193, 7, 0.9),
                rgba(235, 173, 0, 0.9));
            color: #000;
        }

        .countdown-badge.normal {
            background: linear-gradient(135deg, 
                rgba(40, 167, 69, 0.9),
                rgba(30, 147, 49, 0.9));
        }

        .ticket-card:hover .countdown-badge {
            transform: translateX(-50%) translateY(-5px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.3);
        }

        .ticket-image {
            position: relative;
            height: 200px;
            overflow: hidden;
        }

        .ticket-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            image-rendering: -webkit-optimize-contrast;
            image-rendering: crisp-edges;
            image-rendering: high-quality;
            filter: brightness(1) contrast(1.05) saturate(1.1);
            -webkit-backface-visibility: hidden;
            backface-visibility: hidden;
        }

        .ticket-title {
            font-size: 1.2rem;
            color: var(--text-color);
            margin-bottom: 1rem;
            font-weight: 600;
        }

        .ticket-details {
            margin-bottom: 1rem;
        }

        .ticket-details p {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--text-light);
            margin-bottom: 0.5rem;
            font-size: 0.95rem;
        }

        .ticket-details i {
            color: var(--primary-color);
            width: 20px;
        }

        .ticket-weather {
            color: var(--secondary-color);
            font-weight: 500;
        }

        .ticket-weather i {
            color: var(--secondary-color);
        }

        @media (max-width: 768px) {
            .tickets-grid {
                grid-template-columns: 1fr;
            }

            .ticket-card {
                max-width: 400px;
                margin: 0 auto;
            }
        }

        .main-content {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 2rem;
            background: #ffffff;
        }

        /* Genel görsel iyileştirmeler */
        img {
            image-rendering: -webkit-optimize-contrast;
            image-rendering: crisp-edges;
            image-rendering: high-quality;
            -webkit-backface-visibility: hidden;
            backface-visibility: hidden;
        }

        /* Smooth scroll */
        html {
            scroll-behavior: smooth;
        }

        /* Daha iyi focus states */
        *:focus {
            outline: 2px solid var(--primary-color);
            outline-offset: 2px;
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 0 1rem;
            }
        }


        @keyframes float {
            0% {
                transform: translateY(0px);
            }
            50% {
                transform: translateY(-10px);
            }
            100% {
                transform: translateY(0px);
            }
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }


        @media (max-width: 768px) {
            .hero-section::after {
                display: none;
            }
        }

        @keyframes gradientBG {
            0% {
                background-position: 0% 50%;
            }
            50% {
                background-position: 100% 50%;
            }
            100% {
                background-position: 0% 50%;
            }
        }

        @keyframes rotate {
            from {
                transform: rotate(0deg);
            }
            to {
                transform: rotate(360deg);
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="main-content">
        <!-- Hava Durumu Widget -->
        <?php
        // Kullanıcının konumuna göre hava durumu (varsayılan: Istanbul)
        $default_city = "Istanbul";
        $current_weather = getWeatherByCity($default_city);
        ?>
        <section class="weather-widget-section" data-aos="fade-down">
            <div class="weather-widget">
                <div class="weather-main">
                    <div class="weather-icon-large">
                        <i class="fas <?php echo $current_weather['icon']; ?>"></i>
                    </div>
                    <div class="weather-info-main">
                        <div class="weather-city"><?php echo $current_weather['city']; ?></div>
                        <div class="weather-temp-large"><?php echo $current_weather['temperature']; ?>°C</div>
                        <div class="weather-desc-large"><?php echo $current_weather['description']; ?></div>
                    </div>
                </div>
                <div class="weather-details">
                    <div class="weather-detail-item">
                        <i class="fas fa-tint"></i>
                        <span>Nem</span>
                        <strong>%<?php echo $current_weather['humidity']; ?></strong>
                    </div>
                    <div class="weather-detail-item">
                        <i class="fas fa-wind"></i>
                        <span>Rüzgar</span>
                        <strong><?php echo $current_weather['wind_speed']; ?> km/h</strong>
                    </div>
                    <div class="weather-detail-item">
                        <i class="far fa-calendar"></i>
                        <span>Tarih</span>
                        <strong><?php echo date('d.m.Y'); ?></strong>
                    </div>
                </div>
            </div>
        </section>

        <section class="hero-section">
            <div class="hero-content" data-aos="fade-up">
                <h1 class="hero-title">
                    <i class="fas fa-hand-wave"></i>
                    <span>Hoş Geldin, <span style="color: #FFD700; text-shadow: 0 0 20px rgba(255,215,0,0.5);"><?php echo htmlspecialchars($user['name']); ?></span>!</span>
                </h1>
                <p class="hero-subtitle">
                    🎉 En güncel etkinlikleri keşfedin, biletinizi güvenle alın ve unutulmaz anılar biriktirin
                </p>
                <div class="hero-buttons">
                    <a href="profile.php#tickets" class="hero-button secondary">
                        <i class="fas fa-ticket-alt"></i>
                        Biletlerim
                    </a>
                    <a href="events.php" class="hero-button primary">
                        <i class="fas fa-calendar-alt"></i>
                        Etkinlikleri Keşfet
                    </a>
                </div>
            </div>
        </section>

        <?php if (!empty($tickets)): ?>
        <section class="my-tickets-section" data-aos="fade-up">
            <div class="tickets-grid">
                <?php foreach ($tickets as $ticket): ?>
                    <div class="ticket-card" data-aos="fade-up">
                        <div class="ticket-image">
                            <img src="<?php echo htmlspecialchars($ticket['image_url']); ?>" 
                                 alt="<?php echo htmlspecialchars($ticket['title']); ?>">
                            <div class="countdown-badge <?php 
                                echo $ticket['days_remaining'] <= 3 ? 'urgent' : 
                                    ($ticket['days_remaining'] <= 7 ? 'warning' : 'normal'); 
                            ?>">
                                <?php
                                if ($ticket['days_remaining'] == 0) {
                                    echo "Bugün!";
                                } elseif ($ticket['days_remaining'] == 1) {
                                    echo "Yarın!";
                                } else {
                                    echo $ticket['days_remaining'] . " gün kaldı";
                                }
                                ?>
                            </div>
                        </div>
                        <div class="ticket-content">
                            <h3 class="ticket-title"><?php echo htmlspecialchars($ticket['title']); ?></h3>
                            <div class="ticket-details">
                                <p><i class="fas fa-calendar"></i> <?php echo date('d.m.Y H:i', strtotime($ticket['event_date'])); ?></p>
                                <p><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($ticket['location']); ?></p>
                                <?php
                                // Bilet için hava durumu
                                $city = explode(',', $ticket['location'])[0];
                                $ticket_weather = getWeatherByCity(trim($city), $ticket['event_date']);
                                ?>
                                <p class="ticket-weather">
                                    <i class="fas <?php echo $ticket_weather['icon']; ?>"></i> 
                                    <?php echo $ticket_weather['description']; ?>, <?php echo $ticket_weather['temperature']; ?>°C
                                </p>
                                <p><i class="fas fa-tag"></i> <?php echo number_format($ticket['price'], 2, ',', '.'); ?> TL</p>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <!-- Öne Çıkan Etkinlikler -->
        <section class="featured-events" data-aos="fade-up">
            <div class="container">
                <div class="section-header">
                    <h2 class="section-title">Önerilen Etkinlikler</h2>
                    <p class="section-subtitle">
                        Sizin için özenle seçtiğimiz en popüler etkinlikler
                    </p>
                </div>

                <div class="events-grid">
                    <?php foreach ($featured_events as $event): ?>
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
                    <?php endforeach; ?>
                </div>

                <div class="view-all-container" data-aos="fade-up">
                    <a href="events.php" class="view-all-button">
                        <i class="fas fa-list"></i>
                        Tüm Etkinlikleri Gör
                    </a>
                </div>
            </div>
        </section>

        <section class="categories-section">
            <div class="container">
                <div class="section-header" data-aos="fade-up">
                    <h2 class="section-title">Etkinlik Kategorileri</h2>
                    <p class="section-subtitle">
                        İlgi alanınıza göre etkinlikleri keşfedin
                    </p>
                </div>

                <div class="categories-grid">
                    <?php foreach ($categories as $category): ?>
                        <a href="events.php?category=<?php echo $category['id']; ?>" class="category-card" data-aos="fade-up">
                            <div class="category-icon">
                                <?php
                                $icon = 'fa-music';
                                switch(strtolower($category['name'])) {
                                    case 'konser':
                                        $icon = 'fa-music';
                                        break;
                                    case 'festival':
                                        $icon = 'fa-glass-cheers';
                                        break;
                                    case 'sergi':
                                        $icon = 'fa-palette';
                                        break;
                                    case 'spor':
                                        $icon = 'fa-running';
                                        break;
                                    case 'stand-up':
                                        $icon = 'fa-laugh';
                                        break;
                                    case 'tiyatro':
                                        $icon = 'fa-theater-masks';
                                        break;
                                }
                                ?>
                                <i class="fas <?php echo $icon; ?>"></i>
                            </div>
                            <h3 class="category-name"><?php echo htmlspecialchars($category['name']); ?></h3>
                            <p class="category-count"><?php echo $category['event_count']; ?> Etkinlik</p>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <section class="cta-section">
            <div class="cta-content" data-aos="fade-up">
                <h2 class="cta-title">Etkinliklerinizi BeBi ile Yönetin</h2>
                <p class="cta-text">
                    Etkinlik düzenleyici misiniz? BeBi'nin güçlü altyapısı ile etkinliklerinizi kolayca yönetin,
                    bilet satışlarınızı artırın ve katılımcılarınızla etkileşimde kalın.
                </p>
                <a href="organizer.php" class="cta-button">
                    <i class="fas fa-rocket"></i>
                    Organizatör Olun
                </a>
            </div>
        </section>
    </div>

    <script src="https://unpkg.com/aos@next/dist/aos.js"></script>
    <script>
        // Initialize AOS
        AOS.init({
            duration: 800,
            once: true,
            offset: 100
        });

    </script>
</body>
</html> 