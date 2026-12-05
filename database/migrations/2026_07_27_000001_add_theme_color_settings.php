<?php

use Illuminate\Database\Migrations\Migration;
use Smartisan\Settings\Facades\Settings;

return new class extends Migration
{
    private const DEFAULTS = [
        'theme_primary_color'       => '#c6a15b',
        'theme_primary_hover_color' => '#e2c986',
        'theme_button_text_color'   => '#ffffff',
        'theme_page_background'     => '#f7f8fa',
        'theme_surface_color'       => '#ffffff',
        'theme_header_background'   => '#ffffff',
        'theme_footer_background'   => '#0f172a',
        'theme_heading_color'       => '#111827',
        'theme_body_text_color'     => '#475569',
        'theme_border_color'        => '#e2e8f0',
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
