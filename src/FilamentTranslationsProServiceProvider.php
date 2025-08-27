<?php

namespace Syriable\FilamentTranslationsPro;

use Filament\Support\Assets\Css;
use Filament\Support\Assets\Js;
use Filament\Support\Facades\FilamentAsset;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Spatie\LaravelPackageTools\Commands\InstallCommand;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;
use Syriable\FilamentTranslationsPro\Commands\CleanCommand;
use Syriable\FilamentTranslationsPro\Commands\ContributorCommand;
use Syriable\FilamentTranslationsPro\Commands\ExportCommand;
use Syriable\FilamentTranslationsPro\Commands\ImportCommand;
use Syriable\FilamentTranslationsPro\Commands\InstallCommand as PackageInstallCommand;
use Syriable\FilamentTranslationsPro\Commands\PublishCommand;
use Syriable\FilamentTranslationsPro\Commands\ScanCommand;
use Syriable\FilamentTranslationsPro\Commands\CacheClearCommand;
use Syriable\FilamentTranslationsPro\Http\Middleware\AuthorizeTranslationAccess;
use Syriable\FilamentTranslationsPro\Services\TranslationManager;
use Syriable\FilamentTranslationsPro\Services\TranslationScanner;
use Syriable\FilamentTranslationsPro\Services\TranslationImporter;
use Syriable\FilamentTranslationsPro\Services\TranslationExporter;
use Syriable\FilamentTranslationsPro\Services\GoogleTranslateService;

class FilamentTranslationsProServiceProvider extends PackageServiceProvider
{
    /**
     * The package name.
     */
    public static string $name = 'filament-translations-pro';

    /**
     * The package namespace.
     */
    public static string $namespace = 'filament-translations-pro';

    /**
     * Configure the package.
     */
    public function configurePackage(Package $package): void
    {
        $package
            ->name(static::$name)
            ->hasConfigFile()
            ->hasViews()
            ->hasTranslations()
            ->hasRoute('web')
            ->hasMigrations([
                '2024_01_01_000001_create_translations_table',
                '2024_01_01_000002_create_translation_groups_table',
                '2024_01_01_000003_create_translation_contributors_table',
                '2024_01_01_000004_create_translation_history_table',
                '2024_01_01_000005_create_translation_imports_table',
                '2024_01_01_000006_create_translation_scan_results_table',
                '2024_01_01_000007_create_translation_settings_table',
            ])
            ->hasCommands([
                PackageInstallCommand::class,
                ImportCommand::class,
                ExportCommand::class,
                ScanCommand::class,
                ContributorCommand::class,
                CleanCommand::class,
                PublishCommand::class,
                CacheClearCommand::class,
            ])
            ->hasInstallCommand(function (InstallCommand $command) {
                $command
                    ->startWith(function (InstallCommand $command) {
                        $command->info('Installing Filament Translations Pro...');
                    })
                    ->publishConfigFile()
                    ->publishMigrations()
                    ->askToRunMigrations()
                    ->copyAndRegisterServiceProviderInApp()
                    ->askToStarRepoOnGitHub('syriable/filament-translations-pro')
                    ->endWith(function (InstallCommand $command) {
                        $command->info('Filament Translations Pro has been installed successfully!');
                        $command->info('');
                        $command->info('Next steps:');
                        $command->info('1. Run `php artisan filament-translations-pro:install` to complete the setup');
                        $command->info('2. Register the plugin in your Panel Provider');
                        $command->info('3. Run `php artisan filament-translations-pro:import` to import existing translations');
                        $command->info('');
                        $command->info('Visit the documentation for more information: https://github.com/syriable/filament-translations-pro');
                    });
            });
    }

    /**
     * Register any application services.
     */
    public function register(): void
    {
        parent::register();

        // Register the main plugin class
        $this->app->singleton(FilamentTranslationsProPlugin::class);

        // Register services
        $this->registerServices();

        // Register middleware
        $this->registerMiddleware();
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        parent::boot();

        // Load helpers
        $this->loadHelpers();

        // Register Blade components
        $this->registerBladeComponents();

        // Register Livewire components
        $this->registerLivewireComponents();

        // Configure models
        $this->configureModels();

        // Publish assets
        $this->publishAssets();
    }

    /**
     * Bootstrap package after booting.
     */
    public function packageBooted(): void
    {
        // Register assets
        $this->registerAssets();

        // Register macros
        $this->registerMacros();

        // Register policies
        $this->registerPolicies();

        // Load routes if API is enabled
        if (config('filament-translations-pro.api.enabled', false)) {
            $this->loadApiRoutes();
        }
    }

