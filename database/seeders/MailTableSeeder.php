<?php

namespace Database\Seeders;


use Dipokhalder\EnvEditor\EnvEditor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Smartisan\Settings\Facades\Settings;


class MailTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $envService = new EnvEditor();

        Settings::group('mail')->set([
            'mail_mailer'     => env('MAIL_MAILER', 'smtp'),
            'mail_host'       => env('MAIL_HOST', ''),
            'mail_port'       => env('MAIL_PORT', ''),
            'mail_username'   => env('MAIL_USERNAME', ''),
            'mail_password'   => env('MAIL_PASSWORD', ''),
            'mail_encryption' => env('MAIL_ENCRYPTION', ''),
            'mail_from_name'  => env('MAIL_FROM_NAME', env('APP_NAME', '')),
            'mail_from_email' => env('MAIL_FROM_ADDRESS', '')
        ]);

        Artisan::call('optimize:clear');
    }
}
