# GreenLife SQL dump -> Türkçe tanımlayıcı dönüşümü
# Veri ve ilişkiler korunur; yalnızca şema tanımlayıcıları Türkçe karşılıklarına çevrilir.

$ErrorActionPreference = 'Stop'
$path = 'greenlife.sql'
$raw = [System.IO.File]::ReadAllText($path, [System.Text.Encoding]::UTF8)

$tableMap = @{
    'announcement_user'        = 'duyuru_kullanici'
    'api_tokens'               = 'api_anahtarlari'
    'article_series'           = 'yazi_dizileri'
    'audit_logs'               = 'denetim_kayitlari'
    'author_follows'           = 'yazar_takipcileri'
    'badge_user'               = 'rozet_kullanicisi'
    'badges'                   = 'rozetler'
    'cache'                    = 'onbellek'
    'cache_locks'              = 'onbellek_kilitleri'
    'categories'               = 'kategoriler'
    'category_post'            = 'kategori_yazisi'
    'comment_reactions'        = 'yorum_tepkileri'
    'comment_reports'          = 'yorum_bildirimleri'
    'comments'                 = 'yorumlar'
    'community_submissions'    = 'topluluk_basvurulari'
    'contact_messages'         = 'iletisim_mesajlari'
    'exception_logs'           = 'hata_kayitlari'
    'failed_jobs'              = 'basarisiz_gorevler'
    'feedback_reports'         = 'geri_bildirimler'
    'historical_events'        = 'tarihi_olaylar'
    'job_batches'              = 'gorev_yigini_partileri'
    'jobs'                     = 'gorevler'
    'maintenance_windows'      = 'bakim_pencereleri'
    'media_assets'             = 'medya_varliklari'
    'migrations'               = 'veritabani_gocleri'
    'newsletter_subscriptions' = 'bulten_abonelikleri'
    'notifications'            = 'bildirimler'
    'password_reset_tokens'    = 'sifre_sifirlama_jetonlari'
    'point_events'             = 'puan_olaylari'
    'poll_votes'               = 'anket_oylari'
    'polls'                    = 'anketler'
    'post_gallery'             = 'yazi_galerisi'
    'post_reactions'           = 'yazi_tepkileri'
    'post_references'          = 'yazi_kaynaklari'
    'post_revisions'           = 'yazi_surumleri'
    'post_translations'        = 'yazi_cevirileri'
    'post_user'                = 'yazi_ortak_yazari'
    'posts'                    = 'yazilar'
    'push_subscriptions'       = 'anlik_bildirim_abonelikleri'
    'reading_events'           = 'okuma_olaylari'
    'security_events'          = 'guvenlik_olaylari'
    'sessions'                 = 'oturumlar'
    'site_announcements'       = 'site_duyurulari'
    'site_settings'            = 'site_ayarlari'
    'social_identities'        = 'sosyal_kimlikler'
    'users'                    = 'kullanicilar'
    'webhook_endpoints'        = 'webhook_uclari'
}

