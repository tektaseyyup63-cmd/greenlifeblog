# GreenLife — Keşif ve Bilgi

GreenLife, bilimsel keşiflerden tarihe, psikolojiden uzay ve doğaya uzanan Türkçe bir blog uygulamasıdır. Arayüzde açık ve koyu tema, kategori ve yazı arşivi, arama, yorumlar, üç rol, editör paneli, bakım modu ve web push altyapısı bulunur. Yazı sayfalarında tahmini okuma süresi, içindekiler, ilerleme göstergesi, kişisel okuma listesi/geçmişi, devam bağlantısı, sesli okuma, yazdırma/PDF ve sosyal paylaşım sayaçları da vardır.

Arama alanı yazarken canlı öneriler verir. Ana sayfada tıklanabilir etiket bulutu, son 7 günde yayımlanan trendler, yıl/ay arşivi ve okuma geçmişine göre öneriler bulunur. Yazı, arama, etiket ve arşiv listeleri sonsuz kaydırmayı destekler; JavaScript veya bağlantı çalışmazsa normal sayfalama görünür kalır.

## Kurulum

PHP 8.3+, Composer, Node.js ve npm gereklidir.

```bash
composer install
copy .env.example .env
php artisan key:generate
```

WAMP MariaDB/MySQL baglantisi `.env` dosyasinda ayarli. phpMyAdmin'de `greenlife` veritabanini olusturup asagidaki komutlari calistirin:

```bash
php artisan migrate:fresh --seed
npm install
npm run build
php artisan storage:link
php artisan serve
```

> `migrate:fresh` veritabanındaki tüm tabloları ve kayıtları siler, ardından güncel migration ve seed verilerini kurar. Yalnızca yerel/dev veritabanında kullanın. Var olan veriyi koruyarak kurulum için `php artisan migrate --seed` çalıştırın.

Uygulama `http://127.0.0.1:8000` adresinde açılır. Geliştirme sırasında Vite için ayrı terminalde `npm run dev` çalıştırılabilir.

### Medya dosyaları

Yüklenen kapak ve galeri görsellerinin tarayıcıdan açılması için `php artisan storage:link` komutu kurulumda çalıştırılmalıdır. Komut `public/storage` bağlantısını oluşturur. Yönetim > Medya bölümünden bir görsel yükleyip, oluşan `/storage/...` adresini tarayıcıda açarak doğrulayın. Bağlantı daha önce varsa Artisan “link already exists” mesajı verebilir; `public/storage` hedefinin `storage/app/public` olduğunu kontrol edin.

## Örnek giriş bilgileri

| Rol | E-posta | Şifre |
|---|---|---|
| Yonetici | `.env` GREENLIFE_ADMIN_EMAIL | `.env` GREENLIFE_ADMIN_PASSWORD |

Yonetici giris bilgilerini `.env` dosyasindaki bu iki degiskenden yonetebilirsiniz. Degisiklikten sonra `php artisan config:clear` ve `php artisan db:seed` calistirin; yonetici hesabi bu bilgilerle guncellenir.
| Editör | `editor@greenlife.test` | `Kesif2026!` |
| Okuyucu | `okur@greenlife.test` | `Okur2026!` |
| Yazar | `yazar@greenlife.test` | `Yazar2026!` |

Seed işlemi bu kullanıcıları ve yedi kategoriye dağıtılmış örnek yazı/yorumları oluşturur. Üretimde bu örnek şifreleri değiştirin.

WAMP/phpMyAdmin icin tam MySQL semasi ve seed verileri `greenlife.sql` ile `database/greenlife.sql` icindedir.

## Yönetim

Yönetici ve editör girişten sonra üst menüdeki **Yönetim** bağlantısından paneli açabilir. Editör kendi yazılarını oluşturup düzenler; yönetici tüm yazıları ve bakım modunu yönetir. Okuyucular kayıt olabilir, yazıları okuyabilir ve yorum bırakabilir. Bakım ekranı yönetici oturumu açıkken görünmez.

## Web Push kurulumu

Web Push için `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY` ve `VAPID_SUBJECT` değerlerini `.env` dosyasına ekleyin. Node.js ile P-256 anahtar çiftini bir kez üretmek için:

