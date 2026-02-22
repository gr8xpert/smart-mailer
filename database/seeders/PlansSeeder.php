<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PlansSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'name'                  => 'Free',
                'slug'                  => 'free',
                'max_contacts'          => 500,
                'max_emails_per_month'  => 1000,
                'max_templates'         => 5,
                'max_users'             => 1,
                'max_image_storage_mb'  => 50,
                'price_monthly'         => 0.00,
                'price_yearly'          => 0.00,
                'sort_order'            => 1,
                'features'              => json_encode([
                    'automations'            => false,
                    'ab_testing'             => false,
                    'ai_generation_monthly'  => 3,
                    'html_editor'            => false,
                    'brand_kit'              => false,
                    'conditional_content'    => false,
                    'custom_domain'          => false,
                    'white_label'            => false,
                    'dark_mode_preview'      => false,
                    'template_lock'          => false,
                    'version_history_limit'  => 3,
                    'saved_blocks_limit'     => 5,
                    'stock_photos'           => false,
                    'pre_send_checks'        => 'basic',
                ]),
            ],
            [
                'name'                  => 'Starter',
                'slug'                  => 'starter',
                'max_contacts'          => 2000,
                'max_emails_per_month'  => 10000,
                'max_templates'         => 20,
                'max_users'             => 3,
                'max_image_storage_mb'  => 500,
                'price_monthly'         => 19.00,
                'price_yearly'          => 190.00,
                'sort_order'            => 2,
                'features'              => json_encode([
                    'automations'            => false,
                    'ab_testing'             => false,
                    'ai_generation_monthly'  => 20,
                    'html_editor'            => true,
                    'brand_kit'              => true,
                    'conditional_content'    => false,
                    'custom_domain'          => false,
                    'white_label'            => false,
                    'dark_mode_preview'      => false,
                    'template_lock'          => false,
                    'version_history_limit'  => 10,
                    'saved_blocks_limit'     => 20,
                    'stock_photos'           => true,
                    'pre_send_checks'        => 'full',
                ]),
            ],
            [
                'name'                  => 'Pro',
                'slug'                  => 'pro',
                'max_contacts'          => 10000,
                'max_emails_per_month'  => 50000,
                'max_templates'         => 999999,
                'max_users'             => 10,
                'max_image_storage_mb'  => 2048,
                'price_monthly'         => 49.00,
                'price_yearly'          => 490.00,
                'sort_order'            => 3,
                'features'              => json_encode([
                    'automations'            => true,
                    'ab_testing'             => true,
                    'ai_generation_monthly'  => 100,
                    'html_editor'            => true,
                    'brand_kit'              => true,
                    'conditional_content'    => true,
                    'custom_domain'          => true,
                    'white_label'            => false,
                    'dark_mode_preview'      => true,
                    'template_lock'          => true,
                    'version_history_limit'  => 999999,
                    'saved_blocks_limit'     => 999999,
                    'stock_photos'           => true,
                    'pre_send_checks'        => 'full',
                ]),
            ],
            [
                'name'                  => 'Enterprise',
                'slug'                  => 'enterprise',
                'max_contacts'          => 999999,
                'max_emails_per_month'  => 999999,
                'max_templates'         => 999999,
                'max_users'             => 999999,
                'max_image_storage_mb'  => 10240,
                'price_monthly'         => 149.00,
                'price_yearly'          => 1490.00,
                'sort_order'            => 4,
                'features'              => json_encode([
                    'automations'            => true,
                    'ab_testing'             => true,
                    'ai_generation_monthly'  => 999999,
                    'html_editor'            => true,
                    'brand_kit'              => true,
                    'conditional_content'    => true,
                    'custom_domain'          => true,
                    'white_label'            => true,
                    'dark_mode_preview'      => true,
                    'template_lock'          => true,
                    'version_history_limit'  => 999999,
                    'saved_blocks_limit'     => 999999,
                    'stock_photos'           => true,
                    'pre_send_checks'        => 'full_custom',
                ]),
            ],
        ];

        foreach ($plans as $plan) {
            DB::table('plans')->updateOrInsert(['slug' => $plan['slug']], $plan);
        }
    }
}
