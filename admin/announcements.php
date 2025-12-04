<?php
require_once 'includes/header.php';

// Duyuru listesini al
$query = "SELECT * FROM announcements ORDER BY created_at DESC";
$announcements = mysqli_query($conn, $query);

// Duyuru silme işlemi
if (isset($_POST['delete_announcement'])) {
    $announcement_id = mysqli_real_escape_string($conn, $_POST['announcement_id']);
    $query = "DELETE FROM announcements WHERE id = '$announcement_id'";
    if (mysqli_query($conn, $query)) {
        $success_message = "Duyuru başarıyla silindi.";
    } else {
        $error_message = "Duyuru silinirken bir hata oluştu.";
    }
}

// Duyuru ekleme/düzenleme işlemi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_announcement'])) {
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $content = mysqli_real_escape_string($conn, $_POST['content']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    if (isset($_POST['announcement_id'])) {
        // Duyuru güncelleme
        $announcement_id = mysqli_real_escape_string($conn, $_POST['announcement_id']);
        $query = "UPDATE announcements SET 
                  title = '$title',
                  content = '$content',
                  is_active = $is_active,
                  updated_at = NOW()
                  WHERE id = '$announcement_id'";
    } else {
        // Yeni duyuru ekleme
        $query = "INSERT INTO announcements (title, content, is_active, created_at, updated_at) 
                  VALUES ('$title', '$content', $is_active, NOW(), NOW())";
    }
    
    if (mysqli_query($conn, $query)) {
        $success_message = isset($_POST['announcement_id']) ? 
            "Duyuru başarıyla güncellendi." : 
            "Duyuru başarıyla eklendi.";
        header('Location: announcements.php');
        exit;
    } else {
        $error_message = "Duyuru kaydedilirken bir hata oluştu.";
    }
}

// Düzenlenecek duyuruyu al
$edit_announcement = null;
if (isset($_GET['edit'])) {
    $announcement_id = mysqli_real_escape_string($conn, $_GET['edit']);
    $query = "SELECT * FROM announcements WHERE id = '$announcement_id'";
    $result = mysqli_query($conn, $query);
    $edit_announcement = mysqli_fetch_assoc($result);
}
?>

<div class="content-header">
    <h1>Duyuru Yönetimi</h1>
    <?php if (!$edit_announcement): ?>
    <button type="button" class="btn btn-primary" onclick="showAnnouncementForm()">
        <i class="fas fa-plus"></i> Yeni Duyuru Ekle
    </button>
    <?php endif; ?>
</div>

<?php if (isset($success_message)): ?>
<div class="alert alert-success">
    <?php echo $success_message; ?>
</div>
<?php endif; ?>

<?php if (isset($error_message)): ?>
<div class="alert alert-error">
    <?php echo $error_message; ?>
</div>
<?php endif; ?>

<div class="content-body">
    <?php if ($edit_announcement): ?>
    <!-- Duyuru Düzenleme Formu -->
    <div class="card">
        <div class="card-header">
            <h2>Duyuru Düzenle</h2>
        </div>
        <div class="card-body">
            <form method="POST" class="form" id="announcementForm">
                <input type="hidden" name="announcement_id" value="<?php echo $edit_announcement['id']; ?>">
                
                <div class="form-group">
                    <label for="title">Başlık *</label>
                    <input type="text" id="title" name="title" required 
                           value="<?php echo htmlspecialchars($edit_announcement['title']); ?>">
                </div>
                
                <div class="form-group">
                    <label for="content">İçerik *</label>
                    <textarea id="content" name="content" rows="5" required><?php 
                        echo htmlspecialchars($edit_announcement['content']); 
                    ?></textarea>
                </div>
                
                <div class="form-group">
                    <label class="checkbox-label">
                        <input type="checkbox" name="is_active" <?php echo $edit_announcement['is_active'] ? 'checked' : ''; ?>>
                        Aktif
                    </label>
                </div>
                
                <div class="form-actions">
                    <button type="submit" name="save_announcement" class="btn btn-primary">
                        <i class="fas fa-save"></i> Değişiklikleri Kaydet
                    </button>
                    <a href="announcements.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> İptal
                    </a>
                </div>
            </form>
        </div>
    </div>
    <?php else: ?>
    <!-- Duyuru Listesi -->
    <div class="card">
        <div class="card-header">
            <h2>Duyuru Listesi</h2>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Başlık</th>
                            <th>İçerik</th>
                            <th>Oluşturulma Tarihi</th>
                            <th>Son Güncelleme</th>
                            <th>Durum</th>
                            <th>İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($announcement = mysqli_fetch_assoc($announcements)): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($announcement['title']); ?></td>
                            <td><?php echo nl2br(htmlspecialchars(substr($announcement['content'], 0, 100) . '...')); ?></td>
                            <td><?php echo date('d.m.Y H:i', strtotime($announcement['created_at'])); ?></td>
                            <td><?php echo date('d.m.Y H:i', strtotime($announcement['updated_at'])); ?></td>
                            <td>
                                <span class="status-badge <?php echo $announcement['is_active'] ? 'active' : 'inactive'; ?>">
                                    <?php echo $announcement['is_active'] ? 'Aktif' : 'Pasif'; ?>
                                </span>
                            </td>
                            <td class="actions">
                                <a href="?edit=<?php echo $announcement['id']; ?>" class="btn btn-info">
                                    <i class="fas fa-edit"></i> Düzenle
                                </a>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="announcement_id" value="<?php echo $announcement['id']; ?>">
                                    <button type="submit" name="delete_announcement" class="btn btn-danger" 
                                            onclick="return confirm('Bu duyuruyu silmek istediğinizden emin misiniz?')">
                                        <i class="fas fa-trash"></i> Sil
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Yeni Duyuru Formu (Modal) -->
    <div id="announcementModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2>Yeni Duyuru Ekle</h2>
            <form method="POST" class="form" id="newAnnouncementForm">
                <div class="form-group">
                    <label for="new_title">Başlık *</label>
                    <input type="text" id="new_title" name="title" required>
                </div>
                
                <div class="form-group">
                    <label for="new_content">İçerik *</label>
                    <textarea id="new_content" name="content" rows="5" required></textarea>
                </div>
                
                <div class="form-group">
                    <label class="checkbox-label">
                        <input type="checkbox" name="is_active" checked>
                        Aktif
                    </label>
                </div>
                
                <div class="form-actions">
                    <button type="submit" name="save_announcement" class="btn btn-primary">
                        <i class="fas fa-save"></i> Duyuruyu Kaydet
                    </button>
                    <button type="button" class="btn btn-secondary" onclick="hideAnnouncementForm()">
                        <i class="fas fa-times"></i> İptal
                    </button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
function showAnnouncementForm() {
    document.getElementById('announcementModal').style.display = 'block';
}

function hideAnnouncementForm() {
    document.getElementById('announcementModal').style.display = 'none';
}

// Modal kapatma
document.querySelector('.close').onclick = hideAnnouncementForm;

window.onclick = function(e) {
    if (e.target == document.getElementById('announcementModal')) {
        hideAnnouncementForm();
    }
}
</script>

<?php require_once 'includes/footer.php'; ?> 