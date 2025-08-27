<?php

namespace Syriable\FilamentTranslationsPro\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Syriable\FilamentTranslationsPro\Models\Translation;
use Syriable\FilamentTranslationsPro\Models\TranslationScanResult;
use Syriable\FilamentTranslationsPro\Services\TranslationScanner;

class ScanCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'filament-translations-pro:scan
                            {--path=* : Specific paths to scan}
                            {--exclude=* : Paths to exclude}
                            {--extension=* : File extensions to scan}
                            {--create-missing : Create missing translations in database}
                            {--remove-unused : Remove unused translations from database}
                            {--output=table : Output format (table, json, csv)}
                            {--silent : Run without output}
                            {--dry-run : Run without making changes}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Scan codebase for missing translation keys';

    /**
     * The translation scanner instance.
     */
    protected TranslationScanner $scanner;

    /**
     * Scan result record.
     */
    protected ?TranslationScanResult $scanResult = null;

    /**
     * Statistics.
     */
    protected array $stats = [
        'files_scanned' => 0,
        'keys_found' => 0,
        'missing_keys' => 0,
        'unused_keys' => 0,
        'created_keys' => 0,
        'removed_keys' => 0,
    ];

    /**
     * Found translation keys.
     */
    protected array $foundKeys = [];

    /**
     * Missing translation keys.
     */
    protected array $missingKeys = [];

    /**
     * Unused translation keys.
     */
    protected array $unusedKeys = [];

    /**
     * Create a new command instance.
     */
    public function __construct(TranslationScanner $scanner)
    {
        parent::__construct();
        $this->scanner = $scanner;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if (!$this->option('silent')) {
            $this->info('🔍 Starting translation scan...');
            $this->newLine();
        }

        // Initialize scan result
        $this->initializeScanResult();

        try {
            // Scan files for translation keys
            $this->scanFiles();

            // Analyze found keys
            $this->analyzeKeys();

            // Create missing translations if requested
            if ($this->option('create-missing')) {
                $this->createMissingTranslations();
            }

            // Remove unused translations if requested
            if ($this->option('remove-unused')) {
                $this->removeUnusedTranslations();
            }

            // Finalize scan
            $this->finalizeScan(true);

            // Display results
            if (!$this->option('silent')) {
                $this->displayResults();
            }

            return self::SUCCESS;
        } catch (\Exception $e) {
            $this->finalizeScan(false, $e->getMessage());
            
            if (!$this->option('silent')) {
                $this->error('❌ Scan failed: ' . $e->getMessage());
            }
            
            return self::FAILURE;
        }
    }

    /**
     * Initialize scan result record.
     */
    protected function initializeScanResult(): void
    {
        if ($this->option('dry-run')) {
            return;
        }

        $this->scanResult = TranslationScanResult::create([
            'scan_id' => Str::uuid(),
            'status' => 'running',
            'scan_paths' => $this->getScanPaths(),
            'file_extensions' => $this->getFileExtensions(),
            'scan_functions' => config('filament-translations-pro.scan.functions', []),
            'excluded_paths' => $this->getExcludedPaths(),
            'user_id' => auth()->id(),
            'started_at' => now(),
        ]);
    }

    /**
     * Scan files for translation keys.
     */
    protected function scanFiles(): void
    {
        if (!$this->option('silent')) {
            $this->info('📂 Scanning files...');
        }

        $paths = $this->getScanPaths();
        $extensions = $this->getFileExtensions();
        $excludedPaths = $this->getExcludedPaths();
        $functions = config('filament-translations-pro.scan.functions', []);

        foreach ($paths as $path) {
            if (!File::exists($path)) {
                continue;
            }

            $this->scanDirectory($path, $extensions, $excludedPaths, $functions);
        }

        if (!$this->option('silent')) {
            $this->line("  Scanned {$this->stats['files_scanned']} files");
            $this->line("  Found {$this->stats['keys_found']} translation keys");
            $this->newLine();
        }
    }

    /**
     * Scan a directory recursively.
     */
    protected function scanDirectory(string $path, array $extensions, array $excludedPaths, array $functions): void
    {
        $files = File::allFiles($path);

        foreach ($files as $file) {
            // Check if path is excluded
            $filePath = $file->getPathname();
            $shouldExclude = false;
            
            foreach ($excludedPaths as $excludedPath) {
                if (str_contains($filePath, $excludedPath)) {
                    $shouldExclude = true;
                    break;
                }
            }
            
            if ($shouldExclude) {
                continue;
            }

            // Check file extension
            $extension = $file->getExtension();
            
            // Handle blade.php files
            if (str_ends_with($file->getFilename(), '.blade.php')) {
                $extension = 'blade.php';
            }
            
            if (!in_array($extension, $extensions)) {
                continue;
            }

            $this->scanFile($file, $functions);
        }
    }

    /**
     * Scan a single file for translation keys.
     */
    protected function scanFile(\SplFileInfo $file, array $functions): void
    {
        $content = File::get($file->getPathname());
        $this->stats['files_scanned']++;

        // Build regex pattern for translation functions
        $functionPattern = implode('|', array_map('preg_quote', $functions));
        
        // Pattern to match translation function calls
        $pattern = '/(?:' . $functionPattern . ')\s*\(\s*[\'"]([^\'"]+)[\'"]/';
        
        // Find all matches
        if (preg_match_all($pattern, $content, $matches)) {
            foreach ($matches[1] as $key) {
                // Skip if it's a variable (contains $)
                if (str_contains($key, '$')) {
                    continue;
                }
                
                // Add to found keys with location
                if (!isset($this->foundKeys[$key])) {
                    $this->foundKeys[$key] = [];
                    $this->stats['keys_found']++;
                }
                
                $this->foundKeys[$key][] = [
                    'file' => $file->getPathname(),
                    'line' => $this->getLineNumber($content, $key),
                ];
            }
        }

        // Also check for @lang directives in Blade files
        if (str_ends_with($file->getFilename(), '.blade.php')) {
            $bladePattern = '/@(?:lang|choice)\s*\(\s*[\'"]([^\'"]+)[\'"]/';
            
            if (preg_match_all($bladePattern, $content, $matches)) {
                foreach ($matches[1] as $key) {
                    if (!isset($this->foundKeys[$key])) {
                        $this->foundKeys[$key] = [];
                        $this->stats['keys_found']++;
                    }
                    
                    $this->foundKeys[$key][] = [
                        'file' => $file->getPathname(),
                        'line' => $this->getLineNumber($content, $key),
                    ];
                }
            }
        }
    }

    /**
     * Get line number where key appears.
     */
    protected function getLineNumber(string $content, string $key): int
    {
        $lines = explode("\n", $content);
        
        foreach ($lines as $index => $line) {
            if (str_contains($line, $key)) {
                return $index + 1;
            }
        }
        
        return 0;
    }

    /**
     * Analyze found keys.
     */
    protected function analyzeKeys(): void
    {
        if (!$this->option('silent')) {
            $this->info('🔎 Analyzing translation keys...');
        }

        $locales = array_keys(config('filament-translations-pro.supported_locales', ['en' => 'English']));
        
        // Check for missing keys
        foreach ($this->foundKeys as $key => $locations) {
            // Parse key to get group and item
            $segments = explode('.', $key);
            
            if (count($segments) < 2) {
                // JSON translation
                $group = '_json';
                $item = $key;
            } else {
                $group = $segments[0];
                $item = implode('.', array_slice($segments, 1));
            }
            
            // Check if translation exists for any locale
            $exists = false;
            foreach ($locales as $locale) {
                if (Translation::where('group', $group)
                    ->where('key', $item)
                    ->where('locale', $locale)
                    ->exists()) {
                    $exists = true;
                    break;
                }
            }
            
            if (!$exists) {
                $this->missingKeys[$key] = $locations;
                $this->stats['missing_keys']++;
            }
        }

        // Check for unused keys
        $allTranslations = Translation::select('group', 'key')
            ->distinct()
            ->get();
        
        foreach ($allTranslations as $translation) {
            $fullKey = $translation->group === '_json' 
                ? $translation->key 
                : "{$translation->group}.{$translation->key}";
            
            if (!isset($this->foundKeys[$fullKey])) {
                $this->unusedKeys[] = $fullKey;
                $this->stats['unused_keys']++;
            }
        }

        if (!$this->option('silent')) {
            $this->line("  Found {$this->stats['missing_keys']} missing keys");
            $this->line("  Found {$this->stats['unused_keys']} unused keys");
            $this->newLine();
        }
    }

    /**
     * Create missing translations.
     */
    protected function createMissingTranslations(): void
    {
        if (empty($this->missingKeys) || $this->option('dry-run')) {
            return;
        }

        if (!$this->option('silent')) {
            $this->info('✨ Creating missing translations...');
        }

        $locales = array_keys(config('filament-translations-pro.supported_locales', ['en' => 'English']));
        
        foreach ($this->missingKeys as $key => $locations) {
            // Parse key
            $segments = explode('.', $key);
            
            if (count($segments) < 2) {
                $group = '_json';
                $item = $key;
            } else {
                $group = $segments[0];
                $item = implode('.', array_slice($segments, 1));
            }
            
            // Create for each locale
            foreach ($locales as $locale) {
                Translation::firstOrCreate([
                    'group' => $group,
                    'key' => $item,
                    'locale' => $locale,
                ], [
                    'value' => null,
                    'status' => 'pending',
                    'is_json' => $group === '_json',
                    'created_by' => auth()->id(),
                    'usage_count' => count($locations),
                ]);
                
                $this->stats['created_keys']++;
            }
        }

        if (!$this->option('silent')) {
            $this->line("  Created {$this->stats['created_keys']} translations");
            $this->newLine();
        }
    }

    /**
     * Remove unused translations.
     */
    protected function removeUnusedTranslations(): void
    {
        if (empty($this->unusedKeys) || $this->option('dry-run')) {
            return;
        }

        if (!$this->option('silent')) {
            $this->info('🗑️ Removing unused translations...');
        }

        foreach ($this->unusedKeys as $key) {
            // Parse key
            $segments = explode('.', $key);
            
            if (count($segments) < 2) {
                $group = '_json';
                $item = $key;
            } else {
                $group = $segments[0];
                $item = implode('.', array_slice($segments, 1));
            }
            
            // Delete translations
            $deleted = Translation::where('group', $group)
                ->where('key', $item)
                ->delete();
            
            $this->stats['removed_keys'] += $deleted;
        }

        if (!$this->option('silent')) {
            $this->line("  Removed {$this->stats['removed_keys']} translations");
            $this->newLine();
        }
    }

    /**
     * Get scan paths.
     */
    protected function getScanPaths(): array
    {
        $paths = $this->option('path');
        
        if (empty($paths)) {
            $paths = config('filament-translations-pro.scan.paths', [
                app_path(),
                resource_path('views'),
            ]);
        }
        
        return $paths;
    }

    /**
     * Get file extensions.
     */
    protected function getFileExtensions(): array
    {
        $extensions = $this->option('extension');
        
        if (empty($extensions)) {
            $extensions = config('filament-translations-pro.scan.extensions', [
                'php',
                'blade.php',
                'vue',
                'js',
            ]);
        }
        
        return $extensions;
    }

    /**
     * Get excluded paths.
     */
    protected function getExcludedPaths(): array
    {
        $excluded = $this->option('exclude');
        
        if (empty($excluded)) {
            $excluded = config('filament-translations-pro.scan.exclude_paths', [
                'vendor',
                'node_modules',
                'storage',
                'tests',
            ]);
        }
        
        return $excluded;
    }

    /**
     * Finalize scan.
     */
    protected function finalizeScan(bool $success, ?string $error = null): void
    {
        if ($this->option('dry-run') || !$this->scanResult) {
            return;
        }

        $this->scanResult->update([
            'status' => $success ? 'completed' : 'failed',
            'total_keys_found' => $this->stats['keys_found'],
            'missing_keys' => $this->stats['missing_keys'],
            'unused_keys' => $this->stats['unused_keys'],
            'files_scanned' => $this->stats['files_scanned'],
            'missing_translations' => $this->missingKeys,
            'unused_translations' => $this->unusedKeys,
            'found_keys' => $this->foundKeys,
            'error_message' => $error,
            'completed_at' => now(),
            'duration_seconds' => now()->diffInSeconds($this->scanResult->started_at),
        ]);
    }

    /**
     * Display scan results.
     */
    protected function displayResults(): void
    {
        $format = $this->option('output');
        
        if ($format === 'json') {
            $this->displayJsonResults();
        } elseif ($format === 'csv') {
            $this->displayCsvResults();
        } else {
            $this->displayTableResults();
        }
    }

    /**
     * Display results in table format.
     */
    protected function displayTableResults(): void
    {
        $this->newLine();
        $this->info('✅ Scan completed successfully!');
        $this->newLine();
        
        // Statistics table
        $this->table(
            ['Metric', 'Count'],
            [
                ['Files Scanned', $this->stats['files_scanned']],
                ['Keys Found', $this->stats['keys_found']],
                ['Missing Keys', $this->stats['missing_keys']],
                ['Unused Keys', $this->stats['unused_keys']],
                ['Created Translations', $this->stats['created_keys']],
                ['Removed Translations', $this->stats['removed_keys']],
            ]
        );

        // Missing keys table
        if (!empty($this->missingKeys)) {
            $this->newLine();
            $this->warn('Missing Translation Keys:');
            $rows = [];
            foreach ($this->missingKeys as $key => $locations) {
                $files = array_column($locations, 'file');
                $rows[] = [$key, implode(', ', array_slice($files, 0, 2))];
            }
            $this->table(['Key', 'Found In'], array_slice($rows, 0, 10));
            
            if (count($rows) > 10) {
                $this->line('... and ' . (count($rows) - 10) . ' more');
            }
        }

        // Unused keys table
        if (!empty($this->unusedKeys) && count($this->unusedKeys) < 20) {
            $this->newLine();
            $this->warn('Unused Translation Keys:');
            $rows = array_map(fn($key) => [$key], array_slice($this->unusedKeys, 0, 10));
            $this->table(['Key'], $rows);
            
            if (count($this->unusedKeys) > 10) {
                $this->line('... and ' . (count($this->unusedKeys) - 10) . ' more');
            }
        }

        if ($this->option('dry-run')) {
            $this->newLine();
            $this->warn('⚠️ This was a dry run. No changes were made.');
        }
    }

    /**
     * Display results in JSON format.
     */
    protected function displayJsonResults(): void
    {
        $results = [
            'stats' => $this->stats,
            'missing_keys' => array_keys($this->missingKeys),
            'unused_keys' => $this->unusedKeys,
            'key_locations' => $this->foundKeys,
        ];
        
        $this->line(json_encode($results, JSON_PRETTY_PRINT));
    }

    /**
     * Display results in CSV format.
     */
    protected function displayCsvResults(): void
    {
        $this->line('Type,Key,Location,Line');
        
        foreach ($this->missingKeys as $key => $locations) {
            foreach ($locations as $location) {
                $this->line(sprintf(
                    'missing,"%s","%s",%d',
                    $key,
                    $location['file'],
                    $location['line']
                ));
            }
        }
        
        foreach ($this->unusedKeys as $key) {
            $this->line(sprintf('unused,"%s",,', $key));
        }
    }
}