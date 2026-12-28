# GreenLife içerik modeli

## İçerik türleri

İçerik türleri ilk aşamada `posts` tablosundaki doğrulanan `content_type` alanıyla temsil edilebilir. Alan mevcut şemada doğrulanmadı; eklenirse migration gerekir. Türler: makale, derinlemesine dosya, rehber, liste, inceleme, röportaj, karşılaştırma, zaman çizelgesi, interaktif içerik ve keşif rotası. Keşif rotası çok adımlı, kullanıcı ilerlemeli bir nesne olduğundan sonradan ayrı aggregate/tabloya ayrılması olasıdır.

Paylaşılan yayın alanları: başlık, slug, özet, kapak, yazar/ortak yazar, kategori/etiket, durum, planlanan/yayın zamanı, çeviriler, SEO alanları ve kaynaklar. Tür bazlı alanlar ayrı sütunlara gelişigüzel eklenmez; gerekirse doğrulanan, sürümlü `structured_data` kullanılır.

## Blok editörü veri modeli

**Önerilen ilk seçenek:** `posts.body` uzun metnini geriye uyumluluk ve mevcut render için tut; yeni editör içeriğini `content_document` JSON alanında sürümlü belge olarak sakla. İçerik kaydı, revizyon oluşturma ve yayınlama tek transaction’da yapılır. Eski yazılar için `body` renderer fallback’i bulunur. DB JSON desteği farklıysa JSON metni + uygulama doğrulaması kullanılabilir.

Örnek belge (şema taslağıdır, mevcut veri değildir):

```json
{
  "schema_version": 1,
  "blocks": [
    {"id": "b1", "type": "paragraph", "data": {"text": "Metin"}},
    {"id": "b2", "type": "image", "data": {"media_id": 42, "alt": "Açıklama"}},
    {"id": "b3", "type": "quote", "data": {"text": "Alıntı", "reference_id": 9}},
    {"id": "b4", "type": "heading", "data": {"level": 2, "text": "Bölüm"}}
  ]
}
```

İzinli türler sunucu tarafında allowlist ile doğrulanır. Her blokta kararlı `id`; yalnız türün tanımladığı alanlar kabul edilir. Ham HTML ve çalıştırılabilir embed varsayılan olarak reddedilir. Linkler protokol/host politikasından geçer; iframe yalnız açık sağlayıcı allowlist’iyle ve sandbox/permission kısıtlarıyla değerlendirilir. HTML output otomatik escape edilir; rich text için izinli sanitization uygulanır. Blade render’ı blok türü başına küçük bileşen/renderer kullanır ve her tür için test içerir.

## Revizyon ve medya

`PostRevision` mevcut sürüm geçmişinin temelidir. Blok belgesi revision snapshot’ında saklanmalı; revision restore içerik belgesi ve uygun metadata’yı atomik geri yüklemeli, geçmişi silmemelidir. Büyük medya binary’si revizyon JSON’una gömülmez; `MediaAsset` ID/path referansı taşınır. Silme işleminde kullanım ilişkileri denetlenir; yazı/revizyon tarafından referanslı medya varsayılan olarak fiziksel silinmez.

Medya yaşam döngüsü: upload karantina/validasyon → metadata ve storage kaydı → kullanım ilişkisi → yetkili görüntüleme/public URL → soft detach veya referanssızlık kontrolü → gecikmeli fiziksel temizleme. `media_assets` mevcut tablodur; alt metin sütunu var. Lisans, kaynak, hash ve boyut varyantları henüz doğrulanmadı, önerilen genişletmelerdir.

## Kaynak ve kanıt kartı

Mevcut `post_references` tablosu `post_id`, `source_name`, `title`, `url`, `quote`, `position` alanlarına sahiptir. İlk genişletme adayı:

- `reference_type` (makale, kitap, veri seti, resmi kurum, arşiv vb.)
- `publisher`, `published_at`, `accessed_at`, `author_name`
- `doi` veya normalize edilmiş canonical URL
- `verification_status` (unreviewed, checked, rejected), `verified_by`, `verified_at`, `editor_note`
- isteğe bağlı `claim_text` ve blok bağlantısı (`block_id`)

Bir kaynağa ait alıntı kısa ve konumlandırılmış olur; kaynak URL’si güvenli protokol/host kontrolünden geçer. Kanıt kartı kaynak incelemesini garanti etmez: durum ve editör işareti açıkça gösterilir. URL tekilliği global zorlanmamalı; aynı kaynak birden çok yazı/iddiada yer alabilir.

## Keşif rotaları

Rota, başlık/açıklama/konu, yayın durumu ve sıralı adımlardan oluşur. Adım yazı, soru, kontrol listesi, görsel veya metin olabilir. Mevcut `ArticleSeries` yazı sıralı serisidir; bu modeli rota ilerlemesiyle şişirmeyin. MVP’de `discovery_routes` ve `discovery_route_steps` ayrı tabloları düşünülebilir; kişisel ilerleme için `route_progress` sonradan eklenir.

## SEO ve yerelleştirme

Mevcut `PostTranslation` başlık, excerpt, body ve tags taşır. Locale başına meta title/description/slug ve canonical stratejisi eksiktir/incelemede görünmedi. Dil ve SEO alanları çeviri kaydına bağlanmalı; bir locale için benzersiz slug gerekiyorsa unique kuralı `(locale, slug)` olarak belirlenmelidir. Eski slug yönlendirmesi ayrıca planlanmalıdır.
