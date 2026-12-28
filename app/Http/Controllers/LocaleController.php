<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LocaleController extends Controller
{
    public function update(Request $request, string $locale): RedirectResponse
    {
        abort_unless(in_array($locale, ['tr', 'en'], true), 404);
        $request->session()->put('locale', $locale);

        return back()->with('success', $locale === 'tr' ? 'Dil Türkçe olarak ayarlandı.' : 'Language set to English.');
    }
}