```bash
node -e "const c=require('crypto').webcrypto;(async()=>{const k=await c.subtle.generateKey({name:'ECDSA',namedCurve:'P-256'},true,['sign','verify']);const p=await c.subtle.exportKey('jwk',k.publicKey);const s=await c.subtle.exportKey('jwk',k.privateKey);const b=x=>Buffer.from(x,'base64url');console.log('VAPID_PUBLIC_KEY='+Buffer.concat([Buffer.from([4]),b(p.x),b(p.y)]).toString('base64url'));console.log('VAPID_PRIVATE_KEY='+s.d)})()"
```

Çıkan iki satırı `.env` dosyasına yapıştırın ve `VAPID_SUBJECT=mailto:yonetici@greenlife.test` satırını ekleyin. Özel anahtarı herkese açık depoya eklemeyin. Ardından `php artisan config:clear` çalıştırın. Push aboneliği için site HTTPS üzerinde olmalı (localhost geliştirme istisnası vardır), kullanıcı giriş yapmış olmalı ve tarayıcı bildirim izni vermelidir. Yeni bir yazı yayınlandığında kayıtlı abonelere bildirim gönderilir.

## Tema ve erişilebilirlik

Tema seçimi tarayıcıda saklanır. Mobil menü, klavye ile kullanılabilen bağlantılar ve 404/500/503 sayfaları dahildir. Arayüz ve doğrulama metinleri Türkçedir.

## Bülten, gizlilik ve PWA

Ana sayfadaki bülten formu e-posta doğrulaması ister. Yerel kurulumda `.env` içindeki `MAIL_MAILER=log` nedeniyle doğrulama bağlantısı `storage/logs/laravel.log` dosyasına yazılır; gerçek teslim için SMTP veya desteklenen başka bir mailer yapılandırın. Yönetici ve editörler **Yönetim > Bülten** ekranında bekleyen, doğrulanmış ve ayrılan aboneleri görebilir. Abonelikten çıkış e-posta bağlantısından onaylanır.

Çerez bilgilendirme tercihleri tarayıcı `localStorage` alanında tutulur; kullanıcı alt kısımdaki tercih bağlantısından yeniden açabilir. Uygulamada şu anda analitik/pazarlama izleyicisi yoktur. `/gizlilik` açıklama sayfası örnek metindir; gerçek işletme bilgileri, veri sorumlusu iletişimi ve saklama süreleri teslim öncesi tamamlanmalıdır.

PWA manifesti `/manifest.webmanifest`, çevrimdışı fallback `/offline.html` adresindedir. Service worker güvenli GET varlıklarını önbelleğe alır, gezinme isteği çevrimdışıyken fallback gösterir; hesap ve yönetim HTML sayfalarını önbelleğe almaz. Kurulum/çevrimdışı davranış için HTTPS gerekir; localhost geliştirme istisnası vardır.

## Süreç ve özellik envanteri

Geliştirme adımları, sayfa hiyerarşisi ve uygulanan özellikler için [`PROJE-SURECI.md`](PROJE-SURECI.md) dosyasına bakın.

## Topluluk ve editoryal iş akışı

Yazar profillerini takip edebilir ve yeni yazı bildirimlerini bildirim merkezinde görebilirsiniz. Yorumlarda `@kullaniciadi` ile bahsetme, yorum sabitleme ve en iyi yanıtı işaretleme desteklenir. Katkılar puan ve rozet kazandırır; yazı sayfalarında anket, topluluk menüsünde konu önerisi ve konuk yazar başvurusu bulunur.

Yazar rolündeki kullanıcı taslak oluşturabilir, otomatik kaydı kullanabilir, önizleme bağlantısı paylaşabilir ve yazıyı editör incelemesine gönderebilir. Editör veya yönetici not bırakarak onaylar ya da revizyona geri yollar. Önceki sürümler saklanır ve düzenleme ekranından geri yüklenebilir. Aynı yazıya ortak yazar eklenebilir. Yönetimde ayrıca görsel kütüphanesi ve planlanan yayınların içerik takvimi vardır.

Google ve GitHub OAuth isteğe bağlıdır. `.env` içindeki `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI` ve `GITHUB_CLIENT_ID`, `GITHUB_CLIENT_SECRET`, `GITHUB_REDIRECT_URI` alanlarını sağlayıcı konsolundaki değerlerle doldurun. Ayarlar boşken butonlar kullanıcıya Türkçe açıklama gösterir ve e-posta/şifre girişi çalışmaya devam eder. OAuth e-postası mevcut bir hesaba aitse hesapları otomatik birleştirmek yerine mevcut giriş yöntemini kullanmanızı ister.

