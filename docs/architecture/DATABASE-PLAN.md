# GreenLife veritabanı planı

Bu belge tasarım önerisidir. Aşağıda “mevcut” diye işaretlenenler migration/model incelemesinde bulundu; “öneri” olan tablolar henüz mevcut değildir. Migration yazılmamıştır.

## Mevcut veri alanı

Mevcut tablolar: `users`, Laravel altyapı tabloları (`password_reset_tokens`, `sessions`, `cache`, `jobs`, `failed_jobs` sürüm/config durumuna göre), `categories`, `posts`, `comments`, `push_subscriptions`, `author_follows`, `badges`, `badge_user`, `point_events`, `polls`, `poll_votes`, `community_submissions`, `media_assets`, `social_identities`, `post_user`, `post_revisions`, `notifications`, `post_translations`, `post_references`, `reading_events`, `audit_logs`, `article_series`, `post_gallery`, `feedback_reports`, `security_events`, `webhook_endpoints`, `maintenance_windows`, `historical_events`.

Model ilişkileri kapsamlı ama tüm modellerde ters/yardımcı ilişki metotları yok. Mevcut foreign key ve unique kısıtları korunmalı. Migration’lar SQLite dışında MySQL/MariaDB’de doğrulanmadı.

## Önerilen tablolar

### `collections` — gerekli

| Alan | Tip/kurallar |
|---|---|
| id, user_id | PK; user FK cascade |
| name, slug | name zorunlu; `(user_id, slug)` unique |
| description | nullable text |
| visibility | private/public; uygulama doğrulaması ve mümkünse check |
| timestamps | standart |

İndeksler: `(user_id, updated_at)`, `(visibility, updated_at)`; sahiplik ve listeleme. `collection_items` ile ilişki.

### `collection_items` — gerekli

`id`, `collection_id` FK cascade, `post_id` FK cascade, `position` unsigned, `note` nullable, timestamps. Unique `(collection_id, post_id)`, index `(post_id, collection_id)`. Silinen yazı davranışı ürün kararıyla belirlenmeli; kayıtları cascade etmek varsayılan öneridir. Var olan localStorage bookmarks hesap girişinde içe alınabilir ama kullanıcı onayı ve çakışma kuralı gerekir.

### `editorial_assignments` — iş akışı büyürse gerekli

`id`, `post_id` FK cascade, `assignee_id` FK users, `assigned_by` FK users, `status`, `due_at`, `note`, timestamps, `completed_at`. İndeks `(assignee_id, status, due_at)` ve `(post_id, status)`; gerekirse tek aktif assignment iş kuralı. Atama geçmişi korunacaksa kayıt güncellemek yerine eski assignment kapatılır. `posts.reviewed_by` son onaylayanı taşımaya devam eder; atama tablosu onun yerine geçmez.

### `content_blocks` — ilk sürümde zorunlu değil

İlk editör sürümünde blocks JSON belgesini `posts.content_document` ve revision snapshot’ında tutmak daha basit. Blokların bağımsız sorgulanması, yorumlanması veya çok büyük belge performansı kanıtlanırsa normalleştirilmiş tablo düşünülebilir: `id`, `post_id`, `revision_id` nullable, `block_key`, `type`, `position`, `data` JSON, timestamps; unique `(post_id, revision_id, block_key)` ve index `(post_id, revision_id, position)`. Aynı blok belgesini hem JSON hem tabloda kaynak doğrusu olarak tutmayın.

### `discovery_routes` ve `discovery_route_steps` — ürün doğrulamasından sonra

`discovery_routes`: id, owner/editor, title, slug, description, status, locale, timestamps; unique `(locale, slug)`, status/tarih index’i. `discovery_route_steps`: id, route FK, position, step_type, referenced post nullable FK, data JSON; unique `(route_id, position)`. `ArticleSeries` yerine kullanılamaz; seri yayın sırasıdır, rota öğrenme akışıdır.

### `delivery_attempts` — webhook/push SLA ihtiyacı varsa

`id`, channel, endpoint reference, event key, payload reference/redacted JSON, status, attempt_number, response_code nullable, error_code/message redacted, started_at, finished_at, next_attempt_at. Index `(status, next_attempt_at)` ve `(event_key, created_at)`. Secret, auth header, tam kişisel veri veya sınırsız response body saklanmaz. Webhook ve push endpoint ilişkileri farklı olduğundan nullable iki FK yerine `channel + endpoint_id` polimorfik düzeni tercih edilecekse FK bütünlüğü kaybı açıkça kabul edilmelidir; alternatif iki ayrı delivery tablosu da değerlendirilmelidir.

## Diğer olası genişletmeler

- `posts`: content type, content document, SEO alanları; alanları migration ile eklemek ve mevcut body fallback’ini sürdürmek.
- `post_references`: kaynak metadata/doğrulama alanları; yeniden kullanılabilir ortak kaynak kataloğu ilk sürüm için gereksiz.
- `media_assets`: hash, disk, lisans/source, image dimensions ve varyant key’leri; dosya blob’u DB’ye koyulmaz.
- `post_translations`: locale SEO metadata; `(post_id, locale)` unique kuralı zaten mevcut.
- `reading_events`: hacim büyürse günlük aggregate/retention; ham olaylar için kullanıcı silme ve anonimleştirme politikası.

## İndeks ve bütünlük ilkeleri

Önce gerçek sorguları ölçün. Mevcut incelemede `comments.post_id`, bazı `user_id` FK alanları ve author takip yönü için sorguya özgü indeks ihtiyacı tespit edildi. İndeks eklemeden önce motorun mevcut otomatik FK indeks davranışı ve query plan kontrol edilmeli. Slug, provider kimliği, oy ve pivot tekillikleri mevcut unique kurallarıyla korunur. Durum/rol string alanları için geçerli değerler FormRequest/enum üzerinden merkezi doğrulanır; ileride check constraint taşınabilirlik testinden sonra eklenir.

## Saklama ve silme

Audit/security/reading verisi için süre ve erişim sınıfı belirlenmeden sınırsız saklama yapılmamalı. Hesap silmede kullanıcıya bağlı bildirim, takip, medya metadata’sı, güvenlik kaydı ve anonimleştirme davranışı açık olmalı; loglarda gereksiz PII tutulmamalı. Dosya silme fiziksel storage ile DB transaction’ını doğrudan eşitlemez; silme işi idempotent job ve temizleme kaydıyla yapılmalı.
