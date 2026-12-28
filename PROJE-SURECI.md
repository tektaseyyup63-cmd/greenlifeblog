# GreenLife — Proje Süreci

## Konu ve site adı

**GreenLife**, Keşif ve Bilgi konulu Türkçe blogdur. Bilimsel Keşifler, Tarih, Psikoloji, İlginç Bilgiler, İnsan ve Evren, Uzay ve Gökyüzü, Okyanuslar ve Ormanlar kategorilerini içerir.

## Geliştirme adımları

1. Laravel iskeleti, PHP/Composer sürümleri ve mevcut route, model, migration, görünüm dosyaları incelendi. Başlangıç klasöründe blog alan modelleri, rol sistemi ve blog ekranları bulunmadı.
2. Laravel Boost kuruldu; model, ilişki, migration, controller ve rol middleware'i oluşturuldu.
3. Kullanıcı, kategori, yazı, yorum ve push aboneliği tabloları; örnek kullanıcı ve içerik verileri eklendi.
4. Türkçe kimlik doğrulama, rol denetimi, ziyaretçi blogu, arama, kategori filtreleri, yorumlar ve yönetim CRUD akışı kuruldu.
5. GreenLife için yeni bir görsel kimlik tasarlandı: orman yeşili, okyanus tonları ve bakır vurgulu açık tema; gri, gümüş ve sarı vurgulu koyu tema. Responsive stiller ve özel hata sayfaları eklendi.
6. Veritabanı seed işlemi, VAPID yapılandırması, yerel çalıştırma adımları ve örnek erişimler README'ye yazıldı.

## Hiyerarşi ve erişim

| Alan / sayfa | Erişim |
|---|---|
| Ana sayfa, kategori, arama, yazı ayrıntısı | Her ziyaretçi |
| Kayıt, giriş | Oturumu olmayan ziyaretçi |
| Yorum ekleme, push aboneliği | Giriş yapmış kullanıcı |
| Yönetim paneli, yazı oluşturma | Yönetici ve editör |
| Yazı düzenleme/silme | Yönetici tüm yazılarda; editör kendi yazısında |
| Bakım modu açma/kapama | Yönetici |
| Bakım ekranı sırasında siteyi görme | Yönetici; diğer ziyaretçiler bakım mesajı görür |

## Temel proje özellikleri ve mevcut uygulama

Ekli sınav yönergesi temel uygulamadaki özellikleri tek tek listelemiyor. GitHub'daki `blogornek11b` sayfasında Laravel uygulama klasörleri bulunuyor; görülebilen README Laravel'in varsayılan tanıtımı. Bu çalışma klasöründe başlangıçta yalnızca boş Laravel 13 iskeleti vardı. Bu nedenle temel projeden doğrulanamayan özel işlevler varmış gibi gösterilmedi. Bu uygulamada tamamlanan blog işlevleri:

- Kullanıcı tarafı: ana sayfa, kategoriler, yazı listesi/ayrıntısı, arama, kayıt, giriş/çıkış ve yorumlar.
- Yönetim tarafı: rol tabanlı erişim, yazı oluşturma/düzenleme/yayımlama/taslak/silme, temel gösterge kartları ve bakım modu.
- Web Push: kullanıcı aboneliğini kaydetme, service worker ile bildirimi gösterme ve yayımlanan yazı için abonelere sunucu bildirimi gönderme.
- Örnek seed kullanıcıları, kategoriler, yazılar ve yorumlar; Türkçe doğrulama; açık/koyu tema; responsive düzen; 404, 500 ve bakım ekranları.
- Ek okuma deneyimi: Türkçe karakterleri hesaba katan tahmini okuma süresi, bölüm tabanlı içindekiler, ilerleme çubuğu, yazı boyutu ayarı, dikkat dağıtmayan okuma modu, yer imleri, okuma geçmişi ve kaldığın konuma dönen bağlantı.
- Tarayıcı konuşma sentezi ile Türkçe ses öncelikli yazı dinleme; ses yoksa `tr-TR` dil etiketiyle güvenli tarayıcı yedeği. Yazdırma penceresinden PDF kaydı; X ve WhatsApp paylaşımı/bağlantı kopyalama ile veritabanında artan paylaşım sayacı.
- Keşif ve arama: yazarken canlı öneri, tıklanabilir etiket bulutu, yıl/ay arşivi, son yedi günde yayımlanan yazılardan trend listesi, okuma geçmişi kategorileri ve etiketlerine dayalı öneriler (geçmiş yoksa trend/yeni yazı yedeği) ve sayfalama yedeğini koruyan sonsuz kaydırma.

## Ek özellik havuzundan seçilenler

