<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth_check.php';

// Kategorileri getir
$categories_query = "SELECT * FROM event_categories ORDER BY name ASC";
$categories = $conn->query($categories_query)->fetch_all(MYSQLI_ASSOC);

// Etkinlik ID kontrolü
if (!isset($_GET['id'])) {
    header('Location: events.php');
    exit;
}

$event_id = mysqli_real_escape_string($conn, $_GET['id']);

// Etkinlik bilgilerini al
$query = "SELECT * FROM events WHERE id = '$event_id'";
$result = mysqli_query($conn, $query);

if (!$event = mysqli_fetch_assoc($result)) {
    header('Location: events.php');
    exit;
}

// Form gönderildiğinde
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $event_date = mysqli_real_escape_string($conn, $_POST['event_date']);
    $location = mysqli_real_escape_string($conn, $_POST['location']);
    $capacity = (int)$_POST['capacity'];
    $price = (float)$_POST['price'];
    $category_id = (int)$_POST['category_id'];
    
    // Mevcut kapasite kontrolü
    $query = "SELECT COUNT(*) as sold_count FROM tickets WHERE event_id = '$event_id' AND status = 'sold'";
    $result = mysqli_query($conn, $query);
    $sold_count = mysqli_fetch_assoc($result)['sold_count'];
    
    if ($capacity < $sold_count) {
        $error_message = "Yeni kapasite, satılmış bilet sayısından az olamaz.";
    } else {
        // Resim yükleme işlemi
        $image_url = $event['image_url']; // Mevcut resmi koru
        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
            $max_size = 5 * 1024 * 1024; // 5MB
            
            if (!in_array($_FILES['image']['type'], $allowed_types)) {
                $error_message = "Sadece JPEG, PNG ve GIF formatları desteklenmektedir.";
            } elseif ($_FILES['image']['size'] > $max_size) {
                $error_message = "Resim boyutu 5MB'dan büyük olamaz.";
            } else {
                $upload_dir = '../uploads/events/';
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                $new_filename = uniqid() . '.' . $file_extension;
                $upload_path = $upload_dir . $new_filename;
                
                if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                    // Eski resmi sil
                    if (!empty($event['image_url']) && file_exists('../' . $event['image_url'])) {
                        unlink('../' . $event['image_url']);
                    }
                    $image_url = 'uploads/events/' . $new_filename;
                } else {
                    $error_message = "Resim yüklenirken bir hata oluştu.";
                }
            }
        }
        
        if (!isset($error_message)) {
            $query = "UPDATE events SET 
                      title = '$title',
                      description = '$description',
                      event_date = '$event_date',
                      location = '$location',
                      capacity = $capacity,
                      price = $price,
                      image_url = '$image_url',
                      category_id = $category_id
                      WHERE id = '$event_id'";
            
            if (mysqli_query($conn, $query)) {
                $success_message = "Etkinlik başarıyla güncellendi.";
                // Güncel bilgileri al
                $query = "SELECT * FROM events WHERE id = '$event_id'";
                $result = mysqli_query($conn, $query);
                $event = mysqli_fetch_assoc($result);
            } else {
                $error_message = "Etkinlik güncellenirken bir hata oluştu.";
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
    <title>Etkinlik Düzenle - Admin Panel</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/aos@next/dist/aos.css" />
    <style>
        :root {
            --primary-color: #4CAF50;
            --primary-dark: #45a049;
            --danger-color: #dc3545;
            --danger-dark: #c82333;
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
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #eee;
        }

        .page-title {
            font-size: 1.8rem;
            font-weight: 600;
            color: var(--text-dark);
            margin: 0;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 500;
            text-decoration: none;
            cursor: pointer;
            transition: var(--transition);
        }

        .btn-primary {
            background: var(--primary-color);
            color: var(--white);
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: #e9ecef;
            color: var(--text-dark);
        }

        .btn-secondary:hover {
            background: #dee2e6;
            transform: translateY(-2px);
        }

        .card {
            background: var(--white);
            border-radius: 12px;
            box-shadow: var(--shadow-sm);
            overflow: hidden;
            margin-bottom: 2rem;
        }

        .card-body {
            padding: 2rem;
        }

        .form {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
        }

        .form-group label {
            font-weight: 500;
            color: var(--text-dark);
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            padding: 0.8rem;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 1rem;
            font-family: inherit;
            transition: var(--transition);
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: var(--primary-color);
            outline: none;
            box-shadow: 0 0 0 2px rgba(76, 175, 80, 0.1);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        .form-text {
            font-size: 0.875rem;
            color: var(--text-light);
            margin-top: 0.25rem;
        }

        .form-actions {
            display: flex;
            gap: 1rem;
            margin-top: 1rem;
        }

        .current-image {
            margin: 1rem 0;
            padding: 1rem;
            background: var(--bg-light);
            border-radius: 8px;
        }

        .current-image p {
            margin: 0 0 0.5rem 0;
            font-weight: 500;
            color: var(--text-dark);
        }

        .current-image img {
            border-radius: 4px;
            box-shadow: var(--shadow-sm);
        }

        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            animation: slideIn 0.3s ease;
        }

        @keyframes slideIn {
            from {
                transform: translateY(-10px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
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

        .alert i {
            font-size: 1.2rem;
        }

        @media (max-width: 768px) {
            .admin-container {
                padding: 1rem;
            }

            .page-header {
                flex-direction: column;
                gap: 1rem;
                align-items: flex-start;
            }

            .form-row {
                grid-template-columns: 1fr;
            }

            .form-actions {
                flex-direction: column;
            }

            .btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <div class="page-header">
            <h1 class="page-title">Etkinlik Düzenle</h1>
            <a href="events.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Etkinlik Listesine Dön
            </a>
        </div>

        <?php if (isset($success_message)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo $success_message; ?>
            </div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $error_message; ?>
            </div>
        <?php endif; ?>

        <div class="card" data-aos="fade-up">
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data" class="form" id="editEventForm">
                    <div class="form-group">
                        <label for="title">Etkinlik Adı *</label>
                        <input type="text" id="title" name="title" required 
                               value="<?php echo htmlspecialchars($event['title']); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="category_id">Kategori *</label>
                        <select id="category_id" name="category_id" required>
                            <option value="">Kategori Seçin</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>" 
                                        <?php echo ($event['category_id'] == $category['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Açıklama *</label>
                        <textarea id="description" name="description" rows="5" required><?php 
                            echo htmlspecialchars($event['description']); 
                        ?></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="event_date">Etkinlik Tarihi *</label>
                            <input type="datetime-local" id="event_date" name="event_date" required 
                                   value="<?php echo date('Y-m-d\TH:i', strtotime($event['event_date'])); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="location">Konum *</label>
                            <input type="text" id="location" name="location" required 
                                   value="<?php echo htmlspecialchars($event['location']); ?>">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="capacity">Kapasite *</label>
                            <input type="number" id="capacity" name="capacity" min="1" required 
                                   value="<?php echo $event['capacity']; ?>">
                            <?php
                            $query = "SELECT COUNT(*) as sold_count FROM tickets WHERE event_id = '$event_id' AND status = 'sold'";
                            $result = mysqli_query($conn, $query);
                            $sold_count = mysqli_fetch_assoc($result)['sold_count'];
                            ?>
                            <small class="form-text">Satılmış bilet sayısı: <?php echo $sold_count; ?></small>
                        </div>
                        
                        <div class="form-group">
                            <label for="price">Bilet Fiyatı (₺) *</label>
                            <input type="number" id="price" name="price" min="0" step="0.01" required 
                                   value="<?php echo $event['price']; ?>">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="image">Etkinlik Resmi</label>
                        <?php if (!empty($event['image_url'])): ?>
                        <div class="current-image">
                            <p>Mevcut Resim:</p>
                            <img src="../<?php echo htmlspecialchars($event['image_url']); ?>" alt="Etkinlik Resmi" style="max-width: 200px;">
                        </div>
                        <?php endif; ?>
                        <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/gif">
                        <small>Maksimum dosya boyutu: 5MB. İzin verilen formatlar: JPEG, PNG, GIF</small>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Değişiklikleri Kaydet
                        </button>
                        <a href="events.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> İptal
                        </a>
                    </div>
                </form>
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

        // Form validasyonu
        document.getElementById('editEventForm').addEventListener('submit', function(e) {
            const eventDate = new Date(document.getElementById('event_date').value);
            const now = new Date();
            const soldCount = <?php echo $sold_count; ?>;
            const newCapacity = parseInt(document.getElementById('capacity').value);
            
            if (eventDate <= now) {
                e.preventDefault();
                alert('Etkinlik tarihi şu anki tarihten sonra olmalıdır.');
            } else if (newCapacity < soldCount) {
                e.preventDefault();
                alert('Yeni kapasite, satılmış bilet sayısından az olamaz.');
            }
        });

        // Minimum tarih kontrolü
        const eventDateInput = document.getElementById('event_date');
        const now = new Date();
        const minDate = new Date(now.getTime() + 24 * 60 * 60 * 1000); // Yarın
        eventDateInput.min = minDate.toISOString().slice(0, 16);

        // Auto-hide alerts after 5 seconds
        document.querySelectorAll('.alert').forEach(alert => {
            setTimeout(() => {
                alert.style.opacity = '0';
                alert.style.transform = 'translateY(-10px)';
                setTimeout(() => alert.remove(), 300);
            }, 5000);
        });
    </script>
</body>
</html> 