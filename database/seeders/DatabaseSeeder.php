<?php

namespace Database\Seeders;

use App\Models\ArticleSeries;
use App\Models\AuditLog;
use App\Models\Badge;
use App\Models\Category;
use App\Models\Comment;
use App\Models\HistoricalEvent;
use App\Models\PointEvent;
use App\Models\Post;
use App\Models\PostReference;
use App\Models\PostTranslation;
use App\Models\ReadingEvent;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /** @var array<string, string> */
    private array $passwordHashes = [];

    public function run(): void
    {
        $admin = $this->seedUser(config('greenlife.admin.email'), 'GreenLife Yöneticisi', 'greenlife', config('greenlife.admin.password'), 'admin', 'GreenLife yönetim hesabı.');
        $editor = $this->seedUser('editor@greenlife.test', 'Deniz Aras', 'deniz-aras', 'Kesif2026!', 'editor', 'Bilim, tarih ve keşif yazılarının editörü.');

        $firstNames = ['Ada', 'Ece', 'Deniz', 'Mert', 'Defne', 'Can', 'Elif', 'Arda', 'Selin', 'Emir', 'Duru', 'Eren', 'İpek', 'Bora', 'Aslı', 'Kerem', 'Mina', 'Yiğit', 'Sude', 'Umut'];
        $lastNames = ['Yılmaz', 'Kaya', 'Demir', 'Şahin', 'Çelik', 'Yıldız', 'Aydın', 'Öztürk', 'Arslan', 'Doğan', 'Kılıç', 'Aslan', 'Çetin', 'Koç', 'Kurt', 'Özdemir', 'Şimşek', 'Polat', 'Aksoy', 'Tekin'];

        $readers = collect();
        $readers->push($this->seedUser('okur@greenlife.test', 'Ada Yılmaz', 'ada-yilmaz', 'Okur2026!', 'reader', 'Bilim ve doğa yazılarını takip eden GreenLife okuru.'));
        for ($index = 2; $index <= 100; $index++) {
            $name = $firstNames[($index - 1) % count($firstNames)].' '.$lastNames[(intdiv($index - 1, count($firstNames)) + $index - 1) % count($lastNames)];
            $readers->push($this->seedUser(sprintf('okur%03d@greenlife.test', $index), $name, sprintf('okur-%03d', $index), 'Okur2026!', 'reader', 'GreenLife keşif ve bilgi topluluğu üyesi.'));
        }

        $authors = collect();
        $authors->push($this->seedUser('yazar@greenlife.test', 'Ece Orman', 'ece-orman', 'Yazar2026!', 'author', 'Bilimsel keşifler ve doğa üzerine yazıyor.'));
        for ($index = 2; $index <= 100; $index++) {
            $name = $firstNames[($index + 5) % count($firstNames)].' '.$lastNames[(intdiv($index + 4, count($firstNames)) + $index + 1) % count($lastNames)];
            $authors->push($this->seedUser(sprintf('yazar%03d@greenlife.test', $index), $name, sprintf('yazar-%03d', $index), 'Yazar2026!', 'author', 'GreenLife için araştırmaya dayalı keşif yazıları hazırlıyor.'));
        }

        foreach ([
            ['ilk-adim', 'İlk Adım', 'GreenLife topluluğuna ilk katkılar', 1, '✦'],
            ['merakli', 'Meraklı', '20 puan topladınız', 20, '✧'],
            ['topluluk-yildizi', 'Topluluk Yıldızı', '50 puana ulaştınız', 50, '★'],
        ] as [$code, $name, $description, $threshold, $icon]) {
            Badge::updateOrCreate(['code' => $code], ['name' => $name, 'description' => $description, 'points_required' => $threshold, 'icon' => $icon]);
        }

        $categoryNames = [
            'Bilimsel Keşifler' => 'Yeni soruların ve araştırma yöntemlerinin izini sür.',
            'Tarih' => 'Geçmiş toplumların bıraktığı izleri bugünün sorularıyla oku.',
            'Psikoloji' => 'Zihin, davranış ve insan deneyimi üzerine araştırmalar.',
            'İlginç Bilgiler' => 'Gündelik dünyadaki şaşırtıcı ve açıklanabilir ayrıntılar.',
            'İnsan ve Evren' => 'İnsanlığın kozmik ölçekteki yerini keşfet.',
            'Uzay ve Gökyüzü' => 'Gezegenleri, yıldızları ve gökyüzü gözlemlerini tanı.',
            'Okyanuslar ve Ormanlar' => 'Gezegenin mavi ve yeşil ekosistemlerine yakından bak.',
        ];
        $categories = collect();
        foreach ($categoryNames as $name => $description) {
            $categories->put($name, Category::updateOrCreate(['slug' => Str::slug($name)], ['name' => $name, 'description' => $description]));
        }
        SiteSetting::updateValues([
            'site_name' => 'GreenLife',
            'site_slogan' => 'Keşfet, öğren, dünyaya başka gözle bak.',
            'seo_title' => 'GreenLife — Keşif ve Bilgi',
            'seo_description' => 'Bilim, tarih, psikoloji, uzay ve doğadan güvenilir keşif yazıları.',
        ]);

        $topics = [
            'Bilimsel Keşifler' => ['Mikroskobun görünür kıldığı küçük yaşam', 'Aşıların arkasındaki uzun araştırma yolu', 'DNA bilgisini okumak ne demektir?', 'Bir deneyde kontrol grubu neden gerekir?', 'Teleskoplar gökyüzünü nasıl ölçer?', 'Bilimsel modeller ne zaman değişir?', 'Bir fosil hangi sorulara yanıt verebilir?', 'Laboratuvarda tekrarlanabilirlik neden önemlidir?', 'Maddenin küçük ölçekli dünyasına bakış', 'İklim ölçümlerinde uzun kayıtların değeri', 'Bilim insanları belirsizliği nasıl anlatır?', 'Haritalama teknolojileri keşfi nasıl dönüştürdü?', 'Gözlem ile açıklama arasındaki fark', 'Yeni bir buluşun doğrulanma süreci', 'Merakın araştırma sorusuna dönüşmesi'],
            'Tarih' => ['İpek Yolu boyunca dolaşan fikirler', 'Eski haritalar dünyayı nasıl gösterirdi?', 'Arkeolojik katmanlardan gündelik yaşama', 'Matbaanın bilgi dolaşımına etkisi', 'Liman kentleri ve kültür alışverişi', 'Tarihî kaynakları karşılaştırarak okumak', 'Antik yolların şehirleri bağlama biçimi', 'Takvimler toplumların zamanını nasıl kurdu?', 'Mektuplar geçmişin kişisel sesini taşır', 'Ticaret kayıtlarının anlattığı hikâyeler', 'Bir yapının tarihini araştırmak', 'Sözlü tarih ve hafıza ilişkisi', 'Eski gözlemevlerinden modern bilime', 'Göç yollarının kültür üzerindeki izi', 'Müzelerde nesnelerin bağlamı neden önemli?'],
            'Psikoloji' => ['Merak öğrenmeyi nasıl canlı tutar?', 'Dikkat dağınıklığıyla baş etmenin yolları', 'Bellek bilgiyi nasıl düzenler?', 'Alışkanlıklar hangi koşullarda oluşur?', 'Uyku ve öğrenme arasındaki ilişki', 'Duygular kararlarımızı nasıl etkiler?', 'Empatiyi araştırmalar nasıl inceler?', 'Motivasyonun değişen kaynakları', 'Çocuklukta sorular sormanın önemi', 'Stres anında zihnin verdiği tepkiler', 'Önyargıları fark etmek neden güçtür?', 'Bir hedefi küçük adımlara bölmek', 'Sosyal bağların iyi oluşla ilişkisi', 'Psikoloji araştırmalarında etik ilkeler', 'Yeni bilgiyle eski inançları gözden geçirmek'],
            'İlginç Bilgiler' => ['Karın tanelerinin şekilleri neden değişir?', 'Ahtapotların çevreye uyum becerisi', 'Arıların yön bulma yöntemleri', 'Volkanik taşların oluşum öyküsü', 'Kuş göçlerini anlamak için izleme çalışmaları', 'Mağaralar geçmiş iklimi nasıl saklar?', 'Kutup ışıklarının ardındaki parçacıklar', 'Mantarların ekosistemdeki görevleri', 'Tohumların uzun yolculukları', 'Ses dalgaları su altında nasıl ilerler?', 'Mercan resiflerinin hassas dengesi', 'Kum tepeleri rüzgârla nasıl biçimlenir?', 'Karıncaların iş bölümü üzerine gözlemler', 'Yağmur sonrası toprağın kokusu', 'Buzulların taşıdığı doğal kayıtlar'],
            'İnsan ve Evren' => ['Bir ışık yılı uzaklığı nasıl anlatır?', 'Dünya’nın kozmik adresini çizmek', 'Gökbilimde uzak geçmişi gözlemlemek', 'Yıldızların yaşam döngüsüne giriş', 'Elementlerin yıldızlardaki kökeni', 'Galaksiler arasındaki büyük boşluklar', 'Evrenin ölçeğini karşılaştırmalarla kavramak', 'Güneş Sistemi’nin oluşumuna dair kanıtlar', 'İnsan gözleminin evren bilgisindeki yeri', 'Kozmik takvim fikri ne anlatır?', 'Gezegenleri yaşanabilir kılan etkenler', 'Uzay araştırmalarında robotik keşif', 'Gökyüzünden Dünya’yı yeniden görmek', 'Karanlık gökyüzü neden korunmalı?', 'Evren hakkında bilmediğimiz sorular'],
            'Uzay ve Gökyüzü' => ['Ay’ın evrelerini gözlemlemek', 'Yıldız parlaklığı nasıl karşılaştırılır?', 'Gezegenleri yıldızlardan ayırmak', 'Meteor yağmuru ne zaman izlenir?', 'Mevsimler gökyüzünü nasıl değiştirir?', 'Güneş tutulmasını güvenle izlemek', 'Takımyıldızları bir gökyüzü haritasında bulmak', 'Satürn’ün halkalarına yakından bakış', 'Mars yüzeyini araştıran gezgin araçlar', 'Kuyruklu yıldızların yörüngeleri', 'Teleskop seçerken temel ölçüler', 'Şehir ışıkları yıldız gözlemini nasıl etkiler?', 'Venüs’ün gökyüzündeki görünümü', 'Uzay istasyonunu gökyüzünde bulmak', 'Gök olaylarını takvimle takip etmek'],
            'Okyanuslar ve Ormanlar' => ['Okyanuslar iklim sistemini nasıl etkiler?', 'Planktonların deniz yaşamındaki rolü', 'Mangrov ormanlarının kıyıları koruması', 'Yağmur ormanlarında katmanlı yaşam', 'Deniz çayırlarının sakladığı habitatlar', 'Orman toprağındaki görünmeyen ilişkiler', 'Mercanların sıcaklık değişimine tepkisi', 'Sulak alanların su döngüsündeki yeri', 'Derin deniz araştırmalarının araçları', 'Ağaç halkaları iklimi nasıl kaydeder?', 'Nehir havzaları ormanları nasıl besler?', 'Kıyı ekosistemlerinin değişen dengesi', 'Biyoçeşitlilik ölçümü neden önemlidir?', 'Okyanus akıntılarını anlamaya giriş', 'Orman yangınlarından sonra ekosistemin yenilenmesi'],
        ];
        $categoryTags = [
            'Bilimsel Keşifler' => ['bilim', 'araştırma', 'gözlem'],
            'Tarih' => ['tarih', 'kaynak', 'kültür'],
            'Psikoloji' => ['psikoloji', 'zihin', 'öğrenme'],
            'İlginç Bilgiler' => ['doğa', 'ekosistem', 'keşif'],
            'İnsan ve Evren' => ['evren', 'ışık', 'gökbilim'],
            'Uzay ve Gökyüzü' => ['uzay', 'gökyüzü', 'gözlem'],
            'Okyanuslar ve Ormanlar' => ['okyanus', 'orman', 'iklim'],
        ];
        $categoryNotes = [
            'Bilimsel Keşifler' => ['Bilimsel sonuçlar, tek bir gözlemden çok farklı ölçümlerin ve tekrarların birleşmesiyle güçlenir.', 'Bir açıklamayı değerlendirirken yönteme, örnekleme ve belirsizlik payına bakmak gerekir.', 'Yeni araçlar daha önce görünmeyen ayrıntıları ortaya çıkarır; yorumların kanıtlarla karşılaştırılması önemini korur.'],
            'Tarih' => ['Tarihçiler yazılı belgeleri, maddi kalıntıları ve sözlü anlatıları bağlamları içinde inceler.', 'Tek bir kaynak dönemin tamamını temsil etmeyebilir; farklı kayıtları karşılaştırmak daha dengeli bir tablo sunar.', 'Geçmişi bugünün kavramlarıyla okumak yerine dönemin koşullarını anlamaya çalışmak gerekir.'],
            'Psikoloji' => ['Psikoloji araştırmaları davranış ve zihinsel süreçleri gözlem, deney ve görüşmelerle inceler.', 'Bir araştırmanın sonucunu değerlendirirken katılımcı sayısı, yöntem ve tekrar edilebilirlik önemlidir.', 'Genel eğilimler bireylerin tamamını açıklamaz; bağlam ve kişisel farklılıklar dikkate alınmalıdır.'],
            'İlginç Bilgiler' => ['Doğadaki örüntüler çoğu zaman çevre koşulları ve canlılar arasındaki ilişkilerle birlikte ortaya çıkar.', 'Şaşırtıcı bir gözlem, mekanizmayı anlamak için başlangıç sorusu olabilir.', 'Ayrıntıyı güvenilir kaynaklarla kontrol etmek, ilginç bilgiyi sağlam bilgiye dönüştürür.'],
            'İnsan ve Evren' => ['Kozmik ölçekte uzaklık ve zaman, günlük deneyimimizin sınırlarını aşar.', 'Gökbilimciler ışığı ve diğer ölçümleri kullanarak uzak cisimlerin özelliklerini araştırır.', 'Bilimsel modeller yeni veriler geldikçe sınanır ve gerekirse güncellenir.'],
            'Uzay ve Gökyüzü' => ['Gökyüzü gözlemi için tarih, saat, konum ve hava koşullarını not etmek yararlıdır.', 'Çıplak gözle görülen olaylar dürbün veya teleskopla daha ayrıntılı incelenebilir.', 'Güneş gözlemlerinde uygun filtre kullanılmadan doğrudan bakmak tehlikelidir.'],
            'Okyanuslar ve Ormanlar' => ['Okyanuslar ve ormanlar iklim, su döngüsü ve canlı çeşitliliğiyle iç içe çalışan sistemlerdir.', 'Ekosistemleri incelerken yerel koşullar ve uzun dönemli ölçümler birlikte değerlendirilmelidir.', 'Koruma kararları, güvenilir saha verileri ve bölge topluluklarının deneyimiyle desteklenmelidir.'],
        ];

        $articleRows = [];
        foreach ($topics as $categoryName => $titles) {
            foreach ($titles as $title) {
                $articleRows[] = [$categoryName, $title];
            }
        }

        $commentTexts = [
            'Bu konuyu ilk kez bu kadar anlaşılır bir sırayla okudum; özellikle gözlem kısmı aklımda kaldı.',
            'Kaynakları ayrıca incelemek için not aldım. Bir sonraki yazıda yöntemin ayrıntıları da ilginç olabilir.',
            'Gündelik hayatta fark etmediğim bir ayrıntıya dikkatimi çekti, teşekkürler.',
            'Başlangıç seviyesindeki okurlar için güzel bir çerçeve sunuyor.',
            'Bu konuyu başka bir örnekle karşılaştırınca daha iyi anladım.',
            'Yazıdaki açıklama, merak ettiğim soruyu araştırmaya başlamamı sağladı.',
            'Özellikle kavramların sade anlatılması okumayı kolaylaştırdı.',
            'Bu başlık hakkında daha fazla kaynak önerisi görmek isterim.',
            'Konuya farklı açılardan bakmak için iyi bir başlangıç olmuş.',
            'Anlatılanları okurken kendi gözlem notlarımı da ekledim.',
            'Bu bilgiyi arkadaşlarımla paylaşacağım; açıklama oldukça açık.',
            'Bir sonraki adımda bu alandaki yeni araştırmaları da okumak isterim.',
            'Evet, örnekteki ayrıntı konuyu daha anlaşılır hale getiriyor.',
            'Ben de benzer bir gözlem yapmıştım; bağlantıyı şimdi daha iyi kurdum.',
            'Sorunun nasıl araştırılabileceğini anlatmanız özellikle yararlı.',
            'Kaynak kontrolüyle ilgili hatırlatma çok yerinde olmuş.',
            'Bu açıklama, önceki yorumdaki soruma da cevap verdi.',
            'Konunun günlük yaşamla bağını görmek güzeldi.',
            'Farklı görüşleri de okuyup karşılaştırmak için iyi bir başlangıç.',
            'Bu başlık için kısa bir okuma listesi hazırlanırsa harika olur.',
        ];

        $posts = collect();
        foreach (array_slice($articleRows, 0, 100) as $index => [$categoryName, $title]) {
            $category = $categories->get($categoryName);
            $author = $authors->get($index);
            $notes = $categoryNotes[$categoryName];
            $excerpt = $title.'. '.$notes[$index % count($notes)];
            $body = "## {$title}\n\n{$title}, {$categoryName} alanındaki temel sorulardan birine odaklanır. Konuyu anlamak için önce kavramları ayırmak, sonra gözlem ve açıklama arasındaki bağı kurmak yararlıdır.\n\n";
            $body .= $notes[0]."\n\n".$notes[1]."\n\n".$notes[2]."\n\n";
            $body .= 'Okurken şu soruları düşünün: Hangi kanıt bu açıklamayı destekliyor? Başka hangi yorumlar mümkün? Yeni bir gözlem mevcut fikri nasıl değiştirebilir? Bu sorular, bilgiyi ezberlemek yerine araştırma sürecini anlamaya yardımcı olur. GreenLife yazıları genel bilgilendirme amacı taşır; ayrıntılı çalışma için yazıdaki kaynakları ve uzman kurumların güncel yayınlarını inceleyin.';
            $post = Post::updateOrCreate(['slug' => Str::slug($title)], [
                'user_id' => $author->id,
                'category_id' => $category->id,
                'title' => $title,
                'excerpt' => $excerpt,
                'body' => $body,
                'tags' => $categoryTags[$categoryName],
                'status' => 'published',
                'views' => 60 + (($index * 137) % 4200),
                'meta_title' => Str::limit($title.' | GreenLife', 180, ''),
                'meta_description' => Str::limit($excerpt, 300, ''),
                'published_at' => now()->subDays(($index * 13) % 700)->setTime(9 + ($index % 9), ($index * 7) % 60),
            ]);
            $post->categories()->sync([$category->id]);
            $posts->push($post);

            $rootComments = [];
            for ($commentIndex = 0; $commentIndex < 20; $commentIndex++) {
                $reader = $readers->get(($index * 20 + $commentIndex) % 100);
                $isReply = $commentIndex >= 12;
                $parent = $isReply ? $rootComments[$commentIndex - 12] : null;
                $marker = sprintf('demo_seed:%03d:%02d', $index + 1, $commentIndex + 1);
                $comment = Comment::updateOrCreate(
                    ['post_id' => $post->id, 'moderation_reason' => $marker],
                    [
                        'user_id' => $reader->id,
                        'parent_id' => $parent?->id,
                        'body' => $commentTexts[$commentIndex],
                        'approved' => true,
                        'moderation_status' => 'approved',
                        'moderation_score' => 0,
                        'is_hidden' => false,
                    ],
                );
                if (! $isReply) {
                    $rootComments[] = $comment;
                }
            }
        }

        $samplePost = $posts->first();
        if ($samplePost) {
            $samplePost->update(['series_id' => null, 'series_order' => null]);
            PostTranslation::updateOrCreate(['post_id' => $samplePost->id, 'locale' => 'en'], [
                'title' => 'How a microscope made invisible life visible',
                'excerpt' => 'An introduction to observation and microscopic life.',
                'body' => 'Microscopes expanded the world people could observe. Careful preparation, repeated viewing, and comparison help researchers describe structures and living organisms that cannot be seen unaided.',
                'tags' => ['science', 'microscope', 'observation'],
            ]);
            PostReference::updateOrCreate(['post_id' => $samplePost->id, 'url' => 'https://www.britannica.com/technology/microscope'], [
                'source_name' => 'Encyclopaedia Britannica',
                'title' => 'Microscope',
                'quote' => 'Further background on the instrument and its development.',
                'position' => 0,
            ]);

            $series = ArticleSeries::updateOrCreate(['slug' => 'evreni-kesfet'], [
                'user_id' => $editor->id,
                'title' => 'Evreni Keşfet',
                'description' => 'Gökyüzü, gezegenler ve insanın evrendeki yeri üzerine yazı dizisi.',
            ]);
            $posts->filter(fn (Post $post) => in_array($post->category_id, $categories->only(['İnsan ve Evren', 'Uzay ve Gökyüzü'])->pluck('id')->all(), true))
                ->take(3)->values()->each(fn (Post $post, int $order) => $post->update(['series_id' => $series->id, 'series_order' => $order + 1]));

            $poll = $samplePost->poll()->updateOrCreate([], [
                'question' => 'Mikroskobik yaşamı gözlemlemek için hangi örneği seçerdin?',
                'options' => ['Su damlası', 'Yaprak yüzeyi', 'Toprak örneği'],
                'is_active' => true,
            ]);
            $poll->votes()->firstOrCreate(['user_id' => $readers->first()->id], ['option_index' => 0]);
            $readers->first()->following()->syncWithoutDetaching([$authors->first()->id]);
            PointEvent::updateOrCreate(['user_id' => $readers->first()->id, 'event_key' => 'seed.community'], ['points' => 3, 'reason' => 'Örnek topluluk katkıları']);
            $readers->first()->update(['points' => max(3, $readers->first()->points)]);
            $readers->first()->badges()->syncWithoutDetaching([Badge::where('code', 'ilk-adim')->value('id')]);

            if (ReadingEvent::count() < 72) {
                for ($index = 0; $index < 72; $index++) {
                    ReadingEvent::firstOrCreate([
                        'post_id' => $posts->get($index % $posts->count())->id,
                        'user_id' => $index % 3 === 0 ? $readers->first()->id : null,
                        'viewed_at' => now()->subDays($index % 28)->setTime(($index * 7) % 24, ($index * 13) % 60),
                    ]);
                }
            }

            if (! AuditLog::where('action', 'seed.initialized')->exists()) {
                AuditLog::create(['actor_id' => $admin->id, 'action' => 'seed.initialized', 'subject_type' => Post::class, 'subject_id' => $samplePost->id, 'after' => ['message' => 'Örnek denetim kaydı'], 'ip_address' => '127.0.0.1']);
            }
        }

        foreach ([
            [12, 27, 1831, 'HMS Beagle keşif yolculuğuna çıktı', 'Charles Darwin’in de katıldığı gemi keşif için denize açıldı.', 'https://www.darwinproject.ac.uk/'],
            [12, 27, 1968, 'Apollo 8 Dünya’ya döndü', 'Apollo 8 mürettebatı Ay çevresindeki görevinin ardından Dünya’ya döndü.', 'https://www.nasa.gov/'],
            [10, 4, 1957, 'Sputnik 1 fırlatıldı', 'Sputnik 1, uzay araştırmaları tarihinde önemli bir dönüm noktasıdır.', 'https://www.nasa.gov/'],
            [1, 15, 2001, 'Wikipedia yayına başladı', 'Gönüllüler tarafından geliştirilen çevrim içi ansiklopedi hizmete açıldı.', 'https://www.britannica.com/topic/Wikipedia'],
        ] as [$month, $day, $year, $title, $description, $source]) {
            HistoricalEvent::firstOrCreate(['month' => $month, 'day' => $day, 'year' => $year], ['title' => $title, 'description' => $description, 'source_url' => $source]);
        }
    }

    private function seedUser(string $email, string $name, string $username, string $password, string $role, string $bio): User
    {
        $user = User::updateOrCreate(['email' => $email], [
            'name' => $name,
            'username' => $username,
            'password' => $this->passwordHashes[$password] ??= Hash::make($password),
            'role' => $role,
            'bio' => $bio,
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();

        return $user;
    }
}