$columnMap = @{
    'id' = 'kimlik'; 'site_announcement_id' = 'site_duyurusu_kimligi'; 'user_id' = 'kullanici_kimligi'
    'read_at' = 'okunma_zamani'; 'dismissed_at' = 'kapatilma_zamani'; 'deleted_at' = 'silinme_zamani'
    'created_at' = 'olusturulma_zamani'; 'updated_at' = 'guncellenme_zamani'; 'name' = 'ad'
    'token_hash' = 'jeton_ozeti'; 'last_used_at' = 'son_kullanilma_zamani'; 'expires_at' = 'son_gecerlilik_zamani'
    'title' = 'baslik'; 'slug' = 'takma_ad'; 'description' = 'aciklama'; 'actor_id' = 'islem_yapan_kimligi'
    'action' = 'islem'; 'subject_type' = 'konu_turu'; 'subject_id' = 'konu_kimligi'; 'before' = 'oncesi'; 'after' = 'sonrasi'
    'ip_address' = 'ip_adresi'; 'follower_id' = 'takipci_kimligi'; 'author_id' = 'yazar_kimligi'; 'badge_id' = 'rozet_kimligi'
    'earned_at' = 'kazanilma_zamani'; 'code' = 'kod'; 'icon' = 'simge'; 'points_required' = 'gereken_puan'
    'key' = 'anahtar'; 'value' = 'deger'; 'expiration' = 'son_kullanma'; 'owner' = 'sahip'
    'category_id' = 'kategori_kimligi'; 'post_id' = 'yazi_kimligi'; 'comment_id' = 'yorum_kimligi'; 'reaction' = 'tepki'
    'reason' = 'neden'; 'details' = 'ayrintilar'; 'status' = 'durum'; 'reviewed_by' = 'inceleyen_kimlik'
    'reviewed_at' = 'incelenme_zamani'; 'parent_id' = 'ust_yorum_kimligi'; 'quoted_comment_id' = 'alintilanan_yorum_kimligi'
    'body' = 'icerik'; 'approved' = 'onayli'; 'is_pinned' = 'sabitlendi'; 'is_best' = 'en_iyi'
    'moderation_status' = 'denetim_durumu'; 'moderation_reason' = 'denetim_nedeni'; 'moderation_score' = 'denetim_puani'
    'is_hidden' = 'gizli'; 'gif_url' = 'gif_adresi'; 'type' = 'tur'; 'editor_note' = 'editor_notu'
    'email' = 'eposta'; 'subject' = 'konu'; 'message' = 'mesaj'; 'admin_reply' = 'yonetici_yaniti'
    'replied_by' = 'yanitlayan_kimlik'; 'replied_at' = 'yanitlanma_zamani'; 'exception_class' = 'istisna_sinifi'
    'route_name' = 'rota_adi'; 'method' = 'yontem'; 'path' = 'yol'; 'trace' = 'iz'; 'is_resolved' = 'cozuldu'
    'resolved_by' = 'cozen_kimlik'; 'resolved_at' = 'cozulme_zamani'; 'uuid' = 'benzersiz_kod'; 'connection' = 'baglanti'
    'queue' = 'kuyruk'; 'payload' = 'yuk'; 'exception' = 'istisna'; 'failed_at' = 'basarisiz_zaman'
    'month' = 'ay'; 'day' = 'gun'; 'year' = 'yil'; 'source_url' = 'kaynak_adresi'; 'total_jobs' = 'toplam_gorev'
    'pending_jobs' = 'bekleyen_gorev'; 'failed_jobs' = 'basarisiz_gorev'; 'failed_job_ids' = 'basarisiz_gorev_kimlikleri'
    'options' = 'secenekler'; 'cancelled_at' = 'iptal_zamani'; 'finished_at' = 'bitirme_zamani'; 'attempts' = 'deneme_sayisi'
    'reserved_at' = 'rezerve_zamani'; 'available_at' = 'kullanilabilir_zaman'; 'created_by' = 'olusturan_kimlik'
    'starts_at' = 'baslama_zamani'; 'ends_at' = 'bitis_zamani'; 'is_active' = 'aktif'; 'original_name' = 'ozgun_ad'
    'mime_type' = 'mime_turu'; 'size' = 'boyut'; 'alt_text' = 'alternatif_metin'; 'migration' = 'goc'
    'batch' = 'yiigin'; 'verification_token_hash' = 'dogrulama_jetonu_ozeti'; 'verification_sent_at' = 'dogrulama_gonderilme_zamani'
    'verified_at' = 'dogrulanma_zamani'; 'unsubscribe_token_hash' = 'abonelikten_cikma_jetonu_ozeti'; 'unsubscribed_at' = 'abonelikten_cikilma_zamani'
    'notifiable_type' = 'bildirilebilir_turu'; 'notifiable_id' = 'bildirilebilir_kimligi'; 'data' = 'veri'; 'token' = 'jeton'
    'event_key' = 'olay_anahtari'; 'points' = 'puan'; 'poll_id' = 'anket_kimligi'; 'option_index' = 'secenek_sirasi'
    'question' = 'soru'; 'media_asset_id' = 'medya_varligi_kimligi'; 'position' = 'sira'; 'source_name' = 'kaynak_adi'
    'url' = 'adres'; 'quote' = 'alinti'; 'edited_by' = 'duzenleyen_kimlik'; 'excerpt' = 'ozet'; 'tags' = 'etiketler'
    'change_note' = 'degisiklik_notu'; 'locale' = 'dil'; 'series_id' = 'dizi_kimligi'; 'cover_image' = 'kapak_gorseli'
    'views' = 'goruntulenmeler'; 'published_at' = 'yayinlanma_zamani'; 'shares' = 'paylasimlar'; 'submitted_at' = 'gonderilme_zamani'
    'scheduled_for' = 'planlanma_zamani'; 'preview_token' = 'onizleme_jetonu'; 'series_order' = 'dizi_sirasi'
    'meta_title' = 'seo_baslik'; 'meta_description' = 'seo_aciklama'; 'endpoint' = 'uc_noktasi'
    'endpoint_hash' = 'uc_noktasi_ozeti'; 'public_key' = 'genel_anahtar'; 'auth_token' = 'kimlik_jetonu'
    'content_encoding' = 'icerik_kodlamasi'; 'viewed_at' = 'goruntulenme_zamani'; 'event' = 'olay'
    'user_agent' = 'kullanici_temsilcisi'; 'last_activity' = 'son_etkinlik'; 'action_url' = 'eylem_adresi'
    'action_text' = 'eylem_metni'; 'audience_role' = 'hedef_rol'; 'push_enabled' = 'anlik_bildirim_etkin'
    'push_sent_at' = 'anlik_bildirim_gonderilme_zamani'; 'provider' = 'saglayici'; 'provider_user_id' = 'saglayici_kullanici_kimligi'
    'email_verified_at' = 'eposta_dogrulanma_zamani'; 'password' = 'sifre'; 'role' = 'rol'; 'remember_token' = 'beni_hatirla_jetonu'
    'username' = 'kullanici_adi'; 'avatar_path' = 'avatar_yolu'; 'bio' = 'biyografi'; 'social_links' = 'sosyal_bagintilar'
    'notification_preferences' = 'bildirim_tercihleri'; 'two_factor_secret' = 'iki_adim_anahtari'
    'two_factor_recovery_codes' = 'iki_adim_kurtarma_kodlari'; 'two_factor_confirmed_at' = 'iki_adim_onaylanma_zamani'
    'daily_reading_goal' = 'gunluk_okuma_hedefi'; 'weekly_reading_goal' = 'haftalik_okuma_hedefi'
    'secret' = 'gizli_anahtar'; 'events' = 'olaylar'
}

