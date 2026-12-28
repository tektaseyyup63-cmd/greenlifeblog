# Roller ve izinler

## Mevcut durum

Doğrulanan roller `admin`, `editor`, `author`, `reader` değerleridir ve `EnsureRole` middleware’i kullanılır. Admin/editör/yazarın bir bölümü `/yonetim` grubuna girebilir; hassas route’larda ek rol middleware’i vardır. Ayrı Policy/Gate sınıfları denetimde bulunmadı. Aşağıdaki matris hedef tasarımdır, mevcut bütün izinlerin kanıtı değildir.

## Rol tanımları

- **Admin:** Sistem ve kullanıcı yönetimi, tüm içerik ve güvenlik/operasyon kararlarının sahibi.
- **Editor:** İçeriği değerlendiren, not veren, onaylayan/yayınlayan, moderasyon ve yayın analitiği yapan yayın ekibi.
- **Author:** Kendi yazısını ve açıkça ortak yazarı olduğu içeriği oluşturan/düzenleyen; incelemeye gönderen.
- **Reader:** İçerik tüketen, yorum/anket/takip/koleksiyon ve katkı akışlarına katılan.

## Yetki matrisi

| İşlem | Admin | Editor | Author | Reader |
|---|---:|---:|---:|---:|
| Herkese açık yayımlanmış içerik okuma | Evet | Evet | Evet | Evet |
| Kendi/atanmış içeriği taslak düzenleme | Evet | Evet | Evet | Hayır |
| Başka yazar içeriğini düzenleme | Evet | Atanmışsa; acil durum kuralı tanımlanmalı | Ortak yazarsa sınırlı alanlarla | Hayır |
| İçeriği incelemeye gönderme | Evet | Evet | Kendi içeriği | Hayır |
| İnceleme notu / onay / geri çevirme | Evet | Evet | Hayır | Hayır |
| Herhangi içeriği yayına alma | Evet | Yetkili workflow içinde | Hayır | Hayır |
| Yorum moderasyonu | Evet | Evet | Kendi yazısında sınırlı pin/best; silme kararı değil | Kendi yorumunu kaldırma talebi |
| Kullanıcı/rol yönetimi | Evet | Hayır | Hayır | Hayır |
| Audit ve geniş analitik | Evet | İhtiyaca göre daraltılmış | Kendi performansı | Kişisel istatistik |
| Webhook/operasyon/bakım | Evet | Görüntüleme veya sınırlı entegrasyon yönetimi | Hayır | Hayır |
| Medya yükleme/kullanma | Evet | Evet | Kendi/izinli medya | Hayır |

## Yetkilendirme yaklaşımı

1. Authentication `auth` middleware ile; rol seviyesi coarse-grained `EnsureRole` ile denetlenir.
2. Nesne ve eylem kararı Laravel Policy/Gate üzerinden: `PostPolicy` için `view`, `create`, `update`, `submit`, `review`, `publish`, `delete`, `restore`, `attachMedia`; `CommentPolicy`, `MediaAssetPolicy`, `CollectionPolicy`, `UserPolicy` benzer şekilde.
3. Route middleware yalnız modüle giriş izni verir. Her bind edilmiş model üzerinde policy ayrıca çalışır. UI’da butonu gizlemek güvenlik kontrolü değildir.
4. State transition tek bir domain action/service içinde yapılır; örneğin author yayınlayamaz, editor yetkili akışla onaylar. Controller ve job aynı kurala başvurur.
5. Ortak yazar, owner ile aynı yetkiye otomatik sahip olmaz. Rol, ilişki ve alan bazlı eylem tanımlanır.
6. Admin işlemleri audit log’a actor, subject, action ve gerekli before/after alanlarını yazar; secret/token ve hassas 2FA alanları loglanmaz.

## Ownership ve görünürlük

Taslak/inceleme içeriği public erişime kapalıdır. Yazar kendi yazısı ve ilişkilendirilmiş coauthor içeriğini görebilir. Editör, atanmış iş kuyruğuna ve rol kapsamındaki incelemeye erişir. Preview token bearer secret sayılır; kısa ömür, noindex ve rate-limit hedef tasarımına eklenmeli. Silme, geri yükleme ve publish gibi yüksek etkili işlemler policy ve audit gerektirir.

## Test gereksinimleri

Her policy için izin verilen ve reddedilen rol/owner/coauthor/assignee kombinasyonlarını feature testlerinde kontrol edin. URL tahminiyle erişim, route model binding, job içi yetkilendirme, toplu işlem ve yatay yetki yükseltme senaryoları kapsanmalıdır.
