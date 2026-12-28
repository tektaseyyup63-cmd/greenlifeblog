# GreenLife geliştirme yol haritası

Fazlar bağımlılık sırasına göredir. Uygulamaya geçmeden önce kapsam ve işletim ortamı onaylanmalıdır. Her fazda migration gerektiğinde hem SQLite hem hedef MySQL sürümünde test edilir.

## Faz 0 — güvenlik ve mevcut davranış tabanı

- **Hedef:** Yetki ve veri güvenliği risklerini kapatmak, mevcut iş akışını ölçülebilir hale getirmek.
- **Sistemler:** Auth/OAuth, push, export, middleware, controllers, tests.
- **Ön koşul:** Mevcut route/model envanteri; test DB ve hedef deployment tanımı.
- **Migration:** Muhtemel indeks/retention metadata’sı; önce query plan.
- **Testler:** Policy/IDOR, webhook/push URL, CSV formula, OAuth email trust, upload, 2FA, regression.
- **Bitti ölçütü:** Reader/author/editor/admin yetki matrisi tüm kritik endpointlerde testli; riskli outbound target reddediliyor; export güvenli.
- **Risk:** Mevcut dış entegrasyon beklentileri kontrolü etkileyebilir.

## Faz 1 — performans ve çalışma güvenilirliği

- **Hedef:** Büyük veri altında arama/liste/analitik/olay akışını sürdürülebilir yapmak.
- **Sistemler:** BlogController, AnalyticsController, ReadingEvent, search, cache, jobs.
- **Ön koşul:** Slow query ölçümü ve gerçek DB motoru.
- **Migration:** Sorgu temelli indeksler; gerekiyorsa aggregate/retention tabloları.
- **Testler:** Query count, pagination, concurrent jobs, migration matrix, cache invalidation.
- **Bitti ölçütü:** Arşiv/analitik sınırlı sorgularla çalışıyor; liste endpointleri paginate; ölçülebilir performans bütçesi belirlenmiş.
- **Risk:** SQLite test davranışı MySQL query planını temsil etmez.

## Faz 2 — yayın iş akışı ve operasyon

- **Hedef:** Planlı yayın, editör ataması ve dış teslimatı güvenilir kılmak.
- **Sistemler:** AdminController, Post, queue/scheduler, webhook/push, AuditLog.
- **Ön koşul:** Queue worker/scheduler prod’da nasıl çalıştırılacağı belli.
- **Migration:** `editorial_assignments`; delivery attempts tasarım kararı; mevcut `posts.scheduled_for` tekrar kullanılır.
- **Testler:** Due-time, retry, idempotency, duplicate delivery, policy, audit.
- **Bitti ölçütü:** Her planlı yazı bir kez yayımlanıyor; başarısız teslimat görünür ve retry güvenli.
- **Risk:** Worker kapalı kalması ve dış servis rate limitleri.

## Faz 3 — Studio içerik modeli

- **Hedef:** Blok tabanlı editör ve kaynak doğrulama.
- **Sistemler:** Post, PostRevision, PostReference, MediaAsset, Blade render.
- **Ön koşul:** JSON şeması, desteklenen blok listesi ve eski içerik fallback politikası.
- **Migration:** `content_document`/schema version, PostReference metadata; media metadata ihtiyaçları.
- **Testler:** Schema validation, escaping/XSS, revision restore, media ownership, render snapshots.
- **Bitti ölçütü:** Eski yazılar kırılmadan görüntüleniyor; her blok güvenli render ve geri alınabilir revision üretiyor.
- **Risk:** Rich text HTML ve embed saldırı yüzeyi.

## Faz 4 — topluluk koleksiyonları ve keşif rotaları

