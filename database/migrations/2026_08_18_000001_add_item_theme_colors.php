<?php

use Illuminate\Database\Migrations\Migration;
use Smartisan\Settings\Facades\Settings;

return new class extends Migration
{
    private const DEFAULTS = [
        'theme_item_name_color' => '#111827',
        'theme_item_description_color' => '#475569',
        'theme_item_price_color' => '#334155',
        'theme_item_old_price_color' => '#64748b',
        'theme_category_color' => '#475569',
        'theme_icon_color' => '#c6a15b',
    ];

    public function up(): void
    {
        $theme = Settings::group('theme');

        foreach (self::DEFAULTS as $key => $value) {
            if ($theme->get($key) === null) {
                $theme->set($key, $value);
            }
        }
    }

    public function down(): void
    {
        $theme = Settings::group('theme');

        foreach (array_keys(self::DEFAULTS) as $key) {
            $theme->forget($key);
        }
    }
};
