<?php

namespace Syriable\FilamentTranslationsPro\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Syriable\FilamentTranslationsPro\Models\Translation;
use Syriable\FilamentTranslationsPro\Models\TranslationGroup;
use Syriable\FilamentTranslationsPro\Models\TranslationImport;
use Syriable\FilamentTranslationsPro\Services\TranslationExporter;

class ExportCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'filament-translations-pro:export
                            {--group=* : Specific groups to export}
                            {--locale=* : Specific locales to export}
                            {--format=array : Export format (array or json)}
                            {--include-vendor : Include vendor translations}
                            {--only-filled : Export only filled translations}
                            {--sort : Sort translation keys}
                            {--backup : Create backup before export}
                            {--output= : Custom output path}
                            {--silent : Run without output}
                            {--dry-run : Run without writing files}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Export translations from database to language files';

    /**
     * The translation exporter instance.
     */
    protected TranslationExporter $exporter;

    /**
     * Export tracking.
     */
    protected ?TranslationImport $exportRecord = null;

    /**
     * Statistics.
     */
    protected array $stats = [
        'total' => 0,
        'exported' => 0,
        'skipped' => 0,
        'files_created' => 0,
    ];

    /**
     * Create a new command instance.
     */
    public function __construct(TranslationExporter $exporter)
    {
        parent::__construct();
        $this->exporter = $exporter;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if (!$this->option('silent')) {
            $this->info('📤 Starting translation export...');
            $this->newLine();
        }

        // Initialize export record
        $this->initializeExport();

        try {
            // Create backup if requested
            if ($this->option('backup')) {
                $this->createBackup();
            }

            // Export PHP translations
            $this->exportPhpTranslations();

            // Export JSON translations
            $this->exportJsonTranslations();

            // Export vendor translations if requested
            if ($this->option('include-vendor')) {
                $this->exportVendorTranslations();
            }

            // Update export timestamps
            $this->updateExportTimestamps();

            // Finalize export
            $this->finalizeExport(true);

            // Display results
            if (!$this->option('silent')) {
                $this->displayResults();
            }

            return self::SUCCESS;
        } catch (\Exception $e) {
            $this->finalizeExport(false, $e->getMessage());
            
            if (!$this->option('silent')) {
                $this->error('❌ Export failed: ' . $e->getMessage());
            }
            
            return self::FAILURE;
        }
    }

    /**
     * Initialize export record.
     */
    protected function initializeExport(): void
    {
        if ($this->option('dry-run')) {
            return;
        }

        $this->exportRecord = TranslationImport::create([
            'type' => 'export',
            'batch_id' => Str::uuid(),
            'status' => 'processing',
            'source' => 'database',
            'options' => [
                'groups' => $this->option('group'),
                'locales' => $this->option('locale'),
                'format' => $this->option('format'),
                'include_vendor' => $this->option('include-vendor'),
                'only_filled' => $this->option('only-filled'),
                'sort' => $this->option('sort'),
            ],
            'user_id' => auth()->id(),
            'started_at' => now(),
        ]);
    }

    /**
     * Create backup of existing files.
     */
    protected function createBackup(): void
    {
        if (!$this->option('silent')) {
            $this->info('💾 Creating backup...');
        }

        $backupPath = storage_path('app/translations-backup/' . date('Y-m-d_H-i-s'));
        
        if (!$this->option('dry-run')) {
            // Backup lang directory
            $langPath = lang_path();
            if (File::exists($langPath)) {
                File::copyDirectory($langPath, $backupPath . '/lang');
            }
            
            // Backup vendor lang directory
            $vendorPath = lang_path('vendor');
            if (File::exists($vendorPath)) {
                File::copyDirectory($vendorPath, $backupPath . '/vendor');
            }
        }

        if (!$this->option('silent')) {
            $this->info("✅ Backup created at: {$backupPath}");
            $this->newLine();
        }
    }

    /**
     * Export PHP translations.
     */
    protected function exportPhpTranslations(): void
    {
        if (!$this->option('silent')) {
            $this->info('📁 Exporting PHP translation files...');
        }

        $groups = $this->option('group') ?: $this->getGroups(false, false);
        $locales = $this->option('locale') ?: $this->getLocales();

        foreach ($groups as $group) {
            foreach ($locales as $locale) {
                $this->exportPhpFile($group, $locale);
            }
        }
    }

    /**
     * Export a PHP translation file.
     */
    protected function exportPhpFile(string $group, string $locale): void
    {
        $translations = $this->getTranslations($group, $locale, false);
        
        if (empty($translations)) {
            return;
        }

        $outputPath = $this->option('output') ?: lang_path();
        $filePath = "{$outputPath}/{$locale}/{$group}.php";
        
        if (!$this->option('silent')) {
            $this->line("  Exporting {$locale}/{$group}.php");
        }

        $content = $this->formatPhpContent($translations);
        
        if (!$this->option('dry-run')) {
            $this->ensureDirectoryExists(dirname($filePath));
            File::put($filePath, $content);
            $this->stats['files_created']++;
        }
        
        $this->stats['exported'] += count($translations, COUNT_RECURSIVE);
    }

    /**
     * Export JSON translations.
     */
    protected function exportJsonTranslations(): void
    {
        if (!$this->option('silent')) {
            $this->info('📁 Exporting JSON translation files...');
        }

        $locales = $this->option('locale') ?: $this->getLocales();

        foreach ($locales as $locale) {
            $this->exportJsonFile($locale);
        }
    }

    /**
     * Export a JSON translation file.
     */
    protected function exportJsonFile(string $locale): void
    {
        $translations = $this->getTranslations('_json', $locale, true);
        
        if (empty($translations)) {
            return;
        }

        $outputPath = $this->option('output') ?: lang_path();
        $filePath = "{$outputPath}/{$locale}.json";
        
        if (!$this->option('silent')) {
            $this->line("  Exporting {$locale}.json");
        }

        if ($this->option('format') === 'json' || $this->getJsonTranslations($locale)) {
            $content = json_encode($translations, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        } else {
            // If no JSON group exists, skip
            return;
        }
        
        if (!$this->option('dry-run')) {
            $this->ensureDirectoryExists(dirname($filePath));
            File::put($filePath, $content);
            $this->stats['files_created']++;
        }
        
        $this->stats['exported'] += count($translations);
    }

    /**
     * Export vendor translations.
     */
    protected function exportVendorTranslations(): void
    {
        if (!$this->option('silent')) {
            $this->info('📦 Exporting vendor translations...');
        }

        $vendorGroups = $this->getGroups(false, true);
        $locales = $this->option('locale') ?: $this->getLocales();

        foreach ($vendorGroups as $group) {
            $vendor = $group->vendor_namespace;
            
            foreach ($locales as $locale) {
                $this->exportVendorFile($group->name, $locale, $vendor);
            }
        }
    }

    /**
     * Export a vendor translation file.
     */
    protected function exportVendorFile(string $group, string $locale, string $vendor): void
    {
        $translations = $this->getTranslations($group, $locale, false, true, $vendor);
        
        if (empty($translations)) {
            return;
        }

        $outputPath = $this->option('output') ?: lang_path();
        $filePath = "{$outputPath}/vendor/{$vendor}/{$locale}/{$group}.php";
        
        if (!$this->option('silent')) {
            $this->line("  Exporting vendor/{$vendor}/{$locale}/{$group}.php");
        }

        $content = $this->formatPhpContent($translations);
        
        if (!$this->option('dry-run')) {
            $this->ensureDirectoryExists(dirname($filePath));
            File::put($filePath, $content);
            $this->stats['files_created']++;
        }
        
        $this->stats['exported'] += count($translations, COUNT_RECURSIVE);
    }

    /**
     * Get translations for export.
     */
    protected function getTranslations(
        string $group,
        string $locale,
        bool $isJson = false,
        bool $isVendor = false,
        ?string $vendorNamespace = null
    ): array {
        $query = Translation::where('group', $group)
            ->where('locale', $locale)
            ->where('is_vendor', $isVendor);
        
        if ($isVendor && $vendorNamespace) {
            $query->where('vendor_namespace', $vendorNamespace);
        }
        
        if ($this->option('only-filled')) {
            $query->filled();
        }
        
        $translations = $query->pluck('value', 'key')->toArray();
        
        // Build nested array from dot notation
        if (!$isJson) {
            $nested = [];
            foreach ($translations as $key => $value) {
                data_set($nested, $key, $value);
            }
            $translations = $nested;
        }
        
        // Sort if requested
        if ($this->option('sort')) {
            if ($isJson) {
                ksort($translations);
            } else {
                $translations = $this->sortRecursive($translations);
            }
        }
        
        return $translations;
    }

    /**
     * Sort array recursively.
     */
    protected function sortRecursive(array $array): array
    {
        ksort($array);
        
        foreach ($array as $key => $value) {
            if (is_array($value)) {
                $array[$key] = $this->sortRecursive($value);
            }
        }
        
        return $array;
    }

    /**
     * Format PHP content.
     */
    protected function formatPhpContent(array $translations): string
    {
        $export = var_export($translations, true);
        
        // Format the export for better readability
        $patterns = [
            "/array \(/" => '[',
            "/^([ ]*)\)(,?)$/m" => '$1]$2',
            "/=>[ ]?\n[ ]+\[/" => '=> [',
            "/([ ]*)(\'[^\']+\') => ([\[\'])/" => '$1$2 => $3',
        ];
        
        $export = preg_replace(array_keys($patterns), array_values($patterns), $export);
        
        return "<?php\n\nreturn {$export};\n";
    }

    /**
     * Get groups to export.
     */
    protected function getGroups(bool $isJson = false, bool $isVendor = false)
    {
        $query = TranslationGroup::query()
            ->where('is_json', $isJson)
            ->where('is_vendor', $isVendor);
        
        if ($groups = $this->option('group')) {
            $query->whereIn('name', $groups);
        }
        
        return $query->get();
    }

    /**
     * Get locales to export.
     */
    protected function getLocales(): array
    {
        return array_keys(config('filament-translations-pro.supported_locales', ['en' => 'English']));
    }

    /**
     * Check if JSON translations exist.
     */
    protected function getJsonTranslations(string $locale): bool
    {
        return Translation::where('group', '_json')
            ->where('locale', $locale)
            ->exists();
    }

    /**
     * Ensure directory exists.
     */
    protected function ensureDirectoryExists(string $path): void
    {
        if (!File::exists($path)) {
            File::makeDirectory($path, 0755, true);
        }
    }

    /**
     * Update export timestamps.
     */
    protected function updateExportTimestamps(): void
    {
        if ($this->option('dry-run')) {
            return;
        }

        $groups = $this->option('group');
        
        if (empty($groups)) {
            TranslationGroup::query()->update(['last_export_at' => now()]);
        } else {
            TranslationGroup::whereIn('name', $groups)->update(['last_export_at' => now()]);
        }
    }

    /**
     * Finalize export.
     */
    protected function finalizeExport(bool $success, ?string $error = null): void
    {
        if ($this->option('dry-run') || !$this->exportRecord) {
            return;
        }

        $this->exportRecord->update([
            'status' => $success ? 'completed' : 'failed',
            'total_items' => $this->stats['exported'],
            'processed_items' => $this->stats['exported'],
            'successful_items' => $this->stats['exported'],
            'skipped_items' => $this->stats['skipped'],
            'errors' => $error ? ['message' => $error] : null,
            'summary' => [
                'files_created' => $this->stats['files_created'],
                'translations_exported' => $this->stats['exported'],
            ],
            'completed_at' => now(),
            'duration_seconds' => now()->diffInSeconds($this->exportRecord->started_at),
        ]);
    }

    /**
     * Display export results.
     */
    protected function displayResults(): void
    {
        $this->newLine();
        $this->info('✅ Export completed successfully!');
        $this->newLine();
        
        $this->table(
            ['Metric', 'Count'],
            [
                ['Translations Exported', $this->stats['exported']],
                ['Files Created', $this->stats['files_created']],
                ['Skipped', $this->stats['skipped']],
            ]
        );
        
        if ($this->option('dry-run')) {
            $this->newLine();
            $this->warn('⚠️ This was a dry run. No files were written.');
        }
    }
}