<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class AuditProduction extends Command
{
    private const PLACEHOLDER_PASSWORD = 'GantiPasswordIni#2026';

    protected $signature = 'broseven:audit';

    protected $description = 'Memeriksa kesiapan produksi: keamanan dan konfigurasi.';

    public function handle(): int
    {
        $rows = [];
        $errors = 0;
        $warnings = 0;

        $check = function (bool $ok, string $label, string $detail, string $level = 'ERROR') use (&$rows, &$errors, &$warnings) {
            if (! $ok) {
                $level === 'ERROR' ? $errors++ : $warnings++;
            }

            $rows[] = [$ok ? 'OK' : $level, $label, $ok ? '' : $detail];
        };

        $check(config('app.env') === 'production', 'APP_ENV', 'Harus "production".');
        $check(config('app.debug') === false, 'APP_DEBUG', 'Harus false agar detail error tidak bocor.');
        $check(filled(config('app.key')), 'APP_KEY', 'Belum diisi. Jalankan php artisan key:generate.');
        $check(str_starts_with((string) config('app.url'), 'https://'), 'APP_URL', 'Harus memakai https://.');

        $check((bool) config('session.secure'), 'SESSION_SECURE_COOKIE', 'Harus true agar cookie sesi hanya lewat HTTPS.');
        $check((bool) config('session.http_only'), 'SESSION_HTTP_ONLY', 'Harus true.');
        $check(in_array(config('session.same_site'), ['lax', 'strict'], true), 'SESSION_SAME_SITE', 'Gunakan lax atau strict.');
        $check((bool) config('session.encrypt'), 'SESSION_ENCRYPT', 'Disarankan true.', 'WARN');

        $check(config('broseven.security.csp') === 'enforce', 'SECURITY_CSP', 'Saat ini "'.config('broseven.security.csp').'". Ubah ke enforce setelah laporan CSP bersih.', 'WARN');
        $check((bool) config('broseven.security.hsts'), 'SECURITY_HSTS', 'Aktifkan setelah HTTPS berjalan stabil.', 'WARN');

        $admins = User::query()->where('role', 'super_admin')->get();
        $check($admins->isNotEmpty(), 'Super Admin', 'Belum ada. Jalankan: php artisan db:seed --class=SuperAdminSeeder --force');
        $check(
            $admins->every(fn ($admin) => ! Hash::check(self::PLACEHOLDER_PASSWORD, $admin->password)),
            'Password Super Admin',
            'Masih memakai password contoh. Ganti segera.'
        );
        $check(User::query()->where('email', 'like', '%@broseven.test')->doesntExist(), 'Akun demo', 'Akun *@broseven.test masih ada. Hapus sebelum produksi.');

        $db = (array) config('database.connections.'.config('database.default'), []);
        $check(! (($db['username'] ?? null) === 'root' && blank($db['password'] ?? null)), 'Kredensial database', 'Jangan memakai root tanpa password.');

        $reverb = config('broadcasting.default') === 'reverb';
        $check($reverb, 'BROADCAST_CONNECTION', 'Bukan reverb: game hanya memakai polling cadangan.', 'WARN');

        if ($reverb) {
            $check(data_get(config('reverb'), 'apps.apps.0.options.scheme') === 'https', 'REVERB_SCHEME', 'Harus https agar WebSocket memakai wss.');
            $origins = (array) data_get(config('reverb'), 'apps.apps.0.allowed_origins', []);
            $check(! in_array('*', $origins, true), 'REVERB_ALLOWED_ORIGINS', 'Masih "*". Batasi ke domain Anda.', 'WARN');
        }

        $check(
            file_exists(public_path('build/manifest.json')) || file_exists(public_path('build/.vite/manifest.json')),
            'Aset frontend',
            'Belum di-build. Jalankan npm run build.'
        );
        $check(! file_exists(public_path('hot')), 'public/hot', 'File dev server tertinggal. Hapus public/hot.');
        $check(is_link(public_path('storage')) || is_dir(public_path('storage')), 'Storage link', 'Jalankan php artisan storage:link.');
        $check(config('mail.default') !== 'log', 'MAIL_MAILER', 'Masih "log": email reset password tidak terkirim.', 'WARN');
        $check($this->laravel->configurationIsCached(), 'Cache konfigurasi', 'Jalankan php artisan optimize.', 'WARN');
        $check($this->laravel->routesAreCached(), 'Cache route', 'Jalankan php artisan optimize.', 'WARN');

        $this->table(['Status', 'Pemeriksaan', 'Keterangan'], $rows);
        $this->line("Galat: {$errors} | Peringatan: {$warnings}");

        return $errors > 0 ? self::FAILURE : self::SUCCESS;
    }
}