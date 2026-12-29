<!doctype html>
<html lang="{{ app()->getLocale() }}" data-theme="light" data-palette="forest">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#f4f1e9" id="theme-color-meta">
    <link rel="icon" type="image/svg+xml" href="{{ asset('icon.svg') }}">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <meta name="push-key-url" content="{{ route('push.key') }}">
    <meta name="push-subscribe-url" content="{{ route('push.subscribe') }}">
    <link rel="alternate" type="application/rss+xml" title="GreenLife RSS" href="{{ route('feed.rss') }}">
    @php($siteSettings = \App\Models\SiteSetting::values())
    <meta name="description" content="@yield('meta_description', $siteSettings['seo_description'] ?? __('ui.meta_description'))">
    <title>@yield('title', (($siteSettings['seo_title'] ?? '') ?: (($siteSettings['site_name'] ?? 'GreenLife').' — '.__('ui.site_title'))))</title>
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
<div class="topline"><div class="wrap topline-inner"><span>{{ __('ui.topline') }}</span><span>{{ __('ui.topline_tags') }}</span></div></div>
<header class="site-header"><div class="wrap nav-row">
    <a class="brand" href="{{ route('home') }}"><span class="brand-mark">G</span><span>green<span class="brand-life">life</span><small>{{ __('ui.brandline') }}</small></span></a>
    <button class="menu-toggle" type="button" aria-label="{{ __('ui.menu_open') }}" data-open-label="{{ __('ui.menu_open') }}" data-close-label="{{ __('ui.menu_close') }}" aria-expanded="false" aria-controls="main-navigation"><x-icon name="menu" size="22" /></button>
    <nav class="main-nav" id="main-navigation" aria-label="{{ __('ui.nav_label') }}">
        <a href="{{ route('home') }}">{{ __('ui.home') }}</a><a href="{{ route('home') }}#yazilar">{{ __('ui.stories') }}</a><a href="{{ route('home') }}#kesif">{{ __('ui.discover') }}</a><a href="{{ route('history.today') }}">{{ __('ui.today') }}</a><a href="{{ route('about') }}">{{ __('ui.about') }}</a><a href="{{ route('contact.create') }}">{{ __('ui.contact') }}</a>
    </nav>
    <div class="nav-actions">
        <div class="header-tools" aria-label="{{ __('ui.tools_label') }}">
            <details class="header-tool header-search">
                <summary class="header-tool-trigger" aria-label="{{ __('ui.search_label') }}" title="{{ __('ui.search_label') }}"><x-icon name="search" /><span class="header-tool-label">{{ __('ui.search') }}</span></summary>
                <div class="header-tool-popover header-search-popover">
                    <p class="header-tool-heading">{{ __('ui.search_heading') }}</p>
                    @include('blog.partials.search-form')
                </div>
            </details>
            <button class="header-tool-trigger" id="discovery-compass-toggle" type="button" aria-label="{{ __('ui.compass') }}" aria-haspopup="dialog" aria-controls="discovery-compass-dialog" aria-expanded="false"><x-icon name="compass" /><span class="header-tool-label">{{ __('ui.compass') }}</span></button>
            <button class="header-tool-trigger" id="saved-posts-toggle" type="button" aria-label="{{ __('ui.saved') }}" aria-haspopup="dialog" aria-controls="saved-posts-dialog" aria-expanded="false"><x-icon name="bookmark" /><span class="header-tool-label">{{ __('ui.saved') }}</span><span class="saved-count" id="saved-posts-count" aria-hidden="true" hidden>0</span></button>
            <details class="header-tool header-settings">
                <summary class="header-tool-trigger" aria-label="{{ __('ui.settings') }}" title="{{ __('ui.settings') }}"><x-icon name="settings" /><span class="header-tool-label">{{ __('ui.settings') }}</span></summary>
                <div class="header-tool-popover header-settings-popover">
                    <div class="header-tool-section">
                        <p class="header-tool-heading">{{ __('ui.appearance') }}</p>
                        <button class="header-menu-item" id="theme-toggle" type="button" aria-label="{{ __('ui.switch_dark') }}" data-light-label="{{ __('ui.switch_light') }}" data-dark-label="{{ __('ui.switch_dark') }}"><span data-theme-icon="light" hidden><x-icon name="sun" size="18" /></span><span data-theme-icon="dark"><x-icon name="moon" size="18" /></span><span>{{ __('ui.theme') }}</span><small>{{ __('ui.light_dark') }}</small></button>
                        <label class="header-palette-label" for="greenlife-palette">{{ __('ui.color_palette') }}</label>
                        <select class="header-palette-select" id="greenlife-palette"><option value="forest">{{ __('ui.forest') }}</option><option value="emerald">{{ __('ui.emerald') }}</option><option value="earth">{{ __('ui.earth') }}</option></select>
                        <button class="header-menu-item" id="theme-system" type="button">{{ __('ui.system') }}</button>
                    </div>
                    <div class="header-tool-section">
                        <p class="header-tool-heading">Dil</p>
                        <form method="post" action="{{ route('locale.update', app()->getLocale()==='tr'?'en':'tr') }}" class="locale-switch header-locale-switch">@csrf<button class="header-menu-item" type="submit" aria-label="{{ __('ui.language') }}"><x-icon name="language" size="18" /><span>{{ app()->getLocale()==='tr'?'English':'Türkçe' }}</span><small>{{ app()->getLocale()==='tr'?'EN':'TR' }}</small></button></form>
                    </div>
                    @auth
                        <div class="header-tool-section">
                            <p class="header-tool-heading">{{ __('ui.account') }}</p>
                            <a class="header-menu-item" href="{{ route('notifications') }}"><x-icon name="bell" size="18" /><span>{{ __('ui.notifications') }}</span><small>{{ auth()->user()->unreadNotifications()->count() }}</small></a>
                            <a class="header-menu-item" href="{{ route('account.settings') }}"><x-icon name="settings" size="18" /><span>{{ __('ui.account_settings') }}</span></a>
                        </div>
                    @endauth
                </div>
            </details>
        </div>
        @auth
            <details class="account-menu"><summary><span class="account-menu-avatar">{{ mb_substr(auth()->user()->name, 0, 1) }}</span><span>{{ explode(' ', auth()->user()->name)[0] }}</span><b>⌄</b></summary><div class="account-menu-panel">
                <div class="account-menu-heading"><b>{{ auth()->user()->name }}</b><small>{{ auth()->user()->email }}</small></div>
                @if(auth()->user()->hasRole('admin','editor','author'))<a href="{{ route('admin.index') }}">{{ __('ui.management') }} <span>↗</span></a>@endif
                @if(auth()->user()->hasRole('admin','editor'))<a href="{{ route('admin.analytics') }}">{{ __('ui.analytics') }} <span>↗</span></a><a href="{{ route('admin.moderation') }}">{{ __('ui.comment_queue') }} <span>↗</span></a>@endif
                <a href="{{ route('notifications') }}">{{ __('ui.notifications') }} @if(auth()->user()->unreadNotifications()->count())<span>({{ auth()->user()->unreadNotifications()->count() }})</span>@endif</a><a href="{{ route('announcements.index') }}">{{ __('ui.announcements') }}</a>
                <a href="{{ route('community.submit') }}">{{ __('ui.suggest') }}</a><a href="{{ route('account.settings') }}">{{ __('ui.preferences') }}</a>
                <form method="post" action="{{ route('logout') }}">@csrf<button>{{ __('ui.logout') }} <span>↗</span></button></form>
            </div></details>
        @else
            <a class="nav-login" href="{{ route('login') }}">{{ __('ui.login') }}</a><a class="button button-small" href="{{ route('register') }}">{{ __('ui.join') }} <span>↗</span></a>
        @endauth
    </div>
