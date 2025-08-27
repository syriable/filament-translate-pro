<?php

namespace Syriable\FilamentTranslationsPro;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Filament\Support\Concerns\EvaluatesClosures;
use Illuminate\Support\Facades\Gate;
use Syriable\FilamentTranslationsPro\Filament\Pages\ImportExport;
use Syriable\FilamentTranslationsPro\Filament\Pages\TranslationSettings;
use Syriable\FilamentTranslationsPro\Filament\Resources\ContributorResource;
use Syriable\FilamentTranslationsPro\Filament\Resources\TranslationGroupResource;
use Syriable\FilamentTranslationsPro\Filament\Resources\TranslationResource;
use Syriable\FilamentTranslationsPro\Filament\Widgets\MissingTranslationsWidget;
use Syriable\FilamentTranslationsPro\Filament\Widgets\RecentActivityWidget;
use Syriable\FilamentTranslationsPro\Filament\Widgets\TranslationStatsWidget;
use Syriable\FilamentTranslationsPro\Models\Contributor;
use Syriable\FilamentTranslationsPro\Models\Translation;
use Syriable\FilamentTranslationsPro\Policies\ContributorPolicy;
use Syriable\FilamentTranslationsPro\Policies\TranslationPolicy;

class FilamentTranslationsProPlugin implements Plugin
{
    use EvaluatesClosures;

    /**
     * The plugin ID.
     */
    protected string $id = 'filament-translations-pro';

    /**
     * Google Translate integration enabled.
     */
    protected bool $hasGoogleTranslate = false;

    /**
     * Google Translate API key.
     */
    protected ?string $googleTranslateApiKey = null;

    /**
     * Supported locales.
     */
    protected array $supportedLocales = [];

    /**
     * Contributor system enabled.
     */
    protected bool $hasContributorSystem = true;

    /**
     * API endpoints enabled.
     */
    protected bool $hasApiEndpoints = false;

    /**
     * Show widgets on dashboard.
     */
    protected bool $showDashboardWidgets = true;

    /**
     * Custom navigation group.
     */
    protected ?string $navigationGroup = null;

    /**
     * Navigation sort order.
     */
    protected ?int $navigationSort = null;

    /**
     * Navigation icon.
     */
    protected string $navigationIcon = 'heroicon-o-language';

    /**
     * Require approval for translations.
     */
    protected bool $requireApproval = false;

    /**
     * Enable auto-scanning.
     */
    protected bool $autoScanEnabled = false;

    /**
     * Enable caching.
     */
    protected bool $cacheEnabled = true;

    /**
     * Cache TTL in seconds.
     */
    protected int $cacheTtl = 86400; // 24 hours

    /**
     * Custom scan paths.
     */
    protected array $scanPaths = [];

    /**
     * Custom scan functions.
     */
    protected array $scanFunctions = [];

    /**
     * Resources to register.
     */
    protected array $resources = [];

    /**
     * Pages to register.
     */
    protected array $pages = [];

    /**
     * Widgets to register.
     */
    protected array $widgets = [];

    /**
     * Get the plugin ID.
     */
    public function getId(): string
    {
        return $this->id;
    }

    /**
     * Register the plugin.
     */
    public function register(Panel $panel): void
    {
        // Register policies
        $this->registerPolicies();

        // Determine which resources to register
        $resourcesToRegister = $this->getResources();
        
        // Determine which pages to register
        $pagesToRegister = $this->getPages();
        
        // Determine which widgets to register
        $widgetsToRegister = $this->getWidgets();

        // Register with panel
        $panel
            ->resources($resourcesToRegister)
            ->pages($pagesToRegister)
            ->widgets($widgetsToRegister);

        // Set navigation group if specified
        if ($this->navigationGroup) {
            $panel->navigationGroups([
                $this->navigationGroup => [
                    'label' => $this->navigationGroup,
                    'icon' => $this->navigationIcon,
                    'collapsed' => false,
                ],
            ]);
        }
    }

    /**
     * Boot the plugin.
     */
    public function boot(Panel $panel): void
    {
        // Configure services based on plugin settings
        $this->configureServices();

        // Register navigation items
        $this->registerNavigationItems($panel);

        // Register render hooks if needed
        $this->registerRenderHooks($panel);
    }

