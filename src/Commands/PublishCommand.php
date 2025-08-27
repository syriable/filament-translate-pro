<?php

namespace Syriable\FilamentTranslationsPro\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

class PublishCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'filament-translations-pro:publish
                            {--force : Overwrite existing files}
                            {--config : Publish only configuration}
                            {--migrations : Publish only migrations}
                            {--seeders : Publish only seeders}
                            {--views : Publish only views}
                            {--lang : Publish only language files}
                            {--assets : Publish only assets}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Publish Filament Translations Pro assets and configuration';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('📦 Publishing Filament Translations Pro assets...');
        $this->newLine();

        $force = $this->option('force');
        $publishAll = !$this->hasSpecificOption();

        // Publish configuration
        if ($publishAll || $this->option('config')) {
            $this->publishConfig($force);
        }

        // Publish migrations
        if ($publishAll || $this->option('migrations')) {
            $this->publishMigrations($force);
        }

        // Publish seeders
        if ($publishAll || $this->option('seeders')) {
            $this->publishSeeders($force);
        }

        // Publish views
        if ($publishAll || $this->option('views')) {
            $this->publishViews($force);
        }

        // Publish language files
        if ($publishAll || $this->option('lang')) {
            $this->publishLanguageFiles($force);
        }

        // Publish assets
        if ($publishAll || $this->option('assets')) {
            $this->publishAssets($force);
        }

        $this->newLine();
        $this->info('✅ Publishing completed successfully!');
        
        return self::SUCCESS;
    }

    /**
     * Check if any specific option is set.
     */
    protected function hasSpecificOption(): bool
    {
        return $this->option('config') ||
               $this->option('migrations') ||
               $this->option('seeders') ||
               $this->option('views') ||
               $this->option('lang') ||
               $this->option('assets');
    }

    /**
     * Publish configuration file.
     */
    protected function publishConfig(bool $force = false): void
    {
        $this->info('📋 Publishing configuration...');
        
        $params = [
            '--tag' => 'filament-translations-pro-config',
        ];
        
        if ($force) {
            $params['--force'] = true;
        }
        
        Artisan::call('vendor:publish', $params, $this->output);
        
        $this->line('  ✅ Configuration published');
    }

    /**
     * Publish migration files.
     */
    protected function publishMigrations(bool $force = false): void
    {
        $this->info('🗄️ Publishing migrations...');
        
        $params = [
            '--tag' => 'filament-translations-pro-migrations',
        ];
        
        if ($force) {
            $params['--force'] = true;
        }
        
        Artisan::call('vendor:publish', $params, $this->output);
        
        $this->line('  ✅ Migrations published');
    }

    /**
     * Publish seeder files.
     */
    protected function publishSeeders(bool $force = false): void
    {
        $this->info('🌱 Publishing seeders...');
        
        $params = [
            '--tag' => 'filament-translations-pro-seeders',
        ];
        
        if ($force) {
            $params['--force'] = true;
        }
        
        Artisan::call('vendor:publish', $params, $this->output);
        
        $this->line('  ✅ Seeders published');
    }

    /**
     * Publish view files.
     */
    protected function publishViews(bool $force = false): void
    {
        $this->info('👁️ Publishing views...');
        
        $params = [
            '--tag' => 'filament-translations-pro-views',
        ];
        
        if ($force) {
            $params['--force'] = true;
        }
        
        Artisan::call('vendor:publish', $params, $this->output);
        
        $this->line('  ✅ Views published');
    }

    /**
     * Publish language files.
     */
    protected function publishLanguageFiles(bool $force = false): void
    {
        $this->info('🌐 Publishing language files...');
        
        $params = [
            '--tag' => 'filament-translations-pro-lang',
        ];
        
        if ($force) {
            $params['--force'] = true;
        }
        
        Artisan::call('vendor:publish', $params, $this->output);
        
        $this->line('  ✅ Language files published');
    }

    /**
     * Publish assets.
     */
    protected function publishAssets(bool $force = false): void
    {
        $this->info('🎨 Publishing assets...');
        
        $params = [
            '--tag' => 'filament-translations-pro-assets',
        ];
        
        if ($force) {
            $params['--force'] = true;
        }
        
        Artisan::call('vendor:publish', $params, $this->output);
        
        $this->line('  ✅ Assets published');
    }
}