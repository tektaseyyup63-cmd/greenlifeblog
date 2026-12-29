<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LocaleInterfaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_english_homepage_uses_english_document_language_and_header_labels(): void
    {
        Storage::fake('local');

        $this->withSession(['locale' => 'en'])
            ->get(route('home'))
            ->assertOk()
            ->assertSee('<html lang="en"', false)
            ->assertSee('Follow your curiosity')
            ->assertSee('Editor’s picks')
            ->assertSee('GREENLIFE DISCOVERY COMPASS')
            ->assertSee('Saved stories')
            ->assertSee('data-palette="forest"', false)
            ->assertSee('Emerald')
            ->assertSee('Earth');
    }

    public function test_locale_switch_keeps_the_selected_locale_in_session(): void
    {
        Storage::fake('local');

        $this->from(route('home'))->post(route('locale.update', 'en'))
            ->assertRedirect(route('home'))
            ->assertSessionHas('locale', 'en')
            ->assertSessionHas('success', 'Language set to English.');
    }
}
