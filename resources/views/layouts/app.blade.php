<!doctype html>
<html lang="{{ app()->getLocale() }}" data-theme="light">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#f4f1e9" id="theme-color-meta">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <meta name="push-key-url" content="{{ route('push.key') }}">
    <meta name="push-subscribe-url" content="{{ route('push.subscribe') }}">
    <link rel="alternate" type="application/rss+xml" title="GreenLife RSS" href="{{ route('feed.rss') }}">
    @php($siteSettings = \App\Models\SiteSetting::values())
    <meta name="description" content="@yield('meta_description', $siteSettings['seo_description'] ?? 'GreenLife — Keşif ve Bilgi. Bilim, tarih, psikoloji, uzay ve doğadan ilham veren yazılar.')">
    <title>@yield('title', (($siteSettings['seo_title'] ?? '') ?: (($siteSettings['site_name'] ?? 'GreenLife').' — Keşif ve Bilgi')))</title>
    @vite(['resources/css/app.css', 'resources/css/reading.css', 'resources/css/discovery.css', 'resources/css/workflow.css', 'resources/css/site.css', 'resources/css/enhancements.css', 'resources/css/parity.css', 'resources/js/app.js'])
</head>
<body @class([
    'app-shell',
    'homepage-shell' => request()->routeIs('home'),
    'admin-shell' => str_starts_with(request()->route()?->getName() ?? '', 'admin.'),
    'auth-shell' => request()->routeIs('login', 'register', 'login.two-factor'),
    'article-shell' => request()->routeIs('post.show'),
    'content-shell' => request()->routeIs('category', 'tag', 'search', 'archive', 'series.show', 'history.today'),
])>
<div class="topline"><div class="wrap topline-inner"><span>Merak ettiğin her şey için küçük bir pencere.</span><span>Keşfet · Öğren · Paylaş</span></div></div>
<header class="site-header"><div class="wrap nav-row">
    <a class="brand" href="{{ route('home') }}"><span class="brand-mark">G</span><span>green<span class="brand-life">life</span><small>KEŞİF VE BİLGİ</small></span></a>
    <button class="menu-toggle" type="button" aria-label="Menüyü aç" onclick="document.body.classList.toggle('menu-open')">☰</button>
    <nav class="main-nav" aria-label="Ana gezinme">
        <a href="{{ route('home') }}">{{ __('ui.home') }}</a><a href="{{ route('home') }}#yazilar">{{ __('ui.stories') }}</a><a href="{{ route('home') }}#kesif">{{ __('ui.discover') }}</a><a href="{{ route('history.today') }}">Bugün tarihte</a><a href="{{ route('about') }}">Hakkımızda</a><a href="{{ route('contact.create') }}">İletişim</a>
    </nav>
    <div class="nav-actions">
        <button class="icon-button theme-toggle" id="theme-toggle" type="button" aria-label="Temayı değiştir" title="Temayı değiştir">◐</button>
        @auth
            <details class="account-menu"><summary><span class="account-menu-avatar">{{ mb_substr(auth()->user()->name, 0, 1) }}</span><span>{{ explode(' ', auth()->user()->name)[0] }}</span><b>⌄</b></summary><div class="account-menu-panel">
                <div class="account-menu-heading"><b>{{ auth()->user()->name }}</b><small>{{ auth()->user()->email }}</small></div>
                @if(auth()->user()->hasRole('admin','editor','author'))<a href="{{ route('admin.index') }}">{{ __('ui.management') }} <span>↗</span></a>@endif
                @if(auth()->user()->hasRole('admin','editor'))<a href="{{ route('admin.analytics') }}">Analitik <span>↗</span></a><a href="{{ route('admin.moderation') }}">Yorum kuyruğu <span>↗</span></a>@endif
                <a href="{{ route('notifications') }}">{{ __('ui.notifications') }} @if(auth()->user()->unreadNotifications()->count())<span>({{ auth()->user()->unreadNotifications()->count() }})</span>@endif</a><a href="{{ route('announcements.index') }}">Duyurular</a>
                <a href="{{ route('community.submit') }}">{{ __('ui.suggest') }}</a><a href="{{ route('account.settings') }}">Hesap ve tercihler</a>
                <form method="post" action="{{ route('logout') }}">@csrf<button>{{ __('ui.logout') }} <span>↗</span></button></form>
            </div></details>
        @else
            <a class="nav-login" href="{{ route('login') }}">{{ __('ui.login') }}</a><a class="button button-small" href="{{ route('register') }}">{{ __('ui.join') }} <span>↗</span></a>
        @endauth
        <form method="post" action="{{ route('locale.update', app()->getLocale()==='tr'?'en':'tr') }}" class="locale-switch">@csrf<button class="text-button" aria-label="{{ __('ui.language') }}">{{ app()->getLocale()==='tr'?'EN':'TR' }}</button></form>
    </div>
