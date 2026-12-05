<?php

namespace Database\Seeders;

use App\Models\Language;
use Illuminate\Database\Seeder;
use Smartisan\Settings\Facades\Settings;

class ThemeTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        Settings::group('theme')->set([
            'theme_logo'                   => "",
            'theme_favicon_logo'           => "",
            'theme_footer_logo'            => "",
            'theme_primary_color'          => '#c6a15b',
            'theme_primary_hover_color'    => '#e2c986',
            'theme_button_text_color'      => '#ffffff',
            'theme_page_background'        => '#f7f8fa',
            'theme_surface_color'          => '#ffffff',
            'theme_header_background'      => '#ffffff',
            'theme_footer_background'      => '#0f172a',
            'theme_heading_color'          => '#111827',
            'theme_body_text_color'        => '#475569',
            'theme_border_color'           => '#e2e8f0',
            'theme_muted_surface_color'    => '#f8fafc',
            'theme_input_background_color' => '#ffffff',
            'theme_muted_text_color'       => '#64748b',
            'theme_modal_overlay_color'    => 'rgba(15, 23, 42, 0.48)',
            'theme_item_name_color'        => '#111827',
            'theme_item_description_color' => '#475569',
            'theme_item_price_color'       => '#334155',
            'theme_item_old_price_color'   => '#64748b',
            'theme_category_color'         => '#475569',
            'theme_icon_color'             => '#c6a15b',
            'theme_offer_title_color'      => '#111827',
            'theme_offer_description_color'=> '#475569',
            'theme_nav_background_color'   => '#ffffff',
            'theme_nav_text_color'         => '#334155',
            'theme_nav_active_color'       => '#c6a15b',
            'theme_nav_icon_color'         => '#64748b',
            'theme_nav_active_icon_color'  => '#c6a15b',
            'theme_font_family'            => 'Inter, sans-serif',
            'theme_heading_font_family'    => 'Inter, sans-serif',
            'theme_color_mode'             => 'light',
            'theme_border_radius'          => '12px',
        ]);
    }
}
