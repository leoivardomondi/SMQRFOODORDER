<?php

namespace App\Http\Resources;


use App\Models\ThemeSetting;
use Illuminate\Http\Resources\Json\JsonResource;

class ThemeResource extends JsonResource
{

    public array $info;

    public function __construct($info)
    {
        parent::__construct($info);
        $this->info = $info;
    }

    /**
     * Transform the resource into an array.
     *
     * @param \Illuminate\Http\Request $request
     * @return array
     */
    public function toArray($request) : array
    {
        return [
            "theme_logo"         => $this->themeImage('theme_logo')->logo,
            "theme_favicon_logo" => $this->themeImage('theme_favicon_logo')->faviconLogo,
            "theme_footer_logo"  => $this->themeImage('theme_footer_logo')->footerLogo,
            "theme_primary_color"       => $this->info['theme_primary_color'] ?? '#c6a15b',
            "theme_primary_hover_color" => $this->info['theme_primary_hover_color'] ?? '#e2c986',
            "theme_button_text_color"   => $this->info['theme_button_text_color'] ?? '#ffffff',
            "theme_page_background"     => $this->info['theme_page_background'] ?? '#f7f8fa',
            "theme_surface_color"       => $this->info['theme_surface_color'] ?? '#ffffff',
            "theme_header_background"   => $this->info['theme_header_background'] ?? '#ffffff',
            "theme_footer_background"   => $this->info['theme_footer_background'] ?? '#0f172a',
            "theme_heading_color"       => $this->info['theme_heading_color'] ?? '#111827',
            "theme_body_text_color"     => $this->info['theme_body_text_color'] ?? '#475569',
            "theme_border_color"        => $this->info['theme_border_color'] ?? '#e2e8f0',
            "theme_muted_surface_color" => $this->info['theme_muted_surface_color'] ?? '#f8fafc',
            "theme_input_background_color" => $this->info['theme_input_background_color'] ?? '#ffffff',
            "theme_muted_text_color"    => $this->info['theme_muted_text_color'] ?? '#64748b',
            "theme_modal_overlay_color" => $this->info['theme_modal_overlay_color'] ?? 'rgba(15, 23, 42, 0.48)',
            "theme_item_name_color"    => $this->info['theme_item_name_color'] ?? ($this->info['theme_heading_color'] ?? '#111827'),
            "theme_item_description_color" => $this->info['theme_item_description_color'] ?? ($this->info['theme_body_text_color'] ?? '#475569'),
            "theme_item_price_color"   => $this->info['theme_item_price_color'] ?? '#334155',
            "theme_item_old_price_color" => $this->info['theme_item_old_price_color'] ?? ($this->info['theme_muted_text_color'] ?? '#64748b'),
            "theme_category_color"     => $this->info['theme_category_color'] ?? ($this->info['theme_body_text_color'] ?? '#475569'),
            "theme_icon_color"         => $this->info['theme_icon_color'] ?? ($this->info['theme_primary_color'] ?? '#c6a15b'),
            "theme_offer_title_color"  => $this->info['theme_offer_title_color'] ?? ($this->info['theme_heading_color'] ?? '#111827'),
            "theme_offer_description_color" => $this->info['theme_offer_description_color'] ?? ($this->info['theme_body_text_color'] ?? '#475569'),
            "theme_nav_background_color" => $this->info['theme_nav_background_color'] ?? ($this->info['theme_header_background'] ?? '#ffffff'),
            "theme_nav_text_color"     => $this->info['theme_nav_text_color'] ?? '#334155',
            "theme_nav_active_color"   => $this->info['theme_nav_active_color'] ?? ($this->info['theme_primary_color'] ?? '#c6a15b'),
            "theme_nav_icon_color"     => $this->info['theme_nav_icon_color'] ?? '#64748b',
            "theme_nav_active_icon_color" => $this->info['theme_nav_active_icon_color'] ?? ($this->info['theme_nav_active_color'] ?? '#c6a15b'),
            "theme_font_family"         => $this->info['theme_font_family'] ?? 'Inter, sans-serif',
            "theme_heading_font_family" => $this->info['theme_heading_font_family'] ?? 'Inter, sans-serif',
            "theme_color_mode"          => $this->info['theme_color_mode'] ?? 'light',
            "theme_border_radius"       => $this->info['theme_border_radius'] ?? '12px',
        ];
    }

    public function themeImage($key)
    {
        return ThemeSetting::where(['key' => $key])->first();
    }
}
