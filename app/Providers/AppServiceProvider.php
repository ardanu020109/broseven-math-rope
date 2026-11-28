<?php

namespace App\Providers;

use App\Models\WebsiteSetting;
use App\Services\WebsiteSettingService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        ResetPassword::createUrlUsing(function (object $notifiable, string $token) {
            return rtrim(config('app.url'), '/')
                .'/reset-password/'.$token
                .'?email='.urlencode($notifiable->getEmailForPasswordReset());
        });

        // migrate:fresh, db:wipe, dan sejenisnya diblokir di produksi.
        DB::prohibitDestructiveCommands($this->app->isProduction());

        if ($this->app->isProduction() && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        // Dibaca dari config (bukan dari bootstrap/app.php) karena .env belum terbaca di sana.
        $proxies = config('broseven.security.trusted_proxies');

        if (filled($proxies) && method_exists(TrustProxies::class, 'at')) {
            TrustProxies::at($proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }

        // Cache pengaturan landing page dibersihkan otomatis setiap kali pengaturan berubah.
        $flush = fn () => Cache::forget(WebsiteSettingService::CACHE_KEY);
        WebsiteSetting::saved($flush);
        WebsiteSetting::deleted($flush);
    }
}