<?php

use App\Enums\Activity;
use Illuminate\Database\Migrations\Migration;
use Smartisan\Settings\Facades\Settings;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        $group = Settings::group('order_setup');
        if ($group->get('order_setup_trust_score_enable') === null) {
            $group->set('order_setup_trust_score_enable', Activity::ENABLE);
        }
        if ($group->get('order_setup_trust_score_min_orders') === null) {
            $group->set('order_setup_trust_score_min_orders', "1");
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Settings::group('order_setup')->forget('order_setup_trust_score_enable');
        Settings::group('order_setup')->forget('order_setup_trust_score_min_orders');
    }
};
