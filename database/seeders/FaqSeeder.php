<?php

namespace Database\Seeders;

use App\Models\Faq;
use Illuminate\Database\Seeder;

class FaqSeeder extends Seeder
{
    public function run(): void
    {
        // Jangan menimpa FAQ yang sudah dikelola Super Admin.
        if (Faq::query()->exists()) {
            return;
        }

        $faqs = [
            ['Apa itu BroSeven! Math Rope?', 'Game tarik tambang matematika realtime untuk dua pemain. Jawab soal dengan benar dan cepat untuk menarik tali ke arahmu.'],
            ['Apakah saya harus punya akun untuk bermain?', 'Ya. Kamu perlu mendaftar dan login agar statistik, riwayat pertandingan, dan peringkatmu tersimpan.'],
            ['Berapa pemain dalam satu room?', 'Satu room selalu berisi tepat dua pemain. Bagikan kode room kepada temanmu untuk bergabung.'],
            ['Operasi matematika apa saja yang tersedia?', 'Perkalian, penjumlahan, pengurangan, dan pembagian. Kamu bisa memilih satu atau lebih, tetapi setiap soal hanya memakai satu operasi.'],
            ['Apa arti level pada pengaturan game?', 'Level menentukan batas angka dalam soal. Level 10 berarti angka yang dipakai berada di rentang 1 sampai 10.'],
            ['Bagaimana cara menang?', 'Setiap jawaban benar menarik tali ke arahmu. Pemain pertama yang membawa tali ke garis kemenangan adalah pemenangnya.'],
            ['Bagaimana jika koneksi saya terputus saat bermain?', 'Kamu bisa tersambung kembali ke room yang sama. Jika terputus terlalu lama, pertandingan dapat dihentikan sesuai aturan permainan.'],
        ];

        foreach ($faqs as $index => [$question, $answer]) {
            Faq::create([
                'question' => $question,
                'answer' => $answer,
                'sort_order' => $index + 1,
                'is_active' => true,
            ]);
        }
    }
}