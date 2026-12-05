<?php

namespace Database\Seeders;

use App\Enums\Status;
use App\Models\Page;
use Dipokhalder\EnvEditor\EnvEditor;
use Illuminate\Database\Seeder;

class PageTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $envService = new EnvEditor();
        $brandName = env('APP_NAME') ?: 'Our Restaurant';
        if ($envService->getValue('DEMO')) {
            Page::insert([
                [
                    'title'           => 'Cookies Policy',
                    'slug'            => 'cookies-policy',
                    'description'     => "This Cookies Policy explains how {$brandName} (“us”, “we” or “our”) collects, uses, stores, and shares cookies on its website. Necessary cookies help make the website usable by enabling core functions like page navigation, cart state, and secure checkout. You may manage or withdraw cookie preferences at any time via the Cookie Settings banner.",
                    'menu_section_id' => 2,
                    'template_id'     => 0,
                    'status'          => Status::ACTIVE,
                    'created_at'      => now(),
                    'updated_at'      => now()
                ],
                [
                    'title'           => 'About Us',
                    'slug'            => 'about-us',
                    'description'     => "Welcome to {$brandName}. We are committed to freshly prepared meals, quality ingredients, and fast, convenient online ordering for pickup and delivery.",
                    'menu_section_id' => 2,
                    'template_id'     => 0,
                    'status'          => Status::ACTIVE,
                    'created_at'      => now(),
                    'updated_at'      => now()
                ],
                [
                    'title'           => 'Contact Us',
                    'slug'            => 'contact-us',
                    'description'     => "Have a question about our menu, branches, or your order? Reach out to the {$brandName} team and we will be happy to assist you.",
                    'menu_section_id' => 2,
                    'template_id'     => 1,
                    'status'          => Status::ACTIVE,
                    'created_at'      => now(),
                    'updated_at'      => now()
                ],
            ]);
        }
    }
}
