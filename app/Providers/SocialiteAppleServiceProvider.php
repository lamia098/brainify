<?php

namespace App\Providers;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/** Registers the Apple driver from socialiteproviders/apple. Listed in bootstrap/providers.php. */
class SocialiteAppleServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if (class_exists(\SocialiteProviders\Manager\SocialiteWasCalled::class)) {
            Event::listen(\SocialiteProviders\Manager\SocialiteWasCalled::class, [\SocialiteProviders\Apple\AppleExtendSocialite::class, 'handle']);
        }
    }
}
