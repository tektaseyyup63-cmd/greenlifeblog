# GreenLife Studio ve Control yönetim mimarisi

## Mevcut temel

`/yonetim` rotaları `AdminController`, `AnalyticsController`, `AssistantController`, `CommunityController` ve `IntegrationController` arasında dağılmış durumda. Mevcut görünümler `admin/index`, `form`, `calendar`, `moderation`, `analytics`, `audit`, `integrations`; medya görünümü `community/media`. `MediaController` dosyası var ancak boş görünüyor ve aktif medya akışı `CommunityController` içinde. Bu belge mevcut menünün kapsamını genişletme önerisidir; ayrı admin API veya Policy mevcut değil.

## Menü ağacı

```text
GreenLife Control
├── Genel bakış
├── Yayın operasyonu
│   ├── Yayın kuyruğu
│   ├── Tüm içerikler
│   ├── Editör atamaları
│   ├── Takvim
│   ├── Seriler ve keşif rotaları
│   └── Kaynak doğrulama
├── GreenLife Studio
│   ├── Yazı oluştur / taslaklarım
│   ├── Medya kütüphanesi
│   ├── Revizyonlar
│   └── İçerik kalite kontrolü
├── Topluluk ve moderasyon
│   ├── Yorum kuyruğu
│   ├── Bildirilen içerik
│   ├── Katkı başvuruları
│   └── Puan/rozet görünümü
├── Büyüme ve kalite
│   ├── Analitik
│   ├── SEO merkezi
│   └── Arama/keşif raporu
├── Kullanıcılar
│   ├── Üyeler ve roller
│   ├── Yazar profilleri
│   └── Güvenlik olayları
└── Sistem
    ├── Entegrasyonlar ve teslimatlar
    ├── Audit günlüğü
    ├── Bakım pencereleri
    └── Sistem sağlığı
```

## Modül işlevleri ve veri kaynakları

- **Dashboard:** pending review, planlı yayın, moderasyon, son hata ve teslimat özetleri. Mevcut Post, Comment, AuditLog ve SecurityEvent’ten toplu sorguyla üretilecek; kişisel/role uygun kapsam uygulanacak.
- **Yayın kuyruğu:** status, submit time, assignee, due date, revision ve editor note. Yeni `editorial_assignments` önerisiyle bağlanır.
- **İçerik:** Post CRUD, revision restore, locale/SEO, source cards, series/route ilişkileri. Var olan AdminController akışları korunup action/service sınırları netleştirilir.
- **Medya:** `MediaAsset` listesi, yükleme, alt metin, kullanım yerleri ve güvenli silme. Yeni asset-management route’ları öneridir; mevcut upload/list ile karıştırılmamalı.
- **SEO:** title/description, canonical, redirect, sitemap uyarıları ve preview. SEO alanları mevcut değilse önce veri modeli gerekir.
- **Kullanıcı:** profil/rol/hesap durumu, güvenlik olayı ve audit. Kullanıcı yönetimi mevcut route listesinde görünmüyor.
- **Moderasyon:** Comment moderation status, reason, score; bulk actions; actor ve audit. İtiraz ve karar geçmişi sonraki kapsam olabilir.
- **Analitik:** ReadingEvent agregasyonları; ham kullanıcı verisi yerine rolün görebileceği özetler.
- **Entegrasyon:** `WebhookEndpoint`, push ayarları, başarısız teslimat geçmişi. Delivery attempt tablosu yeni öneridir.
- **Sistem:** bakım pencereleri ve queue/worker/scheduler sağlığı; sunucu altyapısı bilgisi yalnız güvenli, izinli metriklerle.

## Görünürlük ve sunucu güvenliği

Reader yönetim paneline erişmez. Author kendi taslakları, medyası ve istatistiğini görür; global kuyruk, kullanıcı, audit, sistem ve moderasyon verisi göremez. Editor yayın kuyruğu, moderasyon ve rol kapsamındaki analitiği görür; kullanıcı rolü ve sistem bakımı değiştiremez. Admin tüm modülleri yönetir. Her sayfa/işlem için route role gate + model policy + service state check uygulanır. Filtre parametreleriyle yetki sınırı aşılmamalı; export endpoint’leri ayrıca authorize edilmelidir.

## Ekran ve operasyon standartları

Liste ekranlarında sayfalama, arama, filtre ve boş/hata durumu; toplu işlemlerde seçilen kayıt özeti ve tek transaction/partial failure davranışı; editoryal işlemlerde audit ve kullanıcıya Türkçe sonuç mesajı bulunur. Büyük medya listesi ve analitik tüm kayıtları belleğe almamalı. Dış teslimat detayı redakte edilir ve secret gösterilmez.
