# BeBi - Etkinlik Yönetim Sistemi

Modern ve kullanıcı dostu bir etkinlik yönetim ve bilet satış platformu.

## 🚀 Özellikler

- **Kullanıcı Yönetimi**: Kayıt, giriş, profil yönetimi
- **Admin Paneli**: Etkinlik ve kullanıcı yönetimi
- **Etkinlik Yönetimi**: CRUD işlemleri, kategori filtreleme, arama
- **Bilet Sistemi**: Sepet, ödeme, bilet satın alma
- **Hava Durumu Entegrasyonu**: OpenWeatherMap API ile hava durumu gösterimi
- **Responsive Tasarım**: Mobil uyumlu modern arayüz
- **Modern UI/UX**: Glassmorphism efektleri, animasyonlar

## 🛠️ Teknolojiler

- **Backend**: PHP 7.4+, MySQL/MariaDB
- **Frontend**: HTML5, CSS3, JavaScript (Vanilla JS)
- **Kütüphaneler**: AOS (Animate On Scroll), Font Awesome
- **API**: OpenWeatherMap (Hava Durumu)
- **Güvenlik**: Password hashing, Prepared statements, Session yönetimi

## 📋 Kurulum

1. **Gereksinimler**:
   - XAMPP (Apache + MySQL)
   - PHP 7.4 veya üzeri
   - MySQL/MariaDB

2. **Veritabanı Kurulumu**:
   ```sql
   -- phpMyAdmin'de bebi_db veritabanını oluşturun
   -- sql/create_database.sql dosyasını çalıştırın
   ```

3. **Yapılandırma**:
   - `config/db.php.example` dosyasını `config/db.php` olarak kopyalayın
   - `config/db.php` dosyasında veritabanı bilgilerini güncelleyin
   - `config/weather.php` dosyasında OpenWeatherMap API key'inizi ekleyin (opsiyonel)

4. **Admin Kullanıcı**:
   - Email: `admin@bebi.com`
   - Şifre: `admin123`

## 📁 Proje Yapısı

```
WebProje/
├── admin/              # Admin paneli dosyaları
├── assets/             # CSS ve JavaScript dosyaları
├── config/             # Veritabanı ve yapılandırma
├── includes/           # Header, footer gibi ortak dosyalar
├── sql/                # SQL sorguları
├── uploads/            # Yüklenen resimler
└── *.php              # Ana sayfa dosyaları
```

## 🔐 Güvenlik

- SQL Injection koruması (Prepared Statements)
- XSS koruması (htmlspecialchars)
- Şifre hashleme (password_hash)
- Session tabanlı kimlik doğrulama

## 📝 Lisans

Bu proje eğitim amaçlı geliştirilmiştir.

## 👤 Geliştirici

[BİLAL DURSUNOĞLU]