$new = $raw

# 1) Tablo adlarını içeren DDL/DML ifadeleri
foreach ($k in $tableMap.Keys) {
    $v = $tableMap[$k]
    $new = $new.Replace("CREATE TABLE ``$k``", "CREATE TABLE ``$v``")
    $new = $new.Replace("DROP TABLE IF EXISTS ``$k``", "DROP TABLE IF EXISTS ``$v``")
    $new = $new.Replace("INSERT INTO ``$k``", "INSERT INTO ``$v``")
    $new = $new.Replace("REFERENCES ``$k``", "REFERENCES ``$v``")
}

# 2) Tüm sütun/sütun-referansları
foreach ($k in $columnMap.Keys) {
    $new = $new.Replace("``$k``", "``" + $columnMap[$k] + "``")
}

# 3) Index ve constraint adlarını (index adları TABLO_KOLON_KOLON_turu kalıbında olur)
#    Ad içindeki tablo önekini ve kolon parçalarını Türkçe karşılıklarıyla değiştir.
$replaceName = {
    param([string]$name)

    # Önce tam tablo öneklerini (en uzun eşleşme) değiştir.
    $result = $name
    $tableKeys = $tableMap.Keys | Sort-Object Length -Descending
    foreach ($k in $tableKeys) {
        if ($result.StartsWith($k + '_')) {
            $result = $tableMap[$k] + $result.Substring($k.Length)
            break
        }
    }

    # Kolon adlarını kelime sınırına göre değiştir: '_' ile ayrılmış parçaları
    # en uzun kolon adından başlayarak eşleştir.
    $colKeys = $columnMap.Keys | Sort-Object Length -Descending
    $segments = $result -split '_'
    $i = 0
    $out = @()
    while ($i -lt $segments.Count) {
        $matched = $false
        foreach ($len in ($colKeys | ForEach-Object { $_.Split('_').Count } | Sort-Object -Unique -Descending)) {
            if ($i + $len -gt $segments.Count) { continue }
            $candidate = ($segments[$i..($i + $len - 1)] -join '_')
            if ($columnMap.ContainsKey($candidate)) {
                $out += $columnMap[$candidate]
                $i += $len
                $matched = $true
                break
            }
        }
        if (-not $matched) {
            $out += $segments[$i]
            $i++
        }
    }

    return ($out -join '_')
}

$new = [regex]::Replace($new, '`([a-z0-9_]+)`', {
    param($m)
    $n = $m.Groups[1].Value
    $translated = & $replaceName $n
    return "``$translated``"
})

[System.IO.File]::WriteAllText($path, $new, (New-Object System.Text.UTF8Encoding($false)))
Write-Output 'OK'