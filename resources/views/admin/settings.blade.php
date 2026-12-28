@extends('layouts.app')
@section('title', 'Site ayarları — GreenLife')
@section('content')
<section class="admin-page"><div class="wrap form-wrap"><p class="eyebrow">GREENLIFE CONTROL</p><h1>Site ayarları</h1><form class="editor-form" method="post" action="{{ route('admin.settings.update') }}">@csrf @method('PUT')<label>Site adı<input name="site_name" value="{{ old('site_name', $settings['site_name'] ?? 'GreenLife') }}" required maxlength="100"></label><label>Slogan<input name="site_slogan" value="{{ old('site_slogan', $settings['site_slogan'] ?? '') }}" maxlength="180"></label><label>Varsayılan SEO başlığı<input name="seo_title" value="{{ old('seo_title', $settings['seo_title'] ?? '') }}" maxlength="180"></label><label>Varsayılan SEO açıklaması<textarea name="seo_description" maxlength="320" rows="4">{{ old('seo_description', $settings['seo_description'] ?? '') }}</textarea></label><button class="button">Ayarları kaydet</button></form></div></section>
@endsection