Örnek yazar hesabı: `yazar@greenlife.test` / `Yazar2026!` (`author` rolü). Geliştirme veritabanını yenilemek için `php artisan migrate --seed --force` komutunu çalıştırın.

## Yerel veritabanı ve WAMP phpMyAdmin

Bu teslim WAMPServer MariaDB/MySQL veritabanı `greenlife` ile çalışacak şekilde ayarlı. `.env` içinde `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=greenlife`, `DB_USERNAME=root`, boş `DB_PASSWORD` ve `DB_ENGINE=InnoDB` kullanılıyor. WAMP kurulumunuz root parolası belirlediyse yalnızca `DB_PASSWORD` değerini kendi yerel parolanızla değiştirin. InnoDB, ilişkiler ve anahtarlar için kullanılır.

WAMP simgesi çevrimiçi/yeşilken phpMyAdmin'i `http://localhost/phpmyadmin` üzerinden açın. `greenlife` adlı utf8mb4 veritabanı yoksa oluşturun; ardından proje kökünde:

```powershell
php artisan config:clear
php artisan migrate:fresh --seed
```

`migrate:fresh` yalnızca seçili `greenlife` veritabanındaki tabloları silip yeniden oluşturur. Mevcut veriyi koruyarak migration çalıştırmak için `php artisan migrate --seed` kullanın. phpMyAdmin sol menüsünden `greenlife` veritabanını seçince tüm tabloları ve kayıtları görebilirsiniz.

Örnek veriler: 100 doğrulanmış/aktif okuyucu, 100 doğrulanmış yazar, bir yönetici ve bir editör; kategori başına dağıtılmış 100 yayımlanmış yazı; her yazıda 12 ana yorum ve 8 yanıt (toplam 20 yorum kaydı). Örnek profiller kurgu/test hesabıdır, gerçek kişilere ait değildir. Yazılar özgün eğitim içeriği ve araştırma yöntemleriyle ilgili genel açıklamalardır.

Kök `greenlife.sql` ve `database/greenlife.sql`, WAMP MariaDB/MySQL uyumlu tam şema ve seed verisi dökümüdür. phpMyAdmin'de `greenlife` veritabanını seçip **İçe aktar** sekmesinden bu dosyalardan birini seçin. Döküm tabloları yeniden oluşturduğu için içe aktarma seçilen veritabanındaki mevcut tabloları değiştirir. İki SQL kopyası aynıdır.

WAMP'tan güncel dışa aktarım almak için:

```powershell
C:\wamp64\bin\mysql\mysql8.4.7\bin\mysqldump.exe --protocol=tcp --host=127.0.0.1 --port=3306 --user=root --default-character-set=utf8mb4 --single-transaction --routines --triggers --events --add-drop-table --result-file=greenlife.sql greenlife
Copy-Item greenlife.sql database\greenlife.sql -Force
```

WAMP klasörünüz farklıysa `mysqldump.exe` yolunu kendi kurulumunuza göre değiştirin. Veri tabanına phpMyAdmin üzerinden içe/dışa aktarma da yapılabilir.

Teslim klasörünün adı `eyyuptektas422greenlife` olmalı; `vendor` ve `node_modules` klasörlerini teslim arşivine koymayın. Kurulumda Composer ve npm ile yeniden oluşturulurlar.\n\n## Yerel asistan, analitik ve çok dillilik

Yazı stüdyosundaki yerel asistan cümle tabanlı özet üretir, başlık/etiket/kategori önerilerini içerik terimlerinden sıralar. Yazı sayfasındaki soru alanı içerikteki en yakın bölümleri getirir. Bu akışlar harici YZ API'si veya anahtarı istemez; kullanıcıya önerilen metni inceleyip düzenleme sorumluluğu yazardadır.

Yorum denetimi bağlantı sayısı, yinelenen karakter, aşırı büyük harf ve `.env` içindeki isteğe bağlı `COMMENT_BLOCKED_TERMS` listesiyle yerel risk puanı verir. Şüpheli yorumlar editör kuyruğuna düşer. Editörler toplu onay/red verebilir; içerik değişiklikleri ve denetim kararları kullanıcı, zaman, işlem ve önce/sonra bilgisiyle kaydedilir.

Dil seçici Türkçe/İngilizce arayüz sözlüğünü kullanır. Türkçe varsayılandır; yazı stüdyosunda İngilizce başlık, özet ve gövde çevirisi saklanabilir. Yazı sayfası seçili dilde çeviri varsa onu gösterir, yoksa Türkçe içeriğe döner. Kaynak ve kısa alıntılar güvenli bağlantı kartı olarak gösterilir.

