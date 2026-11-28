<?php

namespace App\Services;

use App\Models\Faq;
use App\Models\WebsiteSetting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class WebsiteSettingService
{
    public const IMAGE_KEYS = ['logo_path', 'favicon_path', 'hero_image_path'];

    public const CACHE_KEY = 'broseven.site.stored';

    /**
     * key => [group, type, default]
     * Default dipakai bila baris belum ada di database.
     */
    public const SCHEMA = [
        'site_name' => ['general', 'text', 'BroSeven! Math Rope'],
        'site_tagline' => ['general', 'text', 'Think Fast. Pull Hard. Win Together!'],
        'site_description' => ['general', 'textarea', 'Game edukasi matematika tarik tambang realtime untuk dua pemain.'],
        'contact_email' => ['general', 'text', ''],
        'logo_path' => ['general', 'image', null],
        'favicon_path' => ['general', 'image', null],

        'hero_title' => ['hero', 'text', 'Think Fast. Pull Hard. Win Together!'],
        'hero_subtitle' => ['hero', 'textarea', 'Adu cepat berhitung dengan temanmu dalam arena tarik tambang matematika realtime. Jawab benar, tarik tali, dan jadilah yang pertama mencapai garis kemenangan.'],
        'hero_button_text' => ['hero', 'text', 'Mulai Bermain'],
        'hero_button_url' => ['hero', 'text', '/register'],
        'hero_image_path' => ['hero', 'image', null],

        'about_title' => ['about', 'text', 'Tentang BroSeven! Math Rope'],
        'about_description' => ['about', 'textarea', 'BroSeven! Math Rope adalah game edukasi matematika yang menggabungkan kecepatan berpikir, ketepatan menjawab, dan kompetisi dua pemain dalam satu arena tarik tambang.'],
        'about_extra' => ['about', 'textarea', 'Cocok untuk anak-anak, pelajar, maupun orang dewasa yang ingin melatih hitungan dengan cara yang seru.'],

        'operations_title' => ['operations', 'text', 'Empat Jenis Operasi'],
        'operations_description' => ['operations', 'textarea', 'Pilih satu atau lebih operasi. Setiap soal hanya memakai satu operasi.'],

        'how_title' => ['how_to_play', 'text', 'Cara Bermain'],
        'how_description' => ['how_to_play', 'textarea', 'Hanya enam langkah dari daftar sampai menang.'],
        'how_steps' => ['how_to_play', 'json', [
            ['title' => 'Login atau buat akun', 'description' => 'Daftar gratis atau masuk dengan akunmu untuk mulai bermain.'],
            ['title' => 'Atur level dan jenis matematika', 'description' => 'Pilih rentang angka dan satu atau lebih operasi: kali, tambah, kurang, bagi.'],
            ['title' => 'Buat room atau bergabung', 'description' => 'Buat room baru lalu bagikan kodenya, atau masukkan kode dari temanmu.'],
            ['title' => 'Tunggu lawan masuk', 'description' => 'Setelah dua pemain siap, hitung mundur dimulai.'],
            ['title' => 'Jawab soal secepat mungkin', 'description' => 'Setiap soal hanya memakai satu operasi. Jawab cepat dan tepat.'],
            ['title' => 'Tarik tali hingga garis kemenangan', 'description' => 'Jawaban benar menarik tali ke arahmu. Capai garis kemenangan lebih dulu untuk menang!'],
        ]],

        'appearance_show_floating_symbols' => ['appearance', 'boolean', true],
        'appearance_show_hero_preview' => ['appearance', 'boolean', true],
        'appearance_hero_style' => ['appearance', 'text', 'gradient'],
        'appearance_section_tone' => ['appearance', 'text', 'light'],
    ];

    /**
     * Semua pengaturan (nilai sudah di-cast) plus URL gambar.
     *
     * @return array<string, mixed>
     */
    public function all(): array
    {
        $stored = Cache::remember(self::CACHE_KEY, 300, fn () => WebsiteSetting::query()->pluck('value', 'key')->all());
        $settings = [];

        foreach (self::SCHEMA as $key => [$group, $type, $default]) {
            $settings[$key] = array_key_exists($key, $stored)
                ? $this->cast($type, $stored[$key], $default)
                : $default;
        }

        $settings['logo_url'] = $this->imageUrl($settings['logo_path']);
        $settings['favicon_url'] = $this->imageUrl($settings['favicon_path']);
        $settings['hero_image_url'] = $this->imageUrl($settings['hero_image_path']);

        unset($settings['logo_path'], $settings['favicon_path'], $settings['hero_image_path']);

        return $settings;
    }

    /**
     * @param  array<string, mixed>  $data  Data tervalidasi (tanpa gambar).
     * @return array<string, mixed>
     */
    public function update(array $data): array
    {
        DB::transaction(function () use ($data) {
            foreach (self::SCHEMA as $key => [$group, $type, $default]) {
                if ($type === 'image' || ! array_key_exists($key, $data)) {
                    continue;
                }

                WebsiteSetting::updateOrCreate(
                    ['key' => $key],
                    ['group' => $group, 'type' => $type, 'value' => $this->serialize($type, $data[$key])]
                );
            }
        });

        return $this->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function storeImage(string $key, UploadedFile $file): array
    {
        abort_unless(in_array($key, self::IMAGE_KEYS, true), 404);

        $oldPath = WebsiteSetting::query()->where('key', $key)->value('value');
        $newPath = $file->store('site', 'public');

        WebsiteSetting::updateOrCreate(
            ['key' => $key],
            ['group' => self::SCHEMA[$key][0], 'type' => 'image', 'value' => $newPath]
        );

        $this->deleteStored($oldPath);

        return $this->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function removeImage(string $key): array
    {
        abort_unless(in_array($key, self::IMAGE_KEYS, true), 404);

        $oldPath = WebsiteSetting::query()->where('key', $key)->value('value');

        WebsiteSetting::updateOrCreate(
            ['key' => $key],
            ['group' => self::SCHEMA[$key][0], 'type' => 'image', 'value' => null]
        );

        $this->deleteStored($oldPath);

        return $this->all();
    }

    /**
     * @return array{settings: array<string, mixed>, faqs: array<int, array<string, mixed>>}
     */
    public function publicPayload(): array
    {
        return [
            'settings' => $this->all(),
            'faqs' => Faq::query()
                ->active()
                ->ordered()
                ->get(['id', 'question', 'answer'])
                ->map(fn (Faq $faq) => [
                    'id' => $faq->id,
                    'question' => $faq->question,
                    'answer' => $faq->answer,
                ])
                ->all(),
        ];
    }

    /**
     * @return array{name: string, description: string, favicon_url: ?string}
     */
    public function layoutMeta(): array
    {
        $settings = $this->all();

        return [
            'name' => $settings['site_name'] ?: config('app.name'),
            'description' => (string) $settings['site_description'],
            'favicon_url' => $settings['favicon_url'],
        ];
    }

    private function cast(string $type, ?string $value, mixed $default): mixed
    {
        return match ($type) {
            'boolean' => $value === null ? (bool) $default : filter_var($value, FILTER_VALIDATE_BOOLEAN),
            'json' => $this->decodeJson($value, $default),
            'image' => ($value !== null && $value !== '') ? $value : null,
            default => (string) ($value ?? ''),
        };
    }

    private function decodeJson(?string $value, mixed $default): mixed
    {
        if ($value === null || $value === '') {
            return $default;
        }

        $decoded = json_decode($value, true);

        return is_array($decoded) ? $decoded : $default;
    }

    private function serialize(string $type, mixed $value): ?string
    {
        return match ($type) {
            'boolean' => filter_var($value, FILTER_VALIDATE_BOOLEAN) ? 'true' : 'false',
            'json' => json_encode(
                array_values(array_map(fn ($step) => [
                    'title' => trim((string) ($step['title'] ?? '')),
                    'description' => trim((string) ($step['description'] ?? '')),
                ], (array) $value)),
                JSON_UNESCAPED_UNICODE
            ),
            default => $value === null ? null : trim((string) $value),
        };
    }

    private function imageUrl(?string $path): ?string
    {
        return $path ? Storage::disk('public')->url($path) : null;
    }

    private function deleteStored(?string $path): void
    {
        if ($path && str_starts_with($path, 'site/')) {
            Storage::disk('public')->delete($path);
        }
    }
}