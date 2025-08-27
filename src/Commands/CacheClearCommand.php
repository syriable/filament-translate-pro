<?php

namespace Syriable\FilamentTranslationsPro\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Syriable\FilamentTranslationsPro\Models\Translation;
use Syriable\FilamentTranslationsPro\Models\TranslationGroup;

class CacheClearCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'filament-translations-pro:cache-clear
                            {--group=* : Clear cache for specific groups}
                            {--locale=* : Clear cache for specific locales}
                            {--all : Clear all translation caches}
                            {--rebuild : Rebuild cache after clearing}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clear translation cache';

    /**
     * Statistics.
     */
    protected array $stats = [
        'cleared' => 0,
        'rebuilt' => 0,
    ];

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('🧹 Clearing translation cache...');
        $this->newLine();

        // Clear all caches if requested
        if ($this->option('all')) {
            $this->clearAllCache();
        } else {
            $this->clearSpecificCache();
        }

        // Rebuild cache if requested
        if ($this->option('rebuild')) {
            $this->rebuildCache();
        }

        // Display results
        $this->displayResults();

        return self::SUCCESS;
    }

    /**
     * Clear all translation caches.
     */
    protected function clearAllCache(): void
    {
        $this->info('Clearing all translation caches...');

        // Clear tagged cache if supported
        if (Cache::supportsTags()) {
            Cache::tags(['translations'])->flush();
            $this->line('  Cleared tagged translation cache');
        }

        // Clear individual translation caches
        $translations = Translation::all();
        $bar = $this->output->createProgressBar($translations->count());
        $bar->start();

        foreach ($translations as $translation) {
            Cache::forget($translation->getCacheKey());
            $this->stats['cleared']++;
            $bar->advance();
        }

        $bar->finish();
        $this->newLine();

        // Clear group caches
        $locales = array_keys(config('filament-translations-pro.supported_locales', []));
        foreach ($locales as $locale) {
            Cache::forget("translations.{$locale}");
            
            $groups = TranslationGroup::pluck('name');
            foreach ($groups as $group) {
                Cache::forget("translations.{$locale}.{$group}");
            }
        }

        $this->info('✅ All translation caches cleared.');
        $this->newLine();
    }

    /**
     * Clear specific cache based on options.
     */
    protected function clearSpecificCache(): void
    {
        $groups = $this->option('group');
        $locales = $this->option('locale');

        if (empty($groups) && empty($locales)) {
            $this->warn('No specific groups or locales specified. Use --all to clear all caches.');
            return;
        }

        $query = Translation::query();

        if (!empty($groups)) {
            $query->whereIn('group', $groups);
            $this->info('Clearing cache for groups: ' . implode(', ', $groups));
        }

        if (!empty($locales)) {
            $query->whereIn('locale', $locales);
            $this->info('Clearing cache for locales: ' . implode(', ', $locales));
        }

        $translations = $query->get();
        
        if ($translations->isEmpty()) {
            $this->warn('No translations found for the specified criteria.');
            return;
        }

        $bar = $this->output->createProgressBar($translations->count());
        $bar->start();

        foreach ($translations as $translation) {
            Cache::forget($translation->getCacheKey());
            $this->stats['cleared']++;
            $bar->advance();
        }

        $bar->finish();
        $this->newLine();

        // Clear group-level caches
        if (!empty($locales)) {
            foreach ($locales as $locale) {
                Cache::forget("translations.{$locale}");
                
                if (!empty($groups)) {
                    foreach ($groups as $group) {
                        Cache::forget("translations.{$locale}.{$group}");
                    }
                }
            }
        }

        $this->info('✅ Specific translation caches cleared.');
        $this->newLine();
    }

    /**
     * Rebuild translation cache.
     */
    protected function rebuildCache(): void
    {
        if (!config('filament-translations-pro.cache.enabled')) {
            $this->warn('Translation caching is disabled in configuration.');
            return;
        }

        $this->info('🔨 Rebuilding translation cache...');

        $groups = $this->option('group');
        $locales = $this->option('locale');

        $query = Translation::query()->filled();

        if (!empty($groups)) {
            $query->whereIn('group', $groups);
        }

        if (!empty($locales)) {
            $query->whereIn('locale', $locales);
        }

        $translations = $query->get();

        if ($translations->isEmpty()) {
            $this->warn('No translations to cache.');
            return;
        }

        $bar = $this->output->createProgressBar($translations->count());
        $bar->start();

        foreach ($translations as $translation) {
            $translation->cache();
            $this->stats['rebuilt']++;
            $bar->advance();
        }

        $bar->finish();
        $this->newLine();

        $this->info('✅ Translation cache rebuilt.');
        $this->newLine();
    }

    /**
     * Display results.
     */
    protected function displayResults(): void
    {
        $this->info('📊 Cache Operation Results');
        $this->newLine();

        $this->table(
            ['Metric', 'Count'],
            [
                ['Cache Entries Cleared', $this->stats['cleared']],
                ['Cache Entries Rebuilt', $this->stats['rebuilt']],
            ]
        );

        $this->newLine();
        
        if (config('filament-translations-pro.cache.enabled')) {
            $ttl = config('filament-translations-pro.cache.ttl', 86400);
            $hours = round($ttl / 3600, 1);
            $this->line("ℹ️ Cache TTL: {$hours} hours");
        } else {
            $this->warn('⚠️ Translation caching is currently disabled.');
            $this->line('Enable it in config/filament-translations-pro.php for better performance.');
        }
    }
}