<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class SiteSetting extends Model
{
    protected $fillable = ['key', 'value'];

    public static function values(): array
    {
        return Cache::remember('greenlife.site-settings', now()->addMinutes(10), fn (): array => self::query()->pluck('value', 'key')->all());
    }

    public static function updateValues(array $settings): void
    {
        foreach ($settings as $key => $value) {
            self::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }
        Cache::forget('greenlife.site-settings');
    }
}
