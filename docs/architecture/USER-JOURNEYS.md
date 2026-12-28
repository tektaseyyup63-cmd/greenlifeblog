# GreenLife sayfa ve kullanıcı yolculukları

Bu belge sayfa amacı, veri kaynağı ve etkileşim sınırını tanımlar; görsel tasarım şartnamesi değildir.

## Ziyaretçi ve okuyucu sayfaları

| Sayfa | Amaç | Veri kaynağı ve etkileşim |
|---|---|---|
| Ana sayfa | Editoryal seçim, trend, yeni yayın, kategori/seri keşfi | Published Post, Category, ArticleSeries, ReadingEvent agregasyonu; arama, filtre ve daha fazla yükle |
| Keşfet | Kullanıcıya konu/format bazlı akış | Post, Category, tag ve tercih sinyalleri; takip edilen konu/filtre; anonymous fallback |
| Kategori/etiket/arşiv | Daraltılmış yayın listesi | Published Post; tarih/kategori/tag filtreleri, sayfalama fallback’i |
| Arama | Sorguya uygun yayın bulma | Search index/query service; type/category/author/date filtreleri; boş sonuç önerisi |
| Makale | İçeriği ve kaynakları okuma | Post, translation, references, comments, poll, gallery, series; bookmark, share, ask, report, follow author |
| Yazar profili | Uzmanlık ve yayın geçmişini gösterme | User, published posts, follow relation; mevcut public profile route doğrulanmadı, yeni sayfa önerisi |
| Koleksiyon | Tematik okuma listesi paylaşma/kişisel düzenleme | Yeni collections/items tabloları; visibility ve sahiplik kontrolleri |
| Topluluk | Katkı, bildirim, yorum/anket ve başvuru | Comment, PollVote, CommunitySubmission, Notification; mevcut işlemler korunur |
| Hesap | Profil, güvenlik, tercihler ve veri kontrolü | User, 2FA, notification preferences, export; reading list server sync sonradan |

## Yönetim ve yazar yolculuğu

1. Yazar taslak açar, içerik türü seçer, blok/medya/kaynak ekler ve preview eder.
2. Yazar gönderir; state `pending` olur ve editör kuyruğunda görünür. Aynı anda birden fazla gönderme idempotent olmalıdır.
3. Editör görevi alır/atanır, kaynak ve kalite kontrolü yapar; onaylar veya notla revizyon ister.
4. Yetkili yayınlar ya da planlı yayın zamanını tanımlar. Scheduler job zamanı geldiğinde idempotent şekilde publish eder ve yan etkileri queue’ya bırakır.
5. Okuyucu içerik tüketir, kaynakları görür, feedback verir, koleksiyonuna ekler veya yazarı takip eder.

## Keşif ve kişiselleştirme davranışı

Yeni ziyaretçi için editoryal seçim/trend/kategori fallback’i; giriş yapmış kullanıcı için seçtiği konular ve izin verdiği etkileşimlerden sıralama. Hassas kişisel veri çıkarımı yapılmaz. Kullanıcı tercihleri sıfırlayabilir, geçmişi temizleyebilir ve kişiselleştirmeyi kapatabilir. Ekran sıralaması açıklanabilir sinyaller (konu, takip, güncellik, editör seçimi) ile desteklenir.

## Hata ve erişilebilirlik durumları

Her akışta yükleniyor, boş sonuç, geçici hata, yetkisiz erişim ve tekrar deneme durumu tanımlanır. JS devre dışıyken temel sayfalama ve form gönderimi çalışmaya devam eder. Klavye navigasyonu, form label’ları, odak durumu, kontrast ve ekran okuyucu bildirimleri kabul testine girer.

## Varsayımlar

Mevcut arama, blog, hesap, topluluk, yazı ve yönetim sayfaları route/view düzeyinde bulunuyor. Public author page, kalıcı koleksiyon ekranı ve gelişmiş discover filtresi yeni ürün sayfalarıdır; var olan sayfa gibi sunulmamıştır.