Yönetim analitiği yazar/kategori görüntülenmelerini ve son 30 günün saatlik okuma yoğunluğunu gösterir. `reading_events` tablosu yazı açılış saatini ve oturum açılmışsa kullanıcıyı kaydeder; anonim ziyaret için kullanıcı bağlantısı boş tutulur.

## Hesap, güvenlik ve ek keşif modülleri

- Yazı içindeki kapak ve seçilmiş medya görselleri mobil uyumlu, klavye/Escape destekli lightbox galerisinde açılır. Benzer yazılar kategori ve ortak etiket ağırlığıyla sıralanır.
- Hesap sayfası avatar, biyografi, sosyal bağlantılar, bildirim tercihleri, günlük/haftalık okuma hedefi ve kişisel istatistikleri yönetir. JSON/CSV veri dışa aktarımı sunucu kayıtlarına ek olarak tarayıcıdaki okuma geçmişi ve yer imlerini de ekler. Hesap silme parola doğrulaması ister.
- İki faktörlü doğrulama RFC 6238 uyumlu TOTP ve tek kullanımlık yedek kodlarla çalışır. Gizli anahtar ve yedek kod hash'leri şifreli saklanır. Başarısız girişler, oran sınırı aşımı ve başarılı girişler güvenlik olaylarına yazılır; tekrarlanan giriş denemeleri bildirim oluşturur.
- Yönetim ekranında yazı dizileri, JSON/Markdown içe/dışa aktarımı, HTTPS webhook uçları ve planlı bakım pencereleri bulunur. Webhook hedefleri özel/yerel ağlara ve HTTPS dışındaki adreslere karşı doğrulanır; gönderiler HMAC imzası taşıyabilir.
- Okuyucular geri bildirim veya hata bildirimi gönderebilir. `/rss.xml` RSS beslemesi, `/sitemap.xml` site haritası ve `/bugun-tarihte` tarih kartı herkese açıktır.

Başlangıçta çalışan örnekler için `php artisan migrate --seed` yeterlidir. Seed; örnek seri, tarih olayları, okuma kayıtları, anket/oy, puan/rozet, örnek çeviri ve kaynak kartı oluşturur. İki faktörlü doğrulama kullanıcı tarafından Hesabım ekranından açılır; webhook ve bakım pencereleri yönetim panelinden ayrıca ayarlanır. `greenlife.sql` ile `database/greenlife.sql` aynı MySQL dökümünü içerir.

## Referans projedeki kalan akışlar

GreenLife'a parola sıfırlama bağlantısı, Hakkımızda/İletişim sayfaları ve yönetimden yanıtlanabilen iletişim kutusu eklendi. Yazılarda ana kategori korunurken birden fazla ek kategori ve yazı başına SEO başlığı/açıklaması yönetilebilir. Okuyucular yazıyı beğenebilir/beğenmeyebilir; yorumlara yanıt verebilir, yorumlarını düzenleyebilir/silebilir, tepki verebilir ve bildirebilir. Yorumların görünürlüğü moderasyon panelinden yönetilir.

Yönetici duyuru oluşturup hedef rol, başlangıç/bitiş zamanı ve Web Push seçebilir; duyurular düzenlenip silinebilir. Zamanı gelen push gönderimleri zamanlayıcıyla (`php artisan schedule:work`) çalışır. Site adı ve varsayılan SEO bilgileri yönetim ayarlarından düzenlenir; uygulama hataları yönetici hata kayıtlarına yazılır. `public/storage` bu çalışma alanında `storage/app/public` hedefine bağlı Junction olarak mevcuttur.

Parola sıfırlama ekranı `/sifre/sifremi-unuttum` adresindedir. Kayıtlı olmayan e-posta adresleri için de aynı genel yanıt verilir. İletişim formu `/iletisim`, okuyucu duyuru kutusu `/duyurular` adresindedir.

Kişisel API anahtarları **Hesap > API anahtarları** bölümünden oluşturulup iptal edilir. Ham anahtar yalnızca oluşturma sonrasında gösterilir. Örnek istek: `curl -H "Authorization: Bearer ANAHTAR" http://127.0.0.1:8000/api/user`. Anahtarın özeti veritabanında tutulur; son kullanım ve son kullanma tarihi izlenir.

WAMPServer MariaDB/MySQL yerel veritabanidir. I?e aktarma ve disa aktarma adimlari yukaridaki phpMyAdmin bolumundedir.
