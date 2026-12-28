# GreenLife ürün özeti

## Ürün tanımı

GreenLife; bilim, uzay, teknoloji, doğa, yaşam, tarih, medeniyetler, kültür, sanat ve keşif konularını güvenilir kaynaklarla sunan dijital yayın ve topluluk platformudur. Ürün, bugünkü blog kabiliyetlerini koruyup yayıncılık, kişiselleştirme ve moderasyonu ölçülü biçimde geliştiren Laravel modüler monoliti olarak tasarlanır.

## Ürün ilkeleri

- Kaynak ve editoryal sorumluluk içerikten ayrılmaz; AI çıktısı yayın kararı vermez.
- Okuyucu tercihleri şeffaf ve değiştirilebilir olur. Anonim kullanıcıya da anlamlı keşif sunulur.
- Sunucu tarafı yetkilendirme, arayüzdeki görünürlükten bağımsızdır.
- Yeni modül mevcut yeteneği tekrar etmez; önce mevcut Post, PostRevision, PostReference, MediaAsset ve Community modelleri değerlendirilir.
- İlk sürümler mevcut Laravel, Blade, Vite ve ilişkisel veritabanı düzenini kullanır; trafik kanıtı olmadan mikroservis eklenmez.

## Altı ürün modülü

| Modül | Ürün sorumluluğu | Mevcut temel |
|---|---|---|
| **GreenLife Discover** | Keşif akışı, konu/kategori gezinmesi, arama, öneriler, rehber rotaları | `BlogController`, `DiscoveryExtrasController`; `Category`, `HistoricalEvent`, `ReadingEvent`, `Post` |
| **GreenLife Journal** | Makale ve diğer yayın türleri, seri, inceleme, röportaj, kaynaklandırılmış içerik | `Post`, `ArticleSeries`, `PostTranslation`, `PostReference`; `BlogController`, `IntegrationController` |
| **GreenLife Community** | Üyelik, yorum, takip, anket, katkı, koleksiyon | `User`, `Comment`, `Poll`, `CommunitySubmission`, `Badge`; `CommunityController` |
| **GreenLife Intelligence** | Yerel AI yardımcıları, içerik kalite sinyalleri, SEO ve akıllı arama | `AssistantController`, `LocalArticleAssistant`, `CommentModerationService`, `AnalyticsController`; gelişmiş arama/SEO merkezi henüz yok |
| **GreenLife Studio** | Yazı hazırlama, editör ataması, medya, kaynak, revizyon, yayın | `AdminController`, `MediaAsset`, `PostRevision`, `PostReference`; mevcut medya akışı temel upload/list düzeyinde |
| **GreenLife Control** | Yönetim, moderasyon, analitik, kullanıcı ve operasyon kontrolü | `AnalyticsController`, `AuditLogger`, `IntegrationController`, `EnsureRole`; kullanıcı yönetimi/operasyon görünümü eksik |

## Başarı ölçütleri

Ölçümler içerik kalitesi ve gizliliği gözeterek seçilir: yayından incelemeye geçen süre, kaynaklı yayın oranı, arama sonrası anlamlı tıklama, rehber tamamlama, okuyucu geri dönüşü, moderasyon karar süresi, teslimat başarı oranı ve kritik yetki ihlali testlerinin sıfır başarısızlığı. Ham sayfa görüntülenmesi tek başına başarı sayılmaz.

## Kapsam ve varsayımlar

**Doğrulanmış:** Laravel 13, PHP 8.4, Blade/Tailwind 4/Vite/vanilla JS, web rotaları ve belirtilen mevcut modeller/servisler vardır. Ayrı API rotası, Policy sınıfı ve scheduler işi görülmedi.

**Öneri:** Bu belge yeni ürün yönünü tanımlar; özelliklerin mevcut kodda tamamlandığı anlamına gelmez. Her yeni kabiliyet yol haritasındaki faz ve kabul kriteriyle ele alınmalıdır.