</div></header>
<dialog class="discovery-compass-dialog" id="discovery-compass-dialog" aria-labelledby="discovery-compass-title" data-endpoint="{{ route('discovery.compass') }}" data-loading="{{ __('ui.compass_loading') }}" data-empty="{{ __('ui.compass_empty') }}" data-success="{{ __('ui.compass_success') }}" data-error="{{ __('ui.compass_error') }}">
    <div class="discovery-compass-topline"><span><x-icon name="compass" size="18" /> {{ __('ui.compass_brand') }}</span><button class="dialog-close" type="button" data-dialog-close aria-label="{{ __('ui.close_compass') }}" autofocus><x-icon name="close" /></button></div>
    <h2 id="discovery-compass-title">{{ __('ui.compass_title') }}</h2>
    <p class="discovery-compass-intro">{{ __('ui.compass_intro') }}</p>
    <label class="compass-category-label" for="compass-category">{{ __('ui.category_select') }} <span>{{ __('ui.optional') }}</span></label>
    <select id="compass-category"><option value="">{{ __('ui.all_categories') }}</option></select>
    <button class="compass-spin-button" id="compass-spin" type="button"><x-icon name="compass" size="19" /> {{ __('ui.new_discovery') }}</button>
    <p class="compass-status" id="compass-status" role="status" aria-live="polite"></p>
    <a class="compass-result" id="compass-result" href="#" hidden>
        <span class="compass-result-media"><img id="compass-result-image" alt="" loading="lazy"><span class="compass-result-fallback"><x-icon name="leaf" size="34" /></span></span>
        <span class="compass-result-copy"><small id="compass-result-category"></small><strong id="compass-result-title"></strong><span id="compass-result-excerpt"></span><b>{{ __('ui.read_discovery') }} <i aria-hidden="true">↗</i></b></span>
    </a>
