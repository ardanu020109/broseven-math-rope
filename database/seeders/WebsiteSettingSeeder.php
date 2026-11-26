<?php

namespace Database\Seeders;

use App\Models\WebsiteSetting;
use Illuminate\Database\Seeder;

class WebsiteSettingSeeder extends Seeder
{
    public function run(): void
    {
        $howSteps = [
            ['title' => 'Login atau buat akun', 'description' => 'Daftar gratis atau masuk dengan akunmu untuk mulai bermain.'],
            ['title' => 'Atur level dan jenis matematika', 'description' => 'Pilih rentang angka dan satu atau lebih operasi: kali, tambah, kurang, bagi.'],
            ['title' => 'Buat room atau bergabung', 'description' => 'Buat room baru lalu bagikan kodenya, atau masukkan kode dari temanmu.'],
            ['title' => 'Tunggu lawan masuk', 'description' => 'Setelah dua pemain siap, hitung mundur dimulai.'],
            ['title' => 'Jawab soal secepat mungkin', 'description' => 'Setiap soal hanya memakai satu operasi. Jawab cepat dan tepat.'],
            ['title' => 'Tarik tali hingga garis kemenangan', 'description' => 'Jawaban benar menarik tali ke arahmu. Capai garis kemenangan lebih dulu untuk menang!'],
        ];

        $settings = [
            // General
            ['general', 'site_name', 'BroSeven! Math Rope', 'text'],
            ['general', 'site_tagline', 'Think Fast. Pull Hard. Win Together!', 'text'],
            ['general', 'site_description', 'Game edukasi matematika tarik tambang realtime untuk dua pemain.', 'textarea'],
            ['general', 'contact_email', 'halo@broseven.test', 'text'],
            ['general', 'logo_path', null, 'image'],
            ['general', 'favicon_path', null, 'image'],

            // Hero
            ['hero', 'hero_title', 'Think Fast. Pull Hard. Win Together!', 'text'],
            ['hero', 'hero_subtitle', 'Adu cepat berhitung dengan temanmu dalam arena tarik tambang matematika realtime. Jawab benar, tarik tali, dan jadilah yang pertama mencapai garis kemenangan.', 'textarea'],
            ['hero', 'hero_button_text', 'Mulai Bermain', 'text'],
            ['hero', 'hero_button_url', '/register', 'text'],
            ['hero', 'hero_image_path', null, 'image'],

            // About
            ['about', 'about_title', 'Tentang BroSeven! Math Rope', 'text'],
            ['about', 'about_description', 'BroSeven! Math Rope adalah game edukasi matematika yang menggabungkan kecepatan berpikir, ketepatan menjawab, dan kompetisi dua pemain dalam satu arena tarik tambang.', 'textarea'],
            ['about', 'about_extra', 'Cocok untuk anak-anak, pelajar, maupun orang dewasa yang ingin melatih hitungan dengan cara yang seru.', 'textarea'],

            // How to play
            ['how_to_play', 'how_title', 'Cara Bermain', 'text'],
            ['how_to_play', 'how_description', 'Hanya enam langkah dari daftar sampai menang.', 'textarea'],
            ['how_to_play', 'how_steps', json_encode($howSteps, JSON_UNESCAPED_UNICODE), 'json'],

            // Appearance (palet utama tetap, ini hanya pengaturan pendukung)
            ['appearance', 'appearance_show_floating_symbols', 'true', 'boolean'],
            ['appearance', 'appearance_show_hero_preview', 'true', 'boolean'],
            ['appearance', 'appearance_hero_style', 'gradient', 'text'],
        ];

        foreach ($settings as [$group, $key, $value, $type]) {
            // firstOrCreate: perubahan dari Super Admin tidak ditimpa saat seeder diulang.
            WebsiteSetting::firstOrCreate(
                ['key' => $key],
                ['group' => $group, 'value' => $value, 'type' => $type]
            );
        }
    }
}