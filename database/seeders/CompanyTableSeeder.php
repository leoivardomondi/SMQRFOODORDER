<?php

namespace Database\Seeders;


use Dipokhalder\EnvEditor\EnvEditor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Smartisan\Settings\Facades\Settings;

class CompanyTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $appName = env('APP_NAME');
        $companyName = (!blank($appName) && $appName !== 'Laravel') ? $appName : 'My Restaurant';
        $companyEmail = env('ADMIN_EMAIL') ?: 'info@example.com';
        $companyWebsite = env('APP_URL') ?: '';

        Settings::group('company')->set([
            'company_name'         => $companyName,
            'company_email'        => $companyEmail,
            'company_phone'        => '',
            'company_website'      => $companyWebsite,
            'company_city'         => '',
            'company_state'        => '',
            'company_country_code' => '',
            'company_zip_code'     => '',
            'company_address'      => ''
        ]);

        if (blank($appName) || $appName === 'Laravel') {
            $envService = new EnvEditor();
            $envService->addData([
                'APP_NAME' => $companyName
            ]);
        }
        Artisan::call('optimize:clear');
    }
}