- **Hedef:** Kalıcı okuma listesi ve öğrenme akışı.
- **Sistemler:** User/Post, Community, Discover, account export/deletion.
- **Ön koşul:** Gizlilik, public/private koleksiyon davranışı ve içerik sahibi kuralları.
- **Migration:** `collections`, `collection_items`; ürün doğrulanırsa `discovery_routes`, `discovery_route_steps`, sonra progress.
- **Testler:** Ownership, visibility, account deletion/export, ordering, route progress, anonymous fallback.
- **Bitti ölçütü:** Kullanıcı cihazlar arasında koleksiyonunu görür ve verisini dışa aktarabilir; rota ilerlemesi tutarlı.
- **Risk:** Silinen yazıların koleksiyonda nasıl gösterileceği.

## Faz 5 — arama, SEO ve editoryal kalite

- **Hedef:** Aranabilir, indekslenebilir ve kaynak güveni görünür yayın.
- **Sistemler:** Blog/search, PostTranslation, routes, metadata, references.
- **Ön koşul:** Trafik ve veri hacmi; harici search provider kararı.
- **Migration:** Locale SEO alanları, redirect tablosu veya arama indeks verisi gerekebilir.
- **Testler:** Locale slug uniqueness, canonical, sitemap parçalama, relevance, noindex taslak, keyboard access.
- **Bitti ölçütü:** Filtreli arama hızlı; her yayın locale SEO kuralına uyuyor; sitemap ölçeklenebilir.
- **Risk:** Arama servisi işletim maliyeti ve indeks senkronizasyonu.

## Faz 6 — Intelligence ve derin analitik

- **Hedef:** AI destekli araçları güvenli şekilde zenginleştirmek, kaliteyi ölçmek.
- **Sistemler:** LocalArticleAssistant, Analytics, Search, audit.
- **Ön koşul:** Veri gizliliği, sağlayıcı sözleşmesi, maliyet sınırı ve editör onay akışı.
- **Migration:** AI run metadata (provider/model/version/redacted inputs/actor/outcome) gerekirse; prompt/secret saklanmaz.
- **Testler:** Provider fake, timeout, refusal/fallback, output validation, cost limit, privacy.
- **Bitti ölçütü:** Her AI çıktısı öneri olarak kalır; kaynak ve onay sorumluluğu insanda; kalite/başarısızlık ölçülebilir.
- **Risk:** Yanlış bilgi, veri dışarı aktarımı ve sağlayıcı değişikliği.

## Ortak teknik standartlar

- **Laravel modüler monolit:** Şimdilik tek deploy; modül sınırlarını kod sahipliği ve testle kurun.
- **Service/repository:** Domain kuralı gerçekten tekrar kullanılıyor veya karmaşıksa service/action. Eloquent zaten abstraction olduğundan genel repository katmanı eklemeyin.
- **Events/listeners:** Domain olayından yan etkileri ayırın; listener idempotent olsun.
- **Queue/scheduler:** Dış HTTP ve planlı publish queued/scheduled; retry/backoff, overlap lock, failed job alarmı ve operasyon runbook’u şart.
- **Cache:** Anahtarlar locale/permission/content version’ı kapsasın; publish/update/delete/tag change’de invalidation açık olsun.
- **Search:** Önce SQL full-text ve query ölçümü; ölçek kanıtı varsa Meilisearch/Typesense. İki arama kaynağı aynı anda kaynak doğrusu yapılmaz.
- **Storage:** `Storage` abstraction, disk/policy, varyantlar, orphan temizliği ve upload doğrulaması.
- **Test:** Unit domain service; feature route+policy+DB; job/event fake; SQLite hızlı suite + hedef DB CI; tarayıcı E2E kritik yol.
- **Log/audit:** Yapılandırılmış log, correlation ID, PII/secret redaction; audit kullanıcı eylemleri için ayrı kalır.
- **Güvenlik:** En az ayrıcalık, CSRF, rate-limit, outbound URL allow/deny policy, signed preview expiry, güvenli export.
- **Erişilebilirlik:** Semantic HTML, klavye, focus, reduced motion, kontrast ve form hata ilişkileri.
- **Çok dillilik:** Locale middleware ve sözlük yanında içerik/SEO çeviri durumu; Türkçe varsayılan ve fallback görünür.