    /**
     * Register package services.
     */
    protected function registerServices(): void
    {
        // Translation Manager
        $this->app->singleton(TranslationManager::class, function ($app) {
            return new TranslationManager(
                $app['files'],
                $app['cache.store'],
                $app['config']
            );
        });

        $this->app->alias(TranslationManager::class, 'translation.manager');

        // Translation Scanner
        $this->app->singleton(TranslationScanner::class, function ($app) {
            return new TranslationScanner(
                $app['files'],
                $app['config']
            );
        });

        $this->app->alias(TranslationScanner::class, 'translation.scanner');

        // Translation Importer
        $this->app->singleton(TranslationImporter::class, function ($app) {
            return new TranslationImporter(
                $app[TranslationManager::class],
                $app['files'],
                $app['config']
            );
        });

        $this->app->alias(TranslationImporter::class, 'translation.importer');

        // Translation Exporter
        $this->app->singleton(TranslationExporter::class, function ($app) {
            return new TranslationExporter(
                $app[TranslationManager::class],
                $app['files'],
                $app['config']
            );
        });

        $this->app->alias(TranslationExporter::class, 'translation.exporter');

        // Google Translate Service
        $this->app->singleton(GoogleTranslateService::class, function ($app) {
            return new GoogleTranslateService(
                $app['config']->get('filament-translations-pro.google_translate.api_key')
            );
        });

        $this->app->alias(GoogleTranslateService::class, 'translation.google');
    }

    /**
     * Register middleware.
     */
    protected function registerMiddleware(): void
    {
        $this->app['router']->aliasMiddleware(
            'authorize-translation-access',
            AuthorizeTranslationAccess::class
        );
    }

    /**
     * Load helper files.
     */
    protected function loadHelpers(): void
    {
        $helpersPath = __DIR__ . '/helpers.php';
        
        if (file_exists($helpersPath)) {
            require_once $helpersPath;
        }
    }

    /**
     * Register Blade components.
     */
    protected function registerBladeComponents(): void
    {
        Blade::componentNamespace('Syriable\\FilamentTranslationsPro\\View\\Components', 'filament-translations-pro');
        
        // Register specific components
        Blade::component('filament-translations-pro::components.translation-status', 'translation-status');
        Blade::component('filament-translations-pro::components.translation-progress', 'translation-progress');
        Blade::component('filament-translations-pro::components.locale-switcher', 'locale-switcher');
    }

    /**
     * Register Livewire components.
     */
    protected function registerLivewireComponents(): void
    {
        // Register Livewire components if needed
        // Example:
        // Livewire::component('filament-translations-pro::translation-editor', TranslationEditor::class);
    }

    /**
     * Configure models.
     */
    protected function configureModels(): void
    {
        // Set the user model for relationships
        $userModel = config('auth.providers.users.model', 'App\\Models\\User');
        
        // You can add model configurations here if needed
    }

    /**
     * Register assets.
     */
    protected function registerAssets(): void
    {
        FilamentAsset::register(
            assets: [
                Css::make('filament-translations-pro', __DIR__ . '/../resources/dist/filament-translations-pro.css')
                    ->loadedOnRequest(),
                Js::make('filament-translations-pro', __DIR__ . '/../resources/dist/filament-translations-pro.js')
                    ->loadedOnRequest(),
            ],
            package: 'syriable/filament-translations-pro'
        );
    }

    /**
     * Publish package assets.
     */
    protected function publishAssets(): void
    {
        // Publish config
        $this->publishes([
            __DIR__ . '/../config/filament-translations-pro.php' => config_path('filament-translations-pro.php'),
        ], 'filament-translations-pro-config');

        // Publish migrations
        $this->publishes([
            __DIR__ . '/../database/migrations' => database_path('migrations'),
        ], 'filament-translations-pro-migrations');

        // Publish seeders
        $this->publishes([
            __DIR__ . '/../database/seeders' => database_path('seeders'),
        ], 'filament-translations-pro-seeders');

        // Publish views
        $this->publishes([
            __DIR__ . '/../resources/views' => resource_path('views/vendor/filament-translations-pro'),
        ], 'filament-translations-pro-views');

        // Publish language files
        $this->publishes([
            __DIR__ . '/../resources/lang' => lang_path('vendor/filament-translations-pro'),
        ], 'filament-translations-pro-lang');

        // Publish assets
        $this->publishes([
            __DIR__ . '/../resources/dist' => public_path('vendor/filament-translations-pro'),
        ], 'filament-translations-pro-assets');
    }

    /**
     * Register macros.
     */
    protected function registerMacros(): void
    {
        // Add any Collection or other macros here
        // Example:
        // Collection::macro('translationsByLocale', function () {
        //     return $this->groupBy('locale');
        // });
    }

    /**
     * Register policies.
     */
    protected function registerPolicies(): void
    {
        // Register model policies
        // Gate::policy(Translation::class, TranslationPolicy::class);
        // Gate::policy(Contributor::class, ContributorPolicy::class);
    }

    /**
     * Load API routes.
     */
    protected function loadApiRoutes(): void
    {
        Route::prefix('api/translations')
            ->middleware(['api', 'authorize-translation-access'])
            ->name('api.translations.')
            ->group(__DIR__ . '/../routes/api.php');
    }

    /**
     * Get the services provided by the provider.
     */
    public function provides(): array
    {
        return [
            TranslationManager::class,
            TranslationScanner::class,
            TranslationImporter::class,
            TranslationExporter::class,
            GoogleTranslateService::class,
            'translation.manager',
            'translation.scanner',
            'translation.importer',
            'translation.exporter',
            'translation.google',
        ];
    }
}