- **A1:** Tahmini okuma süresi.
- **A2:** Yazı içi içindekiler tablosu.
- **A3:** Okuma ilerleme çubuğu.
- **A4:** Karanlık mod / tema seçici.
- **A5:** Yazı tipi boyutu ayarı ve okuma modu.
- **A6:** Okuma listesi / yer imi.
- **A7:** Okuma geçmişi ve kaldığın yerden devam etme.
- **A8:** Tarayıcı SpeechSynthesis API ile yazıyı sesli dinleme.
- **A10:** Yazdırma görünümü ve PDF olarak kaydetme.
- **B53:** Sosyal paylaşım butonları ve paylaşım sayacı.
- **B12:** Yazarken canlı arama önerileri.
- **B13:** Tıklanabilir etiket bulutu.
- **B14:** Yıl/ay arşivi.
- **B15:** Son yedi günde yayımlanan yazıların trend listesi.
- **B16:** Okuma geçmişi/ilgi alanına göre öneriler ve güvenli varsayılan öneriler.
- **B17:** Sonsuz kaydırma; normal sayfalama JS yoksa veya istek hata verirse görünür.
- **H1 (özgün):** Keşif alanı odaklı kategori gezinmesi ve editoryal görsel dil.

Yer imi ve okuma geçmişi aynı tarayıcıdaki `localStorage` içinde saklanır. Paylaşım sayacı uygulama veritabanında tutulur.

Sınav savunmasında öğrencinin dosyaları ve Laravel route, middleware, migration, Eloquent ilişkileri ve Blade akışlarını kendi kodu üzerinden açıklaması gerekir.

## Son modül dalgası: hesap, güvenlik ve keşif

12. **Veri katmanı:** `2026_12_27_140000` migration'ı yazı dizileri, profil/2FA/hedef/tercih alanları, galeri pivot'u, geri bildirim, güvenlik olayları, webhook uçları, bakım pencereleri ve tarih olaylarını ekler. Seeder örnek çeviri, kaynak kartı, okuma olayları, anket, rozet, seri, takip ilişkisi, moderasyon kaydı ve tarih olaylarını tekrar çalıştırılabilir biçimde hazırlar.
13. **Okur deneyimi:** Yazı galerisinde lightbox, kategori/etiket puanlamalı benzer yazılar, seri gezinmesi, “Bugün tarihte”, RSS ve XML site haritası eklendi.
14. **Hesap:** Avatar, biyografi ve sosyal bağlantı düzenleme; bildirim tercihleri; günlük/haftalık okuma hedefi ve istatistik; JSON/CSV veri indirme (yerel okuma geçmişi/yer imleri dahil); parola doğrulamalı hesap silme tamamlandı.
15. **Hesap güvenliği:** TOTP iki aşamalı giriş, tek kullanımlık yedek kodlar, şifreli saklanan 2FA sırları, giriş/rate-limit olay günlüğü ve şüpheli giriş bildirimi eklendi.
16. **Yönetim ve entegrasyon:** HTTPS webhook yapılandırması, dışa aktarım için HMAC imza, özel ağ hedefi reddi; JSON/Markdown içe/dışa aktarım ve planlı bakım penceresi/özel 503 görünümü eklendi.
17. **Belgeler ve SQL:** WAMP/MariaDB sema ve seed verileri kok `greenlife.sql` ile `database/greenlife.sql` dosyalarinda bulunur.

Onceki dogrulama notu: Bu kontrol, son WAMP/MySQL guncellemesinden once yapilmisti.

## Yönergeye göre tamamlanan küçük özellikler

- **A11y / okuma:** Yazı gövdesindeki Markdown fenced code blokları temiz koyu bir kutuda gösterilir; kopyalama düğmesi Clipboard API ve güvenli textarea fallback kullanır. Kod HTML olarak çalıştırılmaz, Blade ile escape edilir.
- **Gizlilik:** Tüm sayfalarda Türkçe çerez/depolama tercih bandı, gerekli/analiz/pazarlama tercihi ve `/gizlilik` bilgilendirme sayfası vardır. Tercih tarayıcı `localStorage` alanında saklanır; şu an analiz veya pazarlama izleyicisi yüklenmez. Sayfadaki hukuki metin örnektir ve işletme bilgileri yayın öncesi tamamlanmalıdır.
- **Bülten:** Ana sayfa e-posta aboneliği, 24 saat geçerli e-posta doğrulaması, doğrulanmış/bekleyen/ayrılmış durumları ve tek kullanımlı doğrulama akışı vardır. Yerel `MAIL_MAILER=log` ayarında doğrulama bağlantısı Laravel loguna yazılır. Yönetici/editör `/yonetim/bulten` ekranında aboneleri listeler.
- **PWA:** `public/manifest.webmanifest`, `public/icon.svg`, `public/offline.html` ve `public/sw.js` temel kurulum/çevrimdışı fallback sağlar. Kişisel hesap ve yönetim sayfaları cache edilmez; önceki Web Push handler'ı korunmuştur.

## Kurulum ve teslim notları

Geliştirme veritabanını temiz baştan kurmak için `php artisan migrate:fresh --seed` kullanılır; komut bütün mevcut kayıtları siler. Var olan yerel veriyi koruyan yükseltme `php artisan migrate --seed` komutudur. Görseller için kurulumdan sonra `php artisan storage:link` çalıştırılmalı ve `/storage/...` medya adresi tarayıcıda kontrol edilmelidir. Yeni bülten tablosu dahil seed sonrası SQL dışa aktarımı hem kök `greenlife.sql` hem `database/greenlife.sql` dosyasına yapılır.

