// Kullanıcı onaylama işlemi
function approveUser(userId) {
    if (confirm('Bu kullanıcıyı onaylamak istediğinizden emin misiniz?')) {
        $.post('admin/approve_user.php', { user_id: userId }, function(response) {
            if (response.success) {
                location.reload();
            } else {
                alert('Bir hata oluştu: ' + response.message);
            }
        });
    }
}

// Kullanıcı reddetme işlemi
function rejectUser(userId) {
    if (confirm('Bu kullanıcıyı reddetmek istediğinizden emin misiniz?')) {
        $.post('admin/reject_user.php', { user_id: userId }, function(response) {
            if (response.success) {
                location.reload();
            } else {
                alert('Bir hata oluştu: ' + response.message);
            }
        });
    }
}

// Etkinlik silme işlemi
function deleteEvent(eventId) {
    if (confirm('Bu etkinliği silmek istediğinizden emin misiniz?')) {
        $.post('admin/delete_event.php', { event_id: eventId }, function(response) {
            if (response.success) {
                location.reload();
            } else {
                alert('Bir hata oluştu: ' + response.message);
            }
        });
    }
}

// Duyuru silme işlemi
function deleteAnnouncement(announcementId) {
    if (confirm('Bu duyuruyu silmek istediğinizden emin misiniz?')) {
        $.post('admin/delete_announcement.php', { announcement_id: announcementId }, function(response) {
            if (response.success) {
                location.reload();
            } else {
                alert('Bir hata oluştu: ' + response.message);
            }
        });
    }
}

// Form validasyonu
function validateForm(formId) {
    const form = document.getElementById(formId);
    if (!form) return true;

    let isValid = true;
    const requiredFields = form.querySelectorAll('[required]');

    requiredFields.forEach(field => {
        if (!field.value.trim()) {
            field.classList.add('error');
            isValid = false;
        } else {
            field.classList.remove('error');
        }
    });

    return isValid;
}

// Tarih formatı
function formatDate(dateString) {
    const options = { 
        year: 'numeric', 
        month: 'long', 
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    };
    return new Date(dateString).toLocaleDateString('tr-TR', options);
}

// Para formatı
function formatPrice(price) {
    return new Intl.NumberFormat('tr-TR', {
        style: 'currency',
        currency: 'TRY'
    }).format(price);
}

// Grafik oluşturma
function createChart(canvasId, type, data, options = {}) {
    const ctx = document.getElementById(canvasId).getContext('2d');
    return new Chart(ctx, {
        type: type,
        data: data,
        options: {
            responsive: true,
            maintainAspectRatio: false,
            ...options
        }
    });
}

// Sayfa yüklendiğinde
$(document).ready(function() {
    // Form submit işlemleri
    $('form').on('submit', function(e) {
        if (!validateForm(this.id)) {
            e.preventDefault();
            alert('Lütfen tüm gerekli alanları doldurun.');
        }
    });

    // Tarih alanları için datepicker
    $('input[type="date"]').each(function() {
        if (!this.value) {
            this.value = new Date().toISOString().split('T')[0];
        }
    });

    // Tooltip'leri etkinleştir
    $('[data-toggle="tooltip"]').tooltip();
}); 