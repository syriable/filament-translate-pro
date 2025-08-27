<?php

namespace Syriable\FilamentTranslationsPro\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Syriable\FilamentTranslationsPro\Models\Translation;
use Syriable\FilamentTranslationsPro\Models\TranslationGroup;
use Syriable\FilamentTranslationsPro\Models\TranslationImport;
use Syriable\FilamentTranslationsPro\Services\TranslationImporter;

class ImportCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'filament-translations-pro:import
                            {--group=* : Specific groups to import}
                            {--locale=* : Specific locales to import}
                            {--fresh : Delete all existing translations before import}
                            {--overwrite : Overwrite existing translations}
                            {--include-vendor : Include vendor translations}
                            {--silent : Run without output}
                            {--dry-run : Run without making changes}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import translations from language files to database';

    /**
     * The translation importer instance.
     */
    protected TranslationImporter $importer;

    /**
     * Import tracking.
     */
    protected ?TranslationImport $importRecord = null;

    /**
     * Statistics.
     */
    protected array $stats = [
        'total' => 0,
        'imported' => 0,
        'updated' => 0,
        'skipped' => 0,
        'failed' => 0,
    ];

    /**
     * Create a new command instance.
     */
    public function __construct(TranslationImporter $importer)
    {
        parent::__construct();
        $this->importer = $importer;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if (!$this->option('silent')) {
            $this->info('🔄 Starting translation import...');
            $this->newLine();
        }

        // Initialize import record
        $this->initializeImport();

        try {
            // Fresh import if requested
            if ($this->option('fresh')) {
                $this->freshImport();
            }

            // Import PHP translation files
            $this->importPhpTranslations();

            // Import JSON translation files
            $this->importJsonTranslations();

            // Import vendor translations if requested
            if ($this->option('include-vendor')) {
                $this->importVendorTranslations();
            }

            // Update group progress
            $this->updateGroupProgress();

            // Finalize import
            $this->finalizeImport(true);

            // Display results
            if (!$this->option('silent')) {
                $this->displayResults();
            }

            return self::SUCCESS;
        } catch (\Exception $e) {
            $this->finalizeImport(false, $e->getMessage());
            
            if (!$this->option('silent')) {
                $this->error('❌ Import failed: ' . $e->getMessage());
            }
            
            return self::FAILURE;
        }
    }

    /**
     * Initialize import record.
     */
    protected function initializeImport(): void
    {
        if ($this->option('dry-run')) {
            return;
        }

        $this->importRecord = TranslationImport::create([
            'type' => 'import',
            'batch_id' => Str::uuid(),
            'status' => 'processing',
            'source' => 'file',
            'options' => [
                'groups' => $this->option('group'),
                'locales' => $this->option('locale'),
                'overwrite' => $this->option('overwrite'),
                'include_vendor' => $this->option('include-vendor'),
            ],
            'user_id' => auth()->id(),
            'started_at' => now(),
        ]);
    }

    /**
     * Fresh import - delete all existing translations.
     */
    protected function freshImport(): void
    {
        if (!$this->option('silent')) {
            $this->warn('⚠️ Deleting all existing translations...');
        }

        if (!$this->option('dry-run')) {
            Translation::truncate();
            TranslationGroup::truncate();
        }

        if (!$this->option('silent')) {
            $this->info('✅ Existing translations deleted.');
            $this->newLine();
        }
    }

    /**
     * Import PHP translation files.
     */
    protected function importPhpTranslations(): void
    {
        if (!$this->option('silent')) {
            $this->info('📁 Importing PHP translation files...');
        }

        $langPath = lang_path();
        $locales = $this->option('locale') ?: $this->getAvailableLocales($langPath);
        $groups = $this->option('group') ?: $this->getAvailableGroups($langPath);

        foreach ($locales as $locale) {
            $localePath = $langPath . '/' . $locale;
            
            if (!File::exists($localePath)) {
                continue;
            }

            foreach ($groups as $group) {
                $filePath = $localePath . '/' . $group . '.php';
                
                if (!File::exists($filePath)) {
                    continue;
                }

                $this->importPhpFile($filePath, $locale, $group);
            }
        }
    }

    /**
     * Import a PHP translation file.
     */
    protected function importPhpFile(string $filePath, string $locale, string $group): void
    {
        if (!$this->option('silent')) {
            $this->line("  Importing {$locale}/{$group}.php");
        }

        $translations = include $filePath;
        
        if (!is_array($translations)) {
            return;
        }

        // Ensure group exists
        $this->ensureGroupExists($group, false);

        // Import translations recursively
        $this->importTranslationsRecursive($translations, $locale, $group);
    }

    /**
     * Import translations recursively.
     */
    protected function importTranslationsRecursive(array $translations, string $locale, string $group, string $prefix = ''): void
    {
        foreach ($translations as $key => $value) {
            $fullKey = $prefix ? "{$prefix}.{$key}" : $key;
            
            if (is_array($value)) {
                $this->importTranslationsRecursive($value, $locale, $group, $fullKey);
            } else {
                $this->importTranslation($group, $fullKey, $locale, $value);
            }
        }
    }

    /**
     * Import JSON translation files.
     */
    protected function importJsonTranslations(): void
    {
        if (!$this->option('silent')) {
            $this->info('📁 Importing JSON translation files...');
        }

        $langPath = lang_path();
        $locales = $this->option('locale') ?: $this->getAvailableLocales($langPath);

        foreach ($locales as $locale) {
            $filePath = $langPath . '/' . $locale . '.json';
            
            if (!File::exists($filePath)) {
                continue;
            }

            $this->importJsonFile($filePath, $locale);
        }
    }

    /**
     * Import a JSON translation file.
     */
    protected function importJsonFile(string $filePath, string $locale): void
    {
        if (!$this->option('silent')) {
            $this->line("  Importing {$locale}.json");
        }

        $translations = json_decode(File::get($filePath), true);
        
        if (!is_array($translations)) {
            return;
        }

        // Ensure JSON group exists
        $this->ensureGroupExists('_json', true);

        foreach ($translations as $key => $value) {
            $this->importTranslation('_json', $key, $locale, $value, true);
        }
    }

    /**
     * Import vendor translations.
     */
    protected function importVendorTranslations(): void
    {
        if (!$this->option('silent')) {
            $this->info('📦 Importing vendor translations...');
        }

        $vendorPath = lang_path('vendor');
        
        if (!File::exists($vendorPath)) {
            return;
        }

        $vendors = File::directories($vendorPath);
        
        foreach ($vendors as $vendorDir) {
            $vendor = basename($vendorDir);
            $locales = File::directories($vendorDir);
            
            foreach ($locales as $localeDir) {
                $locale = basename($localeDir);
                $files = File::files($localeDir);
                
                foreach ($files as $file) {
                    $group = $file->getFilenameWithoutExtension();
                    
                    if ($file->getExtension() === 'php') {
                        $this->importVendorPhpFile($file->getPathname(), $locale, $vendor, $group);
                    }
                }
            }
        }
    }

    /**
     * Import a vendor PHP translation file.
     */
    protected function importVendorPhpFile(string $filePath, string $locale, string $vendor, string $group): void
    {
        if (!$this->option('silent')) {
            $this->line("  Importing vendor/{$vendor}/{$locale}/{$group}.php");
        }

        $translations = include $filePath;
        
        if (!is_array($translations)) {
            return;
        }

        // Ensure vendor group exists
        $this->ensureGroupExists($group, false, true, $vendor);

        // Import translations recursively
        foreach ($translations as $key => $value) {
            if (is_array($value)) {
                $this->importVendorTranslationsRecursive($value, $locale, $vendor, $group, $key);
            } else {
                $this->importTranslation($group, $key, $locale, $value, false, true, $vendor);
            }
        }
    }

    /**
     * Import vendor translations recursively.
     */
    protected function importVendorTranslationsRecursive(array $translations, string $locale, string $vendor, string $group, string $prefix = ''): void
    {
        foreach ($translations as $key => $value) {
            $fullKey = $prefix ? "{$prefix}.{$key}" : $key;
            
            if (is_array($value)) {
                $this->importVendorTranslationsRecursive($value, $locale, $vendor, $group, $fullKey);
            } else {
                $this->importTranslation($group, $fullKey, $locale, $value, false, true, $vendor);
            }
        }
    }

    /**
     * Import a single translation.
     */
    protected function importTranslation(
        string $group,
        string $key,
        string $locale,
        ?string $value,
        bool $isJson = false,
        bool $isVendor = false,
        ?string $vendorNamespace = null
    ): void {
        $this->stats['total']++;

        if ($this->option('dry-run')) {
            $this->stats['imported']++;
            return;
        }

        try {
            $existing = Translation::where('group', $group)
                ->where('key', $key)
                ->where('locale', $locale)
                ->first();

            if ($existing) {
                if ($this->option('overwrite')) {
                    $existing->update([
                        'value' => $value,
                        'is_json' => $isJson,
                        'is_vendor' => $isVendor,
                        'vendor_namespace' => $vendorNamespace,
                        'updated_by' => auth()->id(),
                    ]);
                    $this->stats['updated']++;
                } else {
                    $this->stats['skipped']++;
                }
            } else {
                Translation::create([
                    'group' => $group,
                    'key' => $key,
                    'locale' => $locale,
                    'value' => $value,
                    'is_json' => $isJson,
                    'is_vendor' => $isVendor,
                    'vendor_namespace' => $vendorNamespace,
                    'status' => $value ? 'approved' : 'pending',
                    'created_by' => auth()->id(),
                ]);
                $this->stats['imported']++;
            }
        } catch (\Exception $e) {
            $this->stats['failed']++;
            
            if (!$this->option('silent')) {
                $this->warn("    Failed to import {$group}.{$key} ({$locale}): " . $e->getMessage());
            }
        }
    }

    /**
     * Ensure group exists.
     */
    protected function ensureGroupExists(
        string $name,
        bool $isJson = false,
        bool $isVendor = false,
        ?string $vendorNamespace = null
    ): void {
        if ($this->option('dry-run')) {
            return;
        }

        TranslationGroup::firstOrCreate(
            ['name' => $name],
            [
                'display_name' => ucfirst(str_replace(['_', '-'], ' ', $name)),
                'is_json' => $isJson,
                'is_vendor' => $isVendor,
                'vendor_namespace' => $vendorNamespace,
                'created_by' => auth()->id(),
            ]
        );
    }

    /**
     * Get available locales.
     */
    protected function getAvailableLocales(string $path): array
    {
        $locales = [];
        
        foreach (File::directories($path) as $dir) {
            $locales[] = basename($dir);
        }
        
        // Check for JSON files
        foreach (File::files($path) as $file) {
            if ($file->getExtension() === 'json') {
                $locale = $file->getFilenameWithoutExtension();
                if (!in_array($locale, $locales)) {
                    $locales[] = $locale;
                }
            }
        }
        
        return $locales;
    }

    /**
     * Get available groups.
     */
    protected function getAvailableGroups(string $path): array
    {
        $groups = [];
        $locales = File::directories($path);
        
        foreach ($locales as $localeDir) {
            foreach (File::files($localeDir) as $file) {
                if ($file->getExtension() === 'php') {
                    $group = $file->getFilenameWithoutExtension();
                    if (!in_array($group, $groups)) {
                        $groups[] = $group;
                    }
                }
            }
        }
        
        return $groups;
    }

    /**
     * Update group progress.
     */
    protected function updateGroupProgress(): void
    {
        if ($this->option('dry-run')) {
            return;
        }

        TranslationGroup::each(function ($group) {
            $group->updateProgress();
            $group->markAsImported();
        });
    }

    /**
     * Finalize import.
     */
    protected function finalizeImport(bool $success, ?string $error = null): void
    {
        if ($this->option('dry-run') || !$this->importRecord) {
            return;
        }

        $this->importRecord->update([
            'status' => $success ? 'completed' : 'failed',
            'total_items' => $this->stats['total'],
            'processed_items' => $this->stats['total'],
            'successful_items' => $this->stats['imported'] + $this->stats['updated'],
            'failed_items' => $this->stats['failed'],
            'skipped_items' => $this->stats['skipped'],
            'errors' => $error ? ['message' => $error] : null,
            'completed_at' => now(),
            'duration_seconds' => now()->diffInSeconds($this->importRecord->started_at),
        ]);
    }

    /**
     * Display import results.
     */
    protected function displayResults(): void
    {
        $this->newLine();
        $this->info('✅ Import completed successfully!');
        $this->newLine();
        
        $this->table(
            ['Metric', 'Count'],
            [
                ['Total Processed', $this->stats['total']],
                ['Imported', $this->stats['imported']],
                ['Updated', $this->stats['updated']],
                ['Skipped', $this->stats['skipped']],
                ['Failed', $this->stats['failed']],
            ]
        );
        
        if ($this->option('dry-run')) {
            $this->newLine();
            $this->warn('⚠️ This was a dry run. No changes were made.');
        }
    }
}