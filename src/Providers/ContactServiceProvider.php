<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineContact\Providers;

use Illuminate\Support\ServiceProvider;
use MoonShine\Contracts\Core\DependencyInjection\CoreContract;
use MoonShine\Laravel\DependencyInjection\MoonShineConfigurator;
use SchilinskiAlexander\MoonShineContact\Contracts\ContactCustomerLookup;
use SchilinskiAlexander\MoonShineContact\Contracts\ContactEmailCheck;
use SchilinskiAlexander\MoonShineContact\MoonShine\SubmissionResource;
use SchilinskiAlexander\MoonShineContact\Support\NullContactCustomerLookup;
use SchilinskiAlexander\MoonShineContact\Support\NullContactEmailCheck;

final class ContactServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../../config/moonshine-contact.php', 'moonshine-contact');

        // Ohne eigene Prüfung der Anwendung: alle Absender-Adressen erlaubt.
        $this->app->bindIf(ContactEmailCheck::class, NullContactEmailCheck::class);

        // Ohne Kundenkonten der Anwendung: beim Klick auf den Namen nur der Verlauf.
        $this->app->bindIf(ContactCustomerLookup::class, NullContactCustomerLookup::class);
    }

    /**
     * @param  CoreContract<MoonShineConfigurator>  $core
     */
    public function boot(CoreContract $core): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../../database/migrations');
        $this->loadTranslationsFrom(__DIR__.'/../../lang', 'moonshine-contact');
        $this->loadViewsFrom(__DIR__.'/../../resources/views', 'moonshine-contact');
        $this->loadRoutesFrom(__DIR__.'/../../routes/web.php');

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../../config/moonshine-contact.php' => config_path('moonshine-contact.php'),
            ], 'moonshine-contact-config');

            $this->publishes([
                __DIR__.'/../../lang' => $this->app->langPath('vendor/moonshine-contact'),
            ], 'moonshine-contact-lang');

            $this->publishes([
                __DIR__.'/../../resources/views' => resource_path('views/vendor/moonshine-contact'),
            ], 'moonshine-contact-views');
        }

        $core->resources([
            SubmissionResource::class,
        ]);
    }
}
