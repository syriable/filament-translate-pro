<?php

namespace Syriable\FilamentTranslationsPro\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Symfony\Component\Console\Input\InputOption;

class InstallCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'filament-translations-pro:install
                            {--force : Force the operation to run when in production}
                            {--with-dummy-data : Include dummy data for testing}
                            {--skip-migrations : Skip running migrations}
                            {--skip-seeders : Skip running seeders}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Install Filament Translations Pro package';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->newLine();
        $this->info('🚀 Installing Filament Translations Pro...');
        $this->newLine();

        // Check environment
        if ($this->isProduction() && !$this->option('force')) {
            $this->error('Application is in production. Use --force to continue.');
            return self::FAILURE;
        }

        // Publish configuration
        $this->publishConfiguration();

        // Run migrations
        if (!$this->option('skip-migrations')) {
            $this->runMigrations();
        }

        // Run seeders
        if (!$this->option('skip-seeders')) {
            $this->runSeeders();
        }

        // Create storage directories
        $this->createStorageDirectories();

        // Import existing translations
        if ($this->confirm('Would you like to import existing translation files?', true)) {
            $this->importTranslations();
        }

        // Create first contributor
        if ($this->confirm('Would you like to create an admin contributor?', true)) {
            $this->createContributor();
        }

        // Setup Google Translate
        if ($this->confirm('Would you like to configure Google Translate integration?', false)) {
            $this->setupGoogleTranslate();
        }

        // Add dummy data if requested
        if ($this->option('with-dummy-data')) {
            $this->addDummyData();
        }

        // Clear caches
        $this->clearCaches();

        // Display success message
        $this->displaySuccessMessage();

        return self::SUCCESS;
    }

    /**
     * Check if application is in production.
     */
    protected function isProduction(): bool
    {
        return app()->environment('production');
    }

    /**
     * Publish package configuration.
     */
    protected function publishConfiguration(): void
    {
        $this->info('📋 Publishing configuration...');
        
        Artisan::call('vendor:publish', [
            '--tag' => 'filament-translations-pro-config',
            '--force' => true,
        ], $this->output);

        Artisan::call('vendor:publish', [
            '--tag' => 'filament-translations-pro-assets',
            '--force' => true,
        ], $this->output);

        $this->info('✅ Configuration published successfully.');
        $this->newLine();
    }

    /**
     * Run database migrations.
     */
    protected function runMigrations(): void
    {
        $this->info('🗄️ Running migrations...');
        
        Artisan::call('migrate', ['--force' => true], $this->output);
        
        $this->info('✅ Migrations completed successfully.');
        $this->newLine();
    }

    /**
     * Run database seeders.
     */
    protected function runSeeders(): void
    {
        $this->info('🌱 Running seeders...');
        
        Artisan::call('db:seed', [
            '--class' => 'Syriable\\FilamentTranslationsPro\\Database\\Seeders\\DatabaseSeeder',
            '--force' => true,
        ], $this->output);
        
        $this->info('✅ Seeders completed successfully.');
        $this->newLine();
    }

    /**
     * Create storage directories.
     */
    protected function createStorageDirectories(): void
    {
        $this->info('📁 Creating storage directories...');
        
        $directories = [
            storage_path('app/translations-backup'),
            storage_path('app/translations-export'),
            storage_path('app/translations-import'),
            storage_path('app/translations-scan'),
        ];
        
        foreach ($directories as $directory) {
            if (!File::exists($directory)) {
                File::makeDirectory($directory, 0755, true);
                $this->line("  Created: {$directory}");
            }
        }
        
        $this->info('✅ Storage directories created successfully.');
        $this->newLine();
    }

    /**
     * Import existing translations.
     */
    protected function importTranslations(): void
    {
        $this->info('📥 Importing existing translations...');
        
        Artisan::call('filament-translations-pro:import', [
            '--silent' => true,
        ], $this->output);
        
        $this->info('✅ Translations imported successfully.');
        $this->newLine();
    }

    /**
     * Create admin contributor.
     */
    protected function createContributor(): void
    {
        $this->info('👤 Creating admin contributor...');
        
        Artisan::call('filament-translations-pro:contributor', [], $this->output);
        
        $this->newLine();
    }

    /**
     * Setup Google Translate.
     */
    protected function setupGoogleTranslate(): void
    {
        $this->info('🌐 Setting up Google Translate...');
        
        $apiKey = $this->secret('Enter your Google Translate API key');
        
        if ($apiKey) {
            $this->updateEnvironmentVariable('FTP_GOOGLE_TRANSLATE_ENABLED', 'true');
            $this->updateEnvironmentVariable('FTP_GOOGLE_TRANSLATE_API_KEY', $apiKey);
            
            $this->info('✅ Google Translate configured successfully.');
        } else {
            $this->warn('⚠️ Google Translate setup skipped.');
        }
        
        $this->newLine();
    }

    /**
     * Add dummy data for testing.
     */
    protected function addDummyData(): void
    {
        $this->info('🎲 Adding dummy data...');
        
        // Add dummy translations
        $locales = config('filament-translations-pro.supported_locales', ['en' => 'English']);
        $groups = ['app', 'auth', 'validation', 'messages'];
        $keys = ['welcome', 'login', 'logout', 'submit', 'cancel', 'save', 'delete', 'edit'];
        
        foreach ($groups as $group) {
            foreach ($keys as $key) {
                foreach (array_keys($locales) as $locale) {
                    \Syriable\FilamentTranslationsPro\Models\Translation::create([
                        'group' => $group,
                        'key' => $key,
                        'locale' => $locale,
                        'value' => $locale === 'en' ? ucfirst($key) : null,
                        'status' => $locale === 'en' ? 'approved' : 'pending',
                    ]);
                }
            }
        }
        
        $this->info('✅ Dummy data added successfully.');
        $this->newLine();
    }

    /**
     * Clear application caches.
     */
    protected function clearCaches(): void
    {
        $this->info('🧹 Clearing caches...');
        
        Artisan::call('cache:clear', [], $this->output);
        Artisan::call('config:clear', [], $this->output);
        Artisan::call('view:clear', [], $this->output);
        
        $this->info('✅ Caches cleared successfully.');
        $this->newLine();
    }

    /**
     * Display success message.
     */
    protected function displaySuccessMessage(): void
    {
        $this->newLine();
        $this->info('🎉 Filament Translations Pro has been installed successfully!');
        $this->newLine();
        
        $this->table(
            ['Next Steps'],
            [
                ['1. Register the plugin in your Panel Provider'],
                ['2. Visit /admin/translations to manage translations'],
                ['3. Configure additional settings in config/filament-translations-pro.php'],
                ['4. Run `php artisan filament-translations-pro:scan` to find missing translations'],
            ]
        );
        
        $this->newLine();
        $this->line('📚 Documentation: https://github.com/syriable/filament-translations-pro');
        $this->line('💬 Support: https://github.com/syriable/filament-translations-pro/issues');
        $this->newLine();
    }

    /**
     * Update environment variable.
     */
    protected function updateEnvironmentVariable(string $key, string $value): void
    {
        $envFile = app()->environmentFilePath();
        $str = File::get($envFile);

        if (strpos($str, "{$key}=") !== false) {
            $str = preg_replace("/{$key}=.*/", "{$key}={$value}", $str);
        } else {
            $str .= "\n{$key}={$value}\n";
        }

        File::put($envFile, $str);
    }
}