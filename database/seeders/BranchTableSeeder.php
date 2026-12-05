<?php

namespace Database\Seeders;

use Dipokhalder\EnvEditor\EnvEditor;
use App\Enums\Status;
use App\Models\Branch;
use Illuminate\Database\Seeder;

class BranchTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $branchEmail = env('ADMIN_EMAIL') ?: 'branch@example.com';

        Branch::create([
            'name'      => 'Main Branch',
            'email'     => $branchEmail,
            'phone'     => '',
            'latitude'  => null,
            'longitude' => null,
            'zone'      => null,
            'city'      => '',
            'state'     => '',
            'zip_code'  => '',
            'address'   => 'Main Location',
            'status'    => Status::ACTIVE,
        ]);

        $envService = new EnvEditor();
        if ($envService->getValue('DEMO')) {
            Branch::create([
                'name'      => 'Branch 2',
                'email'     => 'branch2@example.com',
                'phone'     => '',
                'latitude'  => null,
                'longitude' => null,
                'zone'      => null,
                'city'      => '',
                'state'     => '',
                'zip_code'  => '',
                'address'   => 'Second Location',
                'status'    => Status::ACTIVE,
            ]);
        }
    }
}