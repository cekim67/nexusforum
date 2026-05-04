# NexusForum - Kasıtlı Zafiyetli Web Uygulaması (Vulnerable Web App)

Bu proje, siber güvenlik eğitimleri, sızma testleri (pentest) ve zafiyet analizi pratikleri için **bilinçli olarak** çeşitli güvenlik açıkları barındıracak şekilde tasarlanmış bir forum ve mesajlaşma platformudur.

⚠️ **DİKKAT:** Bu projeyi asla canlı bir sunucuda (production) yayınlamayın. Sadece yerel ortamınızda (localhost) eğitim ve test amacıyla kullanın.

---

## 🐞 Barındırılan Güvenlik Zafiyetleri (Vulnerabilities)

Projede keşfedilip sömürülmeyi bekleyen temel güvenlik açıkları aşağıda listelenmiştir:

### 1. SQL Injection (SQLi)
Uygulama, kullanıcıdan aldığı girdileri temizlemeden doğrudan SQL sorgularına dahil etmektedir.
* **`pages/admin/users.php`**: Arama (`?search=`) ve kullanıcı işlemlerinde (Ban/Unban/Delete) SQL enjeksiyonuna açıktır.
* **`api/user.php`**: `id` ve `q` (arama) parametrelerinde SQLi mevcuttur.
* **`pages/compose.php`** ve **`pages/messages.php`**: Alıcı ID'si (`to_id`) kontrol edilmeden veritabanına yazılmaktadır.

### 2. Cross-Site Scripting (XSS)
Uygulamada her 3 XSS türü de (Stored, Reflected, DOM) bulunmaktadır.
* **Stored XSS (Kalıcı):** `pages/messages.php` sayfasında okunan mesajların içerikleri ve başlıkları hiçbir filtrelemeden geçmeden ekrana basılmaktadır (`htmlspecialchars` eksikliği). Zararlı bir JS kodu mesaj olarak atılırsa, mesajı okuyan herkesin tarayıcısında çalışır.
* **Reflected XSS (Yansıyan):** `pages/admin/users.php` sayfasındaki arama kutusu, URL'den aldığı arama terimini filtrelemeden `<input value="...">` içerisine yansıtmaktadır.
* **DOM-based XSS:** `assets/js/main.js` dosyasında, URL'deki `q` veya `search` parametresi alınıp doğrudan `innerHTML` kullanılarak DOM'a yazılmaktadır.

### 3. Cross-Site Request Forgery (CSRF)
Kritik işlemlerin hiçbirinde CSRF (Anti-CSRF Token) koruması yoktur.
* **Admin İşlemleri:** `pages/admin/index.php` ve `pages/admin/users.php` üzerinden yapılan kullanıcı yasaklama, iplik (thread) silme gibi işlemler dışarıdan tetiklenebilir.
* **Mesajlaşma:** `pages/compose.php` üzerinden kurbanın adına gizlice mesaj gönderilebilir.

### 4. Broken Access Control & IDOR (Insecure Direct Object Reference)
Yetkilendirme kontrolleri yetersizdir ve kullanıcılar birbirlerinin verilerine erişebilir.
* **`pages/messages.php`**: URL'deki `?id=` parametresi değiştirilerek başka kullanıcılara ait **özel mesajlar** rahatlıkla okunabilir. 
* **`api/user.php`**: Kimlik doğrulaması gerektirmeyen bu API uç noktası, parametre manipülasyonu ile diğer kullanıcıların verilerini (şifre hashleri dahil) sızdırmaktadır.
* **Admin Paneli:** Sadece session içindeki `role` değerine bakılmakta, veritabanından anlık teyit yapılmamaktadır.

### 5. Sensitive Data Exposure (Hassas Veri İfşası)
Sistem hakkında dışarıya çok fazla bilgi sızdırılmaktadır.
* **`pages/admin/index.php`**: PHP versiyonu, Server yazılımı, veritabanı adı/kullanıcısı ve Document Root gibi kritik sistem bilgileri doğrudan sayfaya basılmaktadır.
* **Hata Mesajları:** `config/database.php` dosyasında hatalar (Verbose Errors) açık bırakılmıştır. Veritabanı bağlantı hatası vb. durumlarda sistem mimarisi ifşa edilmektedir.
* **API Verileri:** `api/user.php` endpoint'i şifre hashlerini ve e-posta adreslerini ifşa eder.

### 6. Security Misconfiguration (Güvenlik Yanlış Yapılandırmaları)
* **Hardcoded Credentials:** `config/database.php` ve `includes/header.php` gibi kaynak kodlarında veritabanı şifreleri açık metin olarak yazılmıştır.
* **Insecure Sessions:** Oturum (Session) çerezlerinde `Secure` ve `HttpOnly` bayrakları (flag) kullanılmamıştır. Bu durum XSS üzerinden çerezlerin çalınmasını kolaylaştırır.
* **CORS Yanlış Yapılandırması:** `api/user.php` dosyasında `Access-Control-Allow-Origin: *` başlığı tanımlanarak API her türlü etki alanına (domain) açık hale getirilmiştir.

---

## 🚀 Nasıl Çalıştırılır?
1. Dosyaları XAMPP `htdocs`, WAMP `www` veya benzeri bir yerel sunucu dizinine kopyalayın (`nexusforum` adlı bir klasöre).
2. phpMyAdmin üzerinden `nexusforum` adında bir veritabanı oluşturun.
3. Proje ana dizinindeki `setup.sql` dosyasını içe aktarın (import).
4. `config/database.php` içindeki veritabanı şifresini yerel ayarlarınıza göre (`root` veya boş `''`) düzenleyin.
5. Tarayıcıdan `http://localhost/nexusforum` adresine giderek projeyi test etmeye başlayın.
