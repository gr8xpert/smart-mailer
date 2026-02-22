<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        // Create the platform owner client (client_id = 1)
        $freePlanId = DB::table('plans')->where('slug', 'free')->value('id');

        $clientId = DB::table('clients')->insertGetId([
            'company_name' => 'SmartMailer Platform',
            'subdomain'    => 'platform',
            'plan_id'      => $freePlanId,
            'status'       => 'active',
            'api_key'      => Str::random(64),
            'api_secret'   => Hash::make(Str::random(32)),
            'timezone'     => 'UTC',
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);

        // Create super admin user
        DB::table('users')->insert([
            'client_id'         => $clientId,
            'name'              => 'Super Admin',
            'email'             => 'admin@smartmailer.com',
            'password'          => Hash::make('Admin@123456'),
            'role'              => 'super_admin',
            'email_verified_at' => now(),
            'status'            => 'active',
            'created_at'        => now(),
            'updated_at'        => now(),
        ]);
    }
}
