<?php

namespace Database\Seeders;


use App\Enums\Activity;
use App\Enums\CurrencyPosition;
use App\Models\Currency;
use Dipokhalder\EnvEditor\EnvEditor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Smartisan\Settings\Facades\Settings;

class SiteTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $envService = new EnvEditor();
        $timezone = env('TIMEZONE') ?: 'UTC';
        $currencyCode = strtoupper((string) (env('CURRENCY') ?: 'USD'));
        $currencyModel = Currency::where('code', $currencyCode)->first() ?? Currency::first();
        $currencyId = $currencyModel?->id ?? 1;
        $currencySymbol = env('CURRENCY_SYMBOL') ?: ($currencyModel?->symbol ?? '$');
        $currencyPosition = env('CURRENCY_POSITION') ?: CurrencyPosition::LEFT;
        $decimalPoint = env('CURRENCY_DECIMAL_POINT', '2');
        $dateFormat = env('DATE_FORMAT') ?: 'd-m-Y';
        $timeFormat = env('TIME_FORMAT') ?: 'h:i A';
        $appName = env('APP_NAME') ?: 'Our Restaurant';

        Settings::group('site')->set([
            'site_date_format'               => $dateFormat,
            'site_time_format'               => $timeFormat,
            'site_default_timezone'          => $timezone,
            'site_default_branch'            => 1,
            'site_default_currency'          => $currencyId,
            'site_default_currency_symbol'   => $currencySymbol,
            'site_currency_position'         => $currencyPosition,
            'site_digit_after_decimal_point' => (string) $decimalPoint,
            'site_email_verification'        => Activity::ENABLE,
            'site_phone_verification'        => Activity::DISABLE,
            'site_default_language'          => 1,
            'site_google_map_key'            => env('MIX_GOOGLE_MAP_KEY') ?: '',
            'site_android_app_link'          => '',
            'site_ios_app_link'              => '',
            'site_copyright'                 => '© ' . $appName . ' ' . date('Y') . ', All Rights Reserved',
            'site_language_switch'           => Activity::ENABLE,
            'site_app_debug'                 => Activity::DISABLE,
            'site_auto_update'               => Activity::DISABLE,
            'site_online_payment_gateway'    => $envService->getValue('DEMO') ? Activity::ENABLE : Activity::DISABLE,
            'site_default_sms_gateway'       => 0,
            'site_guest_login'               => Activity::ENABLE,
            'site_default_phone_digit_length'=> 10,
        ]);

        $envService->addData([
            'APP_DEBUG'              => 'false',
            'TIMEZONE'               => $timezone,
            'CURRENCY'               => $currencyModel?->code ?? $currencyCode,
            'CURRENCY_SYMBOL'        => $currencySymbol,
            'CURRENCY_POSITION'      => (string) $currencyPosition,
            'CURRENCY_DECIMAL_POINT' => (string) $decimalPoint,
            'DATE_FORMAT'            => $dateFormat,
            'TIME_FORMAT'            => $timeFormat
        ]);
        Artisan::call('optimize:clear');
    }
}
