<?php

namespace Database\Seeders;

use App\Models\SiteSetting;
use App\Services\SiteSettingService;
use Illuminate\Database\Seeder;

class SiteSettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [

            // INFORMASI UMUM

            [
                'group' => 'general',
                'key' => 'company_name',
                'value' => 'BATANI',
                'type' => 'text',
                'is_public' => true,
                'sort_order' => 1,
            ],

            [
                'group' => 'general',
                'key' => 'company_tagline',
                'value' => null,
                'type' => 'text',
                'is_public' => true,
                'sort_order' => 2,
            ],

            [
                'group' => 'general',
                'key' => 'company_description',
                'value' => null,
                'type' => 'textarea',
                'is_public' => true,
                'sort_order' => 3,
            ],

            [
                'group' => 'general',
                'key' => 'company_profile_video_url',
                'value' => 'https://youtu.be/UNoaQNOHyO8',
                'type' => 'url',
                'is_public' => true,
                'sort_order' => 4,
            ],

            // IDENTITAS VISUAL

            [
                'group' => 'branding',
                'key' => 'company_logo',
                'value' => null,
                'type' => 'image',
                'is_public' => true,
                'sort_order' => 4,
            ],

            [
                'group' => 'branding',
                'key' => 'company_favicon',
                'value' => null,
                'type' => 'image',
                'is_public' => true,
                'sort_order' => 5,
            ],

            // INFORMASI KONTAK

            [
                'group' => 'contact',
                'key' => 'company_email',
                'value' => 'researchbataniinnovation@gmail.com',
                'type' => 'email',
                'is_public' => true,
                'sort_order' => 6,
            ],

            [
                'group' => 'contact',
                'key' => 'company_phone',
                'value' => null,
                'type' => 'phone',
                'is_public' => true,
                'sort_order' => 7,
            ],

            [
                'group' => 'contact',
                'key' => 'company_address',
                'value' => 'Jl. Bukit Unggul Raya No.26, Bendan Ngisor, Kec. Gajahmungkur, Kota Semarang, Jawa Tengah 50233',
                'type' => 'textarea',
                'is_public' => true,
                'sort_order' => 8,
            ],

            [
                'group' => 'contact',
                'key' => 'company_map_coordinates',
                'value' => '-7.0125275, 110.3982596',
                'type' => 'text',
                'is_public' => true,
                'sort_order' => 9,
            ],

            // SEO WEBSITE

            [
                'group' => 'seo',
                'key' => 'default_seo_title',
                'value' => 'BATANI',
                'type' => 'text',
                'is_public' => true,
                'sort_order' => 9,
            ],

            [
                'group' => 'seo',
                'key' => 'default_seo_description',
                'value' => null,
                'type' => 'textarea',
                'is_public' => true,
                'sort_order' => 10,
            ],

        ];

        foreach ($settings as $setting) {

            SiteSetting::firstOrCreate(
                ['key' => $setting['key']],
                $setting
            );

        }

        app(SiteSettingService::class)
            ->clearCache();
    }
}