    /**
     * Make a new instance of the plugin.
     */
    public static function make(): static
    {
        return app(static::class);
    }

    /**
     * Enable Google Translate integration.
     */
    public function googleTranslate(bool|string $enabled = true): static
    {
        if (is_string($enabled)) {
            $this->hasGoogleTranslate = true;
            $this->googleTranslateApiKey = $enabled;
        } else {
            $this->hasGoogleTranslate = $enabled;
        }

        return $this;
    }

    /**
     * Set Google Translate API key.
     */
    public function googleTranslateApiKey(string $apiKey): static
    {
        $this->googleTranslateApiKey = $apiKey;
        $this->hasGoogleTranslate = true;

        return $this;
    }

    /**
     * Set supported locales.
     */
    public function supportedLocales(array $locales): static
    {
        $this->supportedLocales = $locales;

        return $this;
    }

    /**
     * Enable/disable contributor system.
     */
    public function contributorSystem(bool $enabled = true): static
    {
        $this->hasContributorSystem = $enabled;

        return $this;
    }

    /**
     * Enable/disable API endpoints.
     */
    public function apiEndpoints(bool $enabled = true): static
    {
        $this->hasApiEndpoints = $enabled;

        return $this;
    }

    /**
     * Show/hide dashboard widgets.
     */
    public function dashboardWidgets(bool $show = true): static
    {
        $this->showDashboardWidgets = $show;

        return $this;
    }

    /**
     * Set navigation group.
     */
    public function navigationGroup(?string $group): static
    {
        $this->navigationGroup = $group;

        return $this;
    }

    /**
     * Set navigation sort order.
     */
    public function navigationSort(?int $sort): static
    {
        $this->navigationSort = $sort;

        return $this;
    }

    /**
     * Set navigation icon.
     */
    public function navigationIcon(string $icon): static
    {
        $this->navigationIcon = $icon;

        return $this;
    }

    /**
     * Require approval for translations.
     */
    public function requireApproval(bool $required = true): static
    {
        $this->requireApproval = $required;

        return $this;
    }

    /**
     * Enable/disable auto-scanning.
     */
    public function autoScan(bool $enabled = true): static
    {
        $this->autoScanEnabled = $enabled;

        return $this;
    }

    /**
     * Enable/disable caching.
     */
    public function cache(bool $enabled = true, ?int $ttl = null): static
    {
        $this->cacheEnabled = $enabled;
        
        if ($ttl !== null) {
            $this->cacheTtl = $ttl;
        }

        return $this;
    }

    /**
     * Set custom scan paths.
     */
    public function scanPaths(array $paths): static
    {
        $this->scanPaths = $paths;

        return $this;
    }

    /**
     * Set custom scan functions.
     */
    public function scanFunctions(array $functions): static
    {
        $this->scanFunctions = $functions;

        return $this;
    }

    /**
     * Set custom resources.
     */
    public function resources(array $resources): static
    {
        $this->resources = $resources;

        return $this;
    }

    /**
     * Set custom pages.
     */
    public function pages(array $pages): static
    {
        $this->pages = $pages;

        return $this;
    }

    /**
     * Set custom widgets.
     */
    public function widgets(array $widgets): static
    {
        $this->widgets = $widgets;

        return $this;
    }

    /**
     * Get resources to register.
     */
    protected function getResources(): array
    {
        if (!empty($this->resources)) {
            return $this->resources;
        }

        $resources = [
            TranslationResource::class,
            TranslationGroupResource::class,
        ];

        if ($this->hasContributorSystem) {
            $resources[] = ContributorResource::class;
        }

        return $resources;
    }

    /**
     * Get pages to register.
     */
    protected function getPages(): array
    {
        if (!empty($this->pages)) {
            return $this->pages;
        }

        return [
            ImportExport::class,
            TranslationSettings::class,
        ];
    }

    /**
     * Get widgets to register.
     */
    protected function getWidgets(): array
    {
        if (!$this->showDashboardWidgets) {
            return [];
        }

        if (!empty($this->widgets)) {
            return $this->widgets;
        }

        return [
            TranslationStatsWidget::class,
            MissingTranslationsWidget::class,
            RecentActivityWidget::class,
        ];
    }