## Bu aşamada çalışılan dosyalar

| Katman | Dosyalar |
|---|---|
| Route | `routes/web.php` — gizlilik, bülten, doğrulama/iptal ve yetkili liste ekranı |
| Controller / model / mail | `app/Http/Controllers/NewsletterController.php`, `app/Models/NewsletterSubscription.php`, `app/Mail/ConfirmNewsletterSubscription.php` |
| Migration | `database/migrations/2026_12_27_150000_create_newsletter_subscriptions_table.php` |
| View | `resources/views/blog/show.blade.php`, `resources/views/blog/home.blade.php`, `resources/views/layouts/app.blade.php`, `resources/views/newsletter/*`, `resources/views/emails/newsletter-confirmation.blade.php`, `resources/views/admin/newsletter.blade.php`, `resources/views/legal/privacy.blade.php` |
| JS / CSS | `resources/js/app.js`, `resources/css/enhancements.css` ve Vite giriş listesi |
| PWA varlıkları | `public/manifest.webmanifest`, `public/offline.html`, `public/icon.svg`, `public/sw.js` |
| Test / doküman | `tests/Feature/NewsletterAndPrivacyTest.php`, `README.md`, `PROJE-SURECI.md` |

Teslim klasörü `eyyuptektas422greenlife` adıyla paketlenmeli; `vendor` ve `node_modules` teslim arşivine konmamalıdır. Bunlar alıcı ortamda Composer/npm kurulumuyla üretilir.

## Referans proje uyumluluğu ve son sağlamlaştırma

- Parola sıfırlama: Türkçe bildirim, süreli token ve hesap var/yok bilgisini açığa çıkarmayan yanıt eklendi.
- İletişim: Hakkımızda/İletişim sayfaları, form kaydı ve yönetici/editör yanıt ekranı eklendi.
- Yazı kategorileri/SEO: mevcut `category_id` birincil kategori olarak korundu; çoklu kategori pivot'u eski kayıtlarla dolduruldu. Ana kategori üzerinden oluşturulan eski yazılar da keşif sayfasında görünmeye devam ediyor. Yazı formuna SEO başlığı ve açıklaması eklendi.
- Yorum akışları: yanıtlar, düzenleme/silme, beğeni/beğenmeme, bildirme, GIF, sabitleme ve en iyi yanıt; yönetimde görünürlük ve bildirim kuyruğu akışları bağlandı.
- Yönetim: hedef kitleli ve zamanlanmış duyuru oluşturma/düzenleme/silme, site ayarları ve hata kayıtları route/view/model/controller katmanlarına bağlandı. Zamanı gelen duyurular için `announcements:send-scheduled-push` komutu her dakika zamanlanır.
- API: `routes/api.php` içinde korumalı `/api/user`; hesap ayarlarından süreli kişisel anahtar üretme/iptal; veritabanında yalnızca SHA-256 token özeti saklanır.

İlgili dosyalar: `routes/web.php`, `routes/api.php`, `routes/console.php`, `bootstrap/app.php`; `AuthController`, `BlogController`, `ContactController`, `InteractionController`, `SiteAnnouncementController`, `SiteSettingsController`, `ExceptionLogController`, `AccountController`; `Post`, `Category`, `Comment`, `ApiToken`, `SiteAnnouncement`, `SiteSetting`, `ExceptionLog`; parity migration ve `ReferenceParityClosureTest.php`. Arayüz dosyaları `resources/views/auth`, `resources/views/blog`, `resources/views/admin`, `resources/views/account` altındadır.

Son WAMP/MySQL dogrulamasi: migration/seed, 33 test ve 155 assertion, Vite derlemesi ve Pint basarili. SQL dosyalari MariaDB/MySQL bicimindedir.

## WAMPServer / phpMyAdmin verisi

Uygulamanın `.env` bağlantısı WAMP'taki `greenlife` veritabanına ayarlıdır. Migration'lar WAMP MySQL'de InnoDB kullanır; push endpoint uzunluğu hash alanı ile güvenli biçimde indekslenir. `php artisan migrate:fresh --seed` bu veritabanını temizleyip hazırlar; mevcut tabloları/ kayıtları korumak için `php artisan migrate --seed` kullanın.

Doğrulanan veri: 100 doğrulanmış okuyucu, 100 doğrulanmış yazar, 100 yayımlanmış yazı ve 2.000 yorum kaydı (her yazıda 12 ana yorum + 8 yanıt). Yönetici/editör ve örnek yazı çevirisi, kaynak kartı, seri, anket, rozet, okuma geçmişi de seed kapsamındadır. Örnek kullanıcı profilleri test amaçlı kurgudur.

`greenlife.sql` ve `database/greenlife.sql` WAMP MariaDB/MySQL tam dökümüdür. Döküm phpMyAdmin'de seçili veritabanı için tabloları düşürüp yeniden oluşturur. İçe aktarmadan önce `greenlife` veritabanını seçin; iki dosya aynı içeriktedir.
