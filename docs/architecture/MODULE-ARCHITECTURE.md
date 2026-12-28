# GreenLife modül mimarisi

## Mimari karar

GreenLife tek Laravel uygulaması ve tek dağıtım birimi olarak modüler monolit kalır. Ürün modülleri ilk aşamada `app/` altında ayrı namespace klasörlerine taşınmak zorunda değildir. Sınır; route grubu, controller/action, domain service, event ve test ile belirginleştirilir. Taşıma ancak mevcut yapı büyüyüp ekip/bağımlılık sınırları bunu gerektirirse yapılır.

## Modül sınırları ve mevcut kaynaklar

| Modül | Mevcut kaynaklar | Korunacak | Genişletilecek | Yeni ihtiyaç |
|---|---|---|---|---|
| Discover | `BlogController`, `DiscoveryExtrasController`; `Category`, `ReadingEvent`, `HistoricalEvent` | Kategori, arama, arşiv, trend, RSS/sitemap ve fallback öneriler | Filtreli arama, öneri sıralaması, rehber navigasyonu | Keşif rotası modeli/tabloları; ancak seri ile gereksinim farkı doğrulanınca |
| Journal | `Post`, `ArticleSeries`, `PostTranslation`, `PostReference`, `PostRevision` | Mevcut yazı, seri, çeviri, kaynak ve revizyon verisi | İçerik türü, editoryal metaveri, kaynak güven durumu | Blok belge depolama ve kaynak doğrulama alanları; seçilecek veri modeli CONTENT-MODEL’de |
| Community | `CommunityController`; `Comment`, `Poll`, `CommunitySubmission`, `Badge`, `PointEvent`, `User` | Yorum, takip, anket, katkı, puan/rozet | Hesap senkronize koleksiyonlar, bildirim tercihleri ve gizlilik | `collections`, `collection_items` önerisi; mevcut tablolar arasında karşılığı yok |
| Intelligence | `AssistantController`, `LocalArticleAssistant`, `CommentModerationService`, `AnalyticsController` | Yerel fallback, moderation ve audit yaklaşımı | Özet/etiket önerisi için kalite/izlenebilirlik, SEO alanları, arama adaptörü | AI sağlayıcı arayüzü yalnız ihtiyaç/anahtar varsa; öneri/açıklama sonuçları yayıma otomatik yazılmaz |
| Studio | `AdminController`, `CommunityController` medya eylemleri; `MediaAsset`, `PostRevision`, `PostReference` | Taslak, preview, review, revision, upload | Editör ataması, içerik kalite kontrol listesi, medya yaşam döngüsü | `editorial_assignments`; içerik blok modeli; media usage ilişkisi değerlendirmesi |
| Control | `AnalyticsController`, `IntegrationController`, `AuditLogger`; `AuditLog`, `SecurityEvent`, `WebhookEndpoint`, `MaintenanceWindow` | Audit, role gate, temel analitik/entegrasyon | Kullanıcı yönetimi, operasyon ve teslimat durumları | `delivery_attempts` veya genel outbox/attempt modeli; tablo tasarımı yol haritası öncesi netleşmeli |

## İstek ve veri akışı

Blade sayfaları web rotalarından controller/action katmanına gelir. Controller HTTP doğrulama ve yanıtı yönetir; iş kuralı birden fazla akışta kullanılacaksa domain service’e taşınır. Eloquent modelleri kalıcı veri ve ilişkileri temsil eder. Şablonlarda sorgu çalıştırılmaz. Harici HTTP, webhook ve push gibi yan etkiler önce kuyruğa alınabilir işlere ayrılır.

Önerilen akış: **HTTP doğrulama → Policy/Gate → uygulama action/service → model/veritabanı → domain event → listener/job → bildirim/entegrasyon**. Basit CRUD için gereksiz repository katmanı eklenmez; repository ancak birden çok depolama kaynağı veya somut sorgu sınırı doğarsa kullanılır.

## Bağımlılıklar ve yinelenme riskleri

- Journal, Studio’dan yayın durumunu; Discover’dan listeleme/arama sunumunu kullanır. Discover, içerik yazma yetkisi edinmez.
- Intelligence, Journal içeriğini analiz edebilir; içerik kaydetme/yayınlama yetkisi Studio kurallarından geçer.
- Community, Journal’a yorum/takip/collection ilişkisi kurar; Post sahipliği modelini çoğaltmaz.
- Control, tüm modüllerin güvenlik ve operasyon görünümüdür; ikinci bir rol sistemi veya ayrı audit tablosu yaratmaz.
- `ArticleSeries` ile önerilen `discovery_routes` aynı kavram değildir: seri editoryal yayın sırasıdır; rota adım adım öğrenme/etkileşim akışıdır.
- `PostReference` kaynak kartlarının çekirdeğidir. Ayrı `citations` tablosu ancak kaynakların yazılar arasında normalize edilmesi ve ayrı doğrulama geçmişi gereksinimi kanıtlanırsa düşünülür.

## Events, jobs ve modül sözleşmeleri

Önerilen event adları: `PostSubmittedForReview`, `PostApproved`, `PostPublished`, `CommentFlagged`, `WebhookDeliveryRequested`. İlk event/listener adları öneridir, mevcut sınıf oldukları iddia edilmez. Domain event iş kuralı sonucunu ifade eder; listener bildirim, cache invalidation veya job dispatch yapar. Kullanıcıya yanıt süresini etkilememesi gereken dış teslimatlar queue worker ile yürütülür.

## Varsayımlar

Mevcut `app/Services` düz yapısı korunacak başlangıçtır. `routes/web.php` dışında `routes/api.php` ve uygulama job/scheduler kayıtları bu incelemede bulunmadı. API gerekiyorsa ayrı ürün gereksinimi ve auth stratejisiyle sonradan tasarlanır.