</dialog>
<dialog class="saved-posts-dialog" id="saved-posts-dialog" aria-labelledby="saved-posts-title" data-empty="{{ __('ui.saved_empty') }}" data-untitled="{{ __('ui.untitled') }}" data-remove-label="{{ __('ui.remove_saved') }}">
    <div class="saved-posts-heading"><div><p class="mag-eyebrow">{{ __('ui.saved_eyebrow') }}</p><h2 id="saved-posts-title">{{ __('ui.saved_title') }}</h2></div><button class="dialog-close" type="button" data-dialog-close aria-label="{{ __('ui.close_saved') }}" autofocus><x-icon name="close" /></button></div>
    <p class="saved-posts-note">{{ __('ui.saved_note') }}</p>
    <div class="saved-posts-list" id="saved-posts-list" aria-live="polite"></div>
</dialog>
<main>
    @if(session('success'))<div class="wrap alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="wrap alert-error">{{ $errors->first() }}</div>@endif
    @if(str_starts_with(request()->route()?->getName() ?? '', 'admin.'))
        <nav class="studio-nav" aria-label="{{ __('ui.management') }}"><div class="wrap studio-nav-inner">
            <a href="{{ route('admin.index') }}" @if(request()->routeIs('admin.index')) aria-current="page" @endif>{{ __('ui.studio') }}</a><a href="{{ route('admin.calendar') }}" @if(request()->routeIs('admin.calendar')) aria-current="page" @endif>{{ __('ui.calendar') }}</a><a href="{{ route('admin.media') }}" @if(request()->routeIs('admin.media')) aria-current="page" @endif>{{ __('ui.media') }}</a>
            @if(auth()->user()->hasRole('admin','editor'))<a href="{{ route('admin.users') }}" @if(request()->routeIs('admin.users')) aria-current="page" @endif>Kullanıcılar</a><a href="{{ route('admin.analytics') }}" @if(request()->routeIs('admin.analytics')) aria-current="page" @endif>{{ __('ui.analytics') }}</a><a href="{{ route('admin.moderation') }}" @if(request()->routeIs('admin.moderation')) aria-current="page" @endif>{{ __('ui.comments') }}</a><a href="{{ route('admin.audit') }}" @if(request()->routeIs('admin.audit')) aria-current="page" @endif>{{ __('ui.audit') }}</a><a href="{{ route('admin.integrations') }}" @if(request()->routeIs('admin.integrations')) aria-current="page" @endif>{{ __('ui.integrations') }}</a><a href="{{ route('admin.newsletter.index') }}" @if(request()->routeIs('admin.newsletter.index')) aria-current="page" @endif>{{ __('ui.newsletter') }}</a><a href="{{ route('admin.contact.index') }}" @if(request()->routeIs('admin.contact.index')) aria-current="page" @endif>{{ __('ui.contact') }}</a><a href="{{ route('admin.settings') }}" @if(request()->routeIs('admin.settings')) aria-current="page" @endif>{{ __('ui.settings') }}</a><a href="{{ route('admin.exception-logs') }}" @if(request()->routeIs('admin.exception-logs')) aria-current="page" @endif>{{ __('ui.error_logs') }}</a><a href="{{ route('admin.announcements.index') }}" @if(request()->routeIs('admin.announcements.*')) aria-current="page" @endif>{{ __('ui.announcements') }}</a>@endif
        </div></nav>
    @endif
    @yield('content')
</main>
@if(request()->routeIs('home'))
    <footer class="site-footer mag-footer"><div class="mag-wrap"><div class="mag-footer-main"><a class="brand footer-brand" href="{{ route('home') }}"><span class="brand-mark">G</span><span>green<span class="brand-life">life</span><small>{{ __('ui.brandline') }}</small></span></a><p>{{ __('ui.footer_intro') }}</p><div class="mag-footer-links"><a href="{{ route('home') }}#kesif">{{ __('ui.exploration_areas') }}</a><a href="{{ route('home') }}#yazilar">{{ __('ui.latest_stories') }}</a><a href="{{ route('history.today') }}">{{ __('ui.today') }}</a><a href="{{ route('feed.rss') }}">RSS</a></div></div><div class="mag-footer-bottom"><span>{{ __('ui.copyright', ['year' => date('Y')]) }}</span><div><a href="{{ route('feedback.create') }}">{{ __('ui.feedback') }}</a><a href="{{ route('sitemap') }}">{{ __('ui.site_map') }}</a></div></div></div></footer>
