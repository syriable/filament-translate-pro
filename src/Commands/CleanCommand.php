<?php

namespace Syriable\FilamentTranslationsPro\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

class CleanCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'filament-translations-pro:clean
                            {--force : Force the operation in production}
                            {--keep-data : Keep translation data}
                            {--keep-config : Keep configuration file}
                            {--keep-assets : Keep published assets}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clean up and uninstall Filament Translations Pro package';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->warn('⚠️ This command will remove Filament Translations Pro from your application.');
        $this->newLine();

        // Check environment
        if (app()->environment('production') && !$this->option('force')) {
            $this->error('Application is in production. Use --force to continue.');
            return self::FAILURE;
        }

        // Confirm action
        if (!$this->confirm('Are you sure you want to uninstall Filament Translations Pro?', false)) {
            $this->info('Uninstall cancelled.');
            return self::SUCCESS;
        }

        $this->newLine();
        $this->info('🧹 Starting cleanup...');
        $this->newLine();

        // Drop database tables
        if (!$this->option('keep-data')) {
            $this->dropDatabaseTables();
        }

        // Remove configuration
        if (!$this->option('keep-config')) {
            $this->removeConfiguration();
        }

        // Remove published assets
        if (!$this->option('keep-assets')) {
            $this->removeAssets();
        }

        // Clear caches
        $this->clearCaches();

        // Display completion message
        $this->displayCompletion();

        return self::SUCCESS;
    }

    /**
     * Drop database tables.
     */
    protected function dropDatabaseTables(): void
    {
        $this->info('📦 Dropping database tables...');

        $tables = [
            config('filament-translations-pro.tables.translation_settings', 'translation_settings'),
            config('filament-translations-pro.tables.translation_scan_results', 'translation_scan_results'),
            config('filament-translations-pro.tables.translation_imports', 'translation_imports'),
            config('filament-translations-pro.tables.translation_history', 'translation_history'),
            config('filament-translations-pro.tables.contributors', 'translation_contributors'),
            config('filament-translations-pro.tables.translation_groups', 'translation_groups'),
            config('filament-translations-pro.tables.translations', 'translations'),
        ];

        foreach ($tables as $table) {
            if (Schema::hasTable($table)) {
                Schema::dropIfExists($table);
                $this->line("  Dropped table: {$table}");
            }
        }

        // Remove migrations from database
        DB::table('migrations')
            ->where('migration', 'like', '%create_translations%')
            ->orWhere('migration', 'like', '%create_translation_%')
            ->delete();

        $this->info('✅ Database tables dropped successfully.');
        $this->newLine();
    }

    /**
     * Remove configuration files.
     */
    protected function removeConfiguration(): void
    {
        $this->info('⚙️ Removing configuration...');

        $configFile = config_path('filament-translations-pro.php');
        
        if (File::exists($configFile)) {
            File::delete($configFile);
            $this->line('  Removed: config/filament-translations-pro.php');
        }

        // Remove from .env
        $this->removeEnvVariables();

        $this->info('✅ Configuration removed successfully.');
        $this->newLine();
    }

    /**
     * Remove published assets.
     */
    protected function removeAssets(): void
    {
        $this->info('🎨 Removing published assets...');

        // Remove views
        $viewsPath = resource_path('views/vendor/filament-translations-pro');
        if (File::exists($viewsPath)) {
            File::deleteDirectory($viewsPath);
            $this->line('  Removed: views/vendor/filament-translations-pro');
        }

        // Remove language files
        $langPath = lang_path('vendor/filament-translations-pro');
        if (File::exists($langPath)) {
            File::deleteDirectory($langPath);
            $this->line('  Removed: lang/vendor/filament-translations-pro');
        }

        // Remove public assets
        $publicPath = public_path('vendor/filament-translations-pro');
        if (File::exists($publicPath)) {
            File::deleteDirectory($publicPath);
            $this->line('  Removed: public/vendor/filament-translations-pro');
        }

        // Remove storage directories
        $storagePaths = [
            storage_path('app/translations-backup'),
            storage_path('app/translations-export'),
            storage_path('app/translations-import'),
            storage_path('app/translations-scan'),
        ];

        foreach ($storagePaths as $path) {
            if (File::exists($path)) {
                File::deleteDirectory($path);
                $this->line("  Removed: {$path}");
            }
        }

        $this->info('✅ Assets removed successfully.');
        $this->newLine();
    }

    /**
     * Remove environment variables.
     */
    protected function removeEnvVariables(): void
    {
        $envFile = app()->environmentFilePath();
        
        if (!File::exists($envFile)) {
            return;
        }

        $content = File::get($envFile);
        
        // Remove FTP_ prefixed variables
        $patterns = [
            '/^FTP_.*$/m',
            '/^GOOGLE_TRANSLATE_.*$/m',
        ];
        
        foreach ($patterns as $pattern) {
            $content = preg_replace($pattern, '', $content);
        }
        
        // Clean up multiple blank lines
        $content = preg_replace('/\n\s*\n\s*\n/', "\n\n", $content);
        
        File::put($envFile, $content);
        
        $this->line('  Cleaned environment variables');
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
     * Display completion message.
     */
    protected function displayCompletion(): void
    {
        $this->newLine();
        $this->info('✅ Filament Translations Pro has been uninstalled successfully!');
        $this->newLine();

        $steps = [
            ['1. Remove the plugin from your Panel Provider'],
            ['2. Run `composer remove syriable/filament-translations-pro`'],
            ['3. Remove any custom code that references the package'],
        ];

        if ($this->option('keep-data')) {
            $steps[] = ['4. Database tables were kept and can be manually removed later'];
        }

        $this->table(['Next Steps'], $steps);
        
        $this->newLine();
        $this->line('Thank you for using Filament Translations Pro!');
        $this->line('If you have any feedback, please visit: https://github.com/syriable/filament-translations-pro/issues');
        $this->newLine();
    }
}