</div></header>
<main>
    @if(session('success'))<div class="wrap alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="wrap alert-error">{{ $errors->first() }}</div>@endif
    @if(str_starts_with(request()->route()?->getName() ?? '', 'admin.'))
        <nav class="studio-nav" aria-label="Yönetim menüsü"><div class="wrap studio-nav-inner">
            <a href="{{ route('admin.index') }}" @if(request()->routeIs('admin.index')) aria-current="page" @endif>Stüdyo</a><a href="{{ route('admin.calendar') }}" @if(request()->routeIs('admin.calendar')) aria-current="page" @endif>Takvim</a><a href="{{ route('admin.media') }}" @if(request()->routeIs('admin.media')) aria-current="page" @endif>Medya</a>
            @if(auth()->user()->hasRole('admin','editor'))<a href="{{ route('admin.analytics') }}" @if(request()->routeIs('admin.analytics')) aria-current="page" @endif>Analitik</a><a href="{{ route('admin.moderation') }}" @if(request()->routeIs('admin.moderation')) aria-current="page" @endif>Yorumlar</a><a href="{{ route('admin.audit') }}" @if(request()->routeIs('admin.audit')) aria-current="page" @endif>Denetim</a><a href="{{ route('admin.integrations') }}" @if(request()->routeIs('admin.integrations')) aria-current="page" @endif>Entegrasyonlar</a><a href="{{ route('admin.newsletter.index') }}" @if(request()->routeIs('admin.newsletter.index')) aria-current="page" @endif>Bülten</a><a href="{{ route('admin.contact.index') }}" @if(request()->routeIs('admin.contact.index')) aria-current="page" @endif>İletişim</a><a href="{{ route('admin.settings') }}" @if(request()->routeIs('admin.settings')) aria-current="page" @endif>Ayarlar</a><a href="{{ route('admin.exception-logs') }}" @if(request()->routeIs('admin.exception-logs')) aria-current="page" @endif>Hata kayıtları</a><a href="{{ route('admin.announcements.index') }}" @if(request()->routeIs('admin.announcements.*')) aria-current="page" @endif>Duyurular</a>@endif
        </div></nav>
    @endif
    @yield('content')
</main>
@if(request()->routeIs('home'))
    <footer class="site-footer mag-footer"><div class="mag-wrap"><div class="mag-footer-main"><a class="brand footer-brand" href="{{ route('home') }}"><span class="brand-mark">G</span><span>green<span class="brand-life">life</span><small>KEŞİF VE BİLGİ</small></span></a><p>Merak, dünyayı daha yakından görmenin başlangıcıdır. Bilimden tarihe, doğadan evrene uzanan bir keşif alanı.</p><div class="mag-footer-links"><a href="{{ route('home') }}#kesif">Keşif alanları</a><a href="{{ route('home') }}#yazilar">Son yazılar</a><a href="{{ route('history.today') }}">Bugün tarihte</a><a href="{{ route('feed.rss') }}">RSS</a></div></div><div class="mag-footer-bottom"><span>© {{ date('Y') }} GreenLife · Keşif ve Bilgi</span><div><a href="{{ route('feedback.create') }}">Geri bildirim</a><a href="{{ route('sitemap') }}">Site haritası</a></div></div></div></footer>
@else
    <footer class="site-footer"><div class="wrap footer-row"><a class="brand footer-brand" href="{{ route('home') }}"><span class="brand-mark">G</span><span>green<span class="brand-life">life</span><small>KEŞİF VE BİLGİ</small></span></a><p>Merak, dünyayı daha yakından görmenin başlangıcıdır.</p><a href="{{ route('feedback.create') }}">Geri bildirim / hata bildir</a><a href="{{ route('history.today') }}">Bugün tarihte</a><a href="{{ route('sitemap') }}">Site haritası</a><span>© {{ date('Y') }} GreenLife</span></div></footer>
@endif
<div class="privacy-shortcuts"><a href="{{ route('about') }}">Hakkımızda</a><a href="{{ route('contact.create') }}">İletişim</a><a href="{{ route('privacy') }}">Gizlilik ve çerez bilgilendirmesi</a><button id="cookie-settings-open" type="button">Çerez tercihleri</button></div>
<section class="cookie-consent" id="cookie-consent" hidden aria-labelledby="cookie-consent-title"><div class="cookie-consent-copy"><p class="eyebrow">GİZLİLİK TERCİHLERİ</p><h2 id="cookie-consent-title">Çerez ve depolama tercihleri</h2><p>GreenLife oturum ve güvenlik için gerekli teknik depolamayı kullanır. Şu anda analiz veya pazarlama izleyicisi çalıştırmıyoruz. <a href="{{ route('privacy') }}">Aydınlatma metnini okuyun.</a></p><details><summary>Tercihleri ayrıntılandır</summary><label><input type="checkbox" checked disabled> Gerekli depolama (her zaman açık)</label><label><input type="checkbox" id="consent-analytics"> Analiz (şu anda kullanılmıyor)</label><label><input type="checkbox" id="consent-marketing"> Pazarlama (şu anda kullanılmıyor)</label></details><p id="consent-storage-error" role="status"></p></div><div class="cookie-consent-actions"><button class="reader-tool" id="cookie-essential" type="button">Yalnızca gerekli</button><button class="button" id="cookie-save" type="button">Tercihlerimi kaydet</button><button class="button button-muted" id="cookie-accept-all" type="button">Tümünü kabul et</button></div></section>
<script>
const savedTheme=localStorage.getItem('greenlife-theme')||'light';document.documentElement.dataset.theme=savedTheme;
document.getElementById('theme-toggle')?.addEventListener('click',()=>{const next=document.documentElement.dataset.theme==='light'?'dark':'light';document.documentElement.dataset.theme=next;localStorage.setItem('greenlife-theme',next)});
const themeMeta=document.getElementById('theme-color-meta');const syncThemeMeta=()=>{if(themeMeta)themeMeta.content=document.documentElement.dataset.theme==='dark'?'#17191a':'#f4f1e9'};syncThemeMeta();document.getElementById('theme-toggle')?.addEventListener('click',syncThemeMeta);
if('serviceWorker' in navigator){window.addEventListener('load',()=>navigator.serviceWorker.register('/sw.js').catch(()=>{}));}
</script>
@stack('scripts')
</body></html>