@else
    <footer class="site-footer"><div class="wrap footer-row"><a class="brand footer-brand" href="{{ route('home') }}"><span class="brand-mark">G</span><span>green<span class="brand-life">life</span><small>{{ __('ui.brandline') }}</small></span></a><p>{{ __('ui.footer_intro') }}</p><a href="{{ route('feedback.create') }}">{{ __('ui.site_feedback') }}</a><a href="{{ route('history.today') }}">{{ __('ui.today') }}</a><a href="{{ route('sitemap') }}">{{ __('ui.site_map') }}</a><span>{{ __('ui.copyright', ['year' => date('Y')]) }}</span></div></footer>
@endif
<div class="privacy-shortcuts"><a href="{{ route('about') }}">{{ __('ui.about') }}</a><a href="{{ route('contact.create') }}">{{ __('ui.contact') }}</a><a href="{{ route('privacy') }}">{{ __('ui.privacy') }}</a><button id="cookie-settings-open" type="button">{{ __('ui.cookie_settings') }}</button></div>
<section class="cookie-consent" id="cookie-consent" hidden aria-labelledby="cookie-consent-title"><div class="cookie-consent-copy"><p class="eyebrow">{{ __('ui.privacy_preferences') }}</p><h2 id="cookie-consent-title">{{ __('ui.cookie_title') }}</h2><p>{{ __('ui.cookie_intro') }} <a href="{{ route('privacy') }}">{{ __('ui.read_privacy') }}</a></p><details><summary>{{ __('ui.cookie_details') }}</summary><label><input type="checkbox" checked disabled> {{ __('ui.cookie_required') }}</label><label><input type="checkbox" id="consent-analytics"> {{ __('ui.cookie_analytics') }}</label><label><input type="checkbox" id="consent-marketing"> {{ __('ui.cookie_marketing') }}</label></details><p id="consent-storage-error" role="status"></p></div><div class="cookie-consent-actions"><button class="reader-tool" id="cookie-essential" type="button">{{ __('ui.essential_only') }}</button><button class="button" id="cookie-save" type="button">{{ __('ui.save_preferences') }}</button><button class="button button-muted" id="cookie-accept-all" type="button">{{ __('ui.accept_all') }}</button></div></section>
<script>
(() => {
    const root = document.documentElement;
    const themeMeta = document.getElementById('theme-color-meta');
    const themeToggle = document.getElementById('theme-toggle');
    const systemButton = document.getElementById('theme-system');
    const paletteSelect = document.getElementById('greenlife-palette');
    const systemTheme = window.matchMedia('(prefers-color-scheme: dark)');
    let mode = localStorage.getItem('greenlife-theme-mode') || localStorage.getItem('greenlife-theme') || 'system';
    if (!['light', 'dark', 'system'].includes(mode)) mode = 'system';
    const applyTheme = () => {
        const active = mode === 'system' ? (systemTheme.matches ? 'dark' : 'light') : mode;
        root.dataset.theme = active;
        themeMeta?.setAttribute('content', active === 'dark' ? '#17191a' : '#f4f1e9');
        themeToggle?.setAttribute('aria-label', active === 'dark' ? themeToggle.dataset.lightLabel : themeToggle.dataset.darkLabel);
        themeToggle?.querySelector('[data-theme-icon="light"]')?.toggleAttribute('hidden', active !== 'dark');
        themeToggle?.querySelector('[data-theme-icon="dark"]')?.toggleAttribute('hidden', active === 'dark');
    };
    const palette = localStorage.getItem('greenlife-color-palette') || 'forest';
    root.dataset.palette = ['forest', 'emerald', 'earth'].includes(palette) ? palette : 'forest';
    if (paletteSelect) paletteSelect.value = root.dataset.palette;
    applyTheme();
    themeToggle?.addEventListener('click', () => {
        mode = root.dataset.theme === 'dark' ? 'light' : 'dark';
        localStorage.setItem('greenlife-theme-mode', mode);
        localStorage.setItem('greenlife-theme', mode);
        applyTheme();
    });
    systemButton?.addEventListener('click', () => {
        mode = 'system';
        localStorage.setItem('greenlife-theme-mode', mode);
        applyTheme();
    });
    systemTheme.addEventListener('change', () => {
        if (mode === 'system') applyTheme();
    });
    paletteSelect?.addEventListener('change', () => {
        const selected = ['forest', 'emerald', 'earth'].includes(paletteSelect.value) ? paletteSelect.value : 'forest';
        root.dataset.palette = selected;
        localStorage.setItem('greenlife-color-palette', selected);
    });
})();
if('serviceWorker' in navigator){window.addEventListener('load',()=>navigator.serviceWorker.register('/sw.js').catch(()=>{}));}
</script>
@stack('scripts')
</body></html>