    /**
     * Register policies.
     */
    protected function registerPolicies(): void
    {
        Gate::policy(Translation::class, TranslationPolicy::class);
        
        if ($this->hasContributorSystem) {
            Gate::policy(Contributor::class, ContributorPolicy::class);
        }
    }

    /**
     * Configure services based on plugin settings.
     */
    protected function configureServices(): void
    {
        // Update configuration at runtime
        config([
            'filament-translations-pro.google_translate.enabled' => $this->hasGoogleTranslate,
            'filament-translations-pro.google_translate.api_key' => $this->googleTranslateApiKey,
            'filament-translations-pro.contributors.enabled' => $this->hasContributorSystem,
            'filament-translations-pro.api.enabled' => $this->hasApiEndpoints,
            'filament-translations-pro.cache.enabled' => $this->cacheEnabled,
            'filament-translations-pro.cache.ttl' => $this->cacheTtl,
            'filament-translations-pro.scanner.enabled' => $this->autoScanEnabled,
            'filament-translations-pro.contributors.require_approval' => $this->requireApproval,
        ]);

        // Merge supported locales
        if (!empty($this->supportedLocales)) {
            config(['filament-translations-pro.supported_locales' => $this->supportedLocales]);
        }

        // Merge scan paths
        if (!empty($this->scanPaths)) {
            $existingPaths = config('filament-translations-pro.scan.paths', []);
            config(['filament-translations-pro.scan.paths' => array_merge($existingPaths, $this->scanPaths)]);
        }

        // Merge scan functions
        if (!empty($this->scanFunctions)) {
            $existingFunctions = config('filament-translations-pro.scan.functions', []);
            config(['filament-translations-pro.scan.functions' => array_merge($existingFunctions, $this->scanFunctions)]);
        }
    }

    /**
     * Register navigation items.
     */
    protected function registerNavigationItems(Panel $panel): void
    {
        // Set navigation properties for resources and pages
        if ($this->navigationGroup) {
            TranslationResource::$navigationGroup = $this->navigationGroup;
            TranslationGroupResource::$navigationGroup = $this->navigationGroup;
            ContributorResource::$navigationGroup = $this->navigationGroup;
            ImportExport::$navigationGroup = $this->navigationGroup;
            TranslationSettings::$navigationGroup = $this->navigationGroup;
        }

        if ($this->navigationSort !== null) {
            TranslationResource::$navigationSort = $this->navigationSort;
            TranslationGroupResource::$navigationSort = $this->navigationSort + 1;
            ContributorResource::$navigationSort = $this->navigationSort + 2;
            ImportExport::$navigationSort = $this->navigationSort + 3;
            TranslationSettings::$navigationSort = $this->navigationSort + 4;
        }

        TranslationResource::$navigationIcon = $this->navigationIcon;
    }

    /**
     * Register render hooks.
     */
    protected function registerRenderHooks(Panel $panel): void
    {
        // Add any custom render hooks here
        // Example:
        // $panel->renderHook(
        //     'panels::head.end',
        //     fn (): string => view('filament-translations-pro::hooks.head')->render()
        // );
    }

    /**
     * Check if Google Translate is enabled.
     */
    public function hasGoogleTranslate(): bool
    {
        return $this->hasGoogleTranslate;
    }

    /**
     * Check if contributor system is enabled.
     */
    public function hasContributorSystem(): bool
    {
        return $this->hasContributorSystem;
    }

    /**
     * Check if API endpoints are enabled.
     */
    public function hasApiEndpoints(): bool
    {
        return $this->hasApiEndpoints;
    }

    /**
     * Check if approval is required.
     */
    public function isApprovalRequired(): bool
    {
        return $this->requireApproval;
    }

    /**
     * Check if auto-scan is enabled.
     */
    public function isAutoScanEnabled(): bool
    {
        return $this->autoScanEnabled;
    }

    /**
     * Check if cache is enabled.
     */
    public function isCacheEnabled(): bool
    {
        return $this->cacheEnabled;
    }

    /**
     * Get the cache TTL.
     */
    public function getCacheTtl(): int
    {
        return $this->cacheTtl;
    }

    /**
     * Get supported locales.
     */
    public function getSupportedLocales(): array
    {
        return $this->supportedLocales ?: config('filament-translations-pro.supported_locales', []);
    }
}