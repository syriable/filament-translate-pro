<?php

namespace Syriable\FilamentTranslationsPro\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TranslationSettingsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $settings = $this->getDefaultSettings();

        foreach ($settings as $setting) {
            DB::table(config('filament-translations-pro.tables.translation_settings', 'translation_settings'))
                ->updateOrInsert(
                    ['key' => $setting['key']],
                    array_merge($setting, [
                        'created_at' => now(),
                        'updated_at' => now(),
                    ])
                );
        }
    }

    /**
     * Get default settings.
     *
     * @return array
     */
    protected function getDefaultSettings(): array
    {
        return [
            // General settings
            [
                'key' => 'auto_scan_enabled',
                'group' => 'general',
                'value' => json_encode(false),
                'type' => 'boolean',
                'display_name' => 'Auto Scan Enabled',
                'description' => 'Automatically scan for missing translations on import',
                'is_public' => false,
                'is_editable' => true,
            ],
            [
                'key' => 'cache_enabled',
                'group' => 'general',
                'value' => json_encode(true),
                'type' => 'boolean',
                'display_name' => 'Cache Enabled',
                'description' => 'Enable translation caching for better performance',
                'is_public' => false,
                'is_editable' => true,
            ],
            [
                'key' => 'cache_ttl',
                'group' => 'general',
                'value' => json_encode(86400), // 24 hours
                'type' => 'integer',
                'display_name' => 'Cache TTL',
                'description' => 'Cache time-to-live in seconds',
                'is_public' => false,
                'is_editable' => true,
            ],
            [
                'key' => 'default_locale',
                'group' => 'general',
                'value' => json_encode(config('app.locale', 'en')),
                'type' => 'string',
                'display_name' => 'Default Locale',
                'description' => 'Default language for new translations',
                'is_public' => true,
                'is_editable' => true,
            ],
            [
                'key' => 'fallback_locale',
                'group' => 'general',
                'value' => json_encode(config('app.fallback_locale', 'en')),
                'type' => 'string',
                'display_name' => 'Fallback Locale',
                'description' => 'Fallback language when translation is missing',
                'is_public' => true,
                'is_editable' => true,
            ],
            
            // Import/Export settings
            [
                'key' => 'import_overwrite',
                'group' => 'import_export',
                'value' => json_encode(false),
                'type' => 'boolean',
                'display_name' => 'Overwrite on Import',
                'description' => 'Overwrite existing translations when importing',
                'is_public' => false,
                'is_editable' => true,
            ],
            [
                'key' => 'export_format',
                'group' => 'import_export',
                'value' => json_encode('array'),
                'type' => 'string',
                'display_name' => 'Export Format',
                'description' => 'Default export format (array or json)',
                'options' => json_encode(['array', 'json']),
                'is_public' => false,
                'is_editable' => true,
            ],
            [
                'key' => 'include_vendor',
                'group' => 'import_export',
                'value' => json_encode(false),
                'type' => 'boolean',
                'display_name' => 'Include Vendor Translations',
                'description' => 'Include vendor package translations in import/export',
                'is_public' => false,
                'is_editable' => true,
            ],
            [
                'key' => 'export_sort_keys',
                'group' => 'import_export',
                'value' => json_encode(true),
                'type' => 'boolean',
                'display_name' => 'Sort Keys on Export',
                'description' => 'Sort translation keys alphabetically when exporting',
                'is_public' => false,
                'is_editable' => true,
            ],
            [
                'key' => 'preserve_key_order',
                'group' => 'import_export',
                'value' => json_encode(false),
                'type' => 'boolean',
                'display_name' => 'Preserve Key Order',
                'description' => 'Maintain original key order from files',
                'is_public' => false,
                'is_editable' => true,
            ],
            
            // Google Translate settings
            [
                'key' => 'google_translate_enabled',
                'group' => 'google_translate',
                'value' => json_encode(false),
                'type' => 'boolean',
                'display_name' => 'Google Translate Enabled',
                'description' => 'Enable Google Translate integration',
                'is_public' => false,
                'is_editable' => true,
            ],
            [
                'key' => 'auto_translate_missing',
                'group' => 'google_translate',
                'value' => json_encode(false),
                'type' => 'boolean',
                'display_name' => 'Auto-Translate Missing',
                'description' => 'Automatically translate missing translations',
                'is_public' => false,
                'is_editable' => true,
            ],
            [
                'key' => 'google_translate_api_key',
                'group' => 'google_translate',
                'value' => json_encode(''),
                'type' => 'string',
                'display_name' => 'API Key',
                'description' => 'Google Translate API key',
                'is_public' => false,
                'is_editable' => true,
            ],
            
            // UI settings
            [
                'key' => 'items_per_page',
                'group' => 'ui',
                'value' => json_encode(25),
                'type' => 'integer',
                'display_name' => 'Items Per Page',
                'description' => 'Number of items to show per page in tables',
                'options' => json_encode([10, 25, 50, 100]),
                'is_public' => true,
                'is_editable' => true,
            ],
            [
                'key' => 'show_missing_only',
                'group' => 'ui',
                'value' => json_encode(false),
                'type' => 'boolean',
                'display_name' => 'Show Missing Only',
                'description' => 'Only show missing translations by default',
                'is_public' => true,
                'is_editable' => true,
            ],
            [
                'key' => 'highlight_missing',
                'group' => 'ui',
                'value' => json_encode(true),
                'type' => 'boolean',
                'display_name' => 'Highlight Missing',
                'description' => 'Highlight missing translations in the UI',
                'is_public' => true,
                'is_editable' => true,
            ],
            [
                'key' => 'enable_inline_edit',
                'group' => 'ui',
                'value' => json_encode(true),
                'type' => 'boolean',
                'display_name' => 'Enable Inline Edit',
                'description' => 'Allow inline editing of translations',
                'is_public' => true,
                'is_editable' => true,
            ],
            
            // Scanner settings
            [
                'key' => 'scanner_enabled',
                'group' => 'scanner',
                'value' => json_encode(true),
                'type' => 'boolean',
                'display_name' => 'Scanner Enabled',
                'description' => 'Enable translation key scanner',
                'is_public' => false,
                'is_editable' => true,
            ],
            [
                'key' => 'scan_paths',
                'group' => 'scanner',
                'value' => json_encode([
                    app_path(),
                    resource_path('views'),
                ]),
                'type' => 'array',
                'display_name' => 'Scan Paths',
                'description' => 'Paths to scan for translation keys',
                'is_public' => false,
                'is_editable' => true,
            ],
            [
                'key' => 'scan_extensions',
                'group' => 'scanner',
                'value' => json_encode(['php', 'blade.php', 'vue', 'js']),
                'type' => 'array',
                'display_name' => 'Scan Extensions',
                'description' => 'File extensions to include in scan',
                'is_public' => false,
                'is_editable' => true,
            ],
            [
                'key' => 'scan_functions',
                'group' => 'scanner',
                'value' => json_encode(['__', 'trans', 'trans_choice', '@lang', 'Lang::get']),
                'type' => 'array',
                'display_name' => 'Scan Functions',
                'description' => 'Translation functions to search for',
                'is_public' => false,
                'is_editable' => true,
            ],
            
            // Notification settings
            [
                'key' => 'notify_on_import',
                'group' => 'notifications',
                'value' => json_encode(true),
                'type' => 'boolean',
                'display_name' => 'Notify on Import',
                'description' => 'Send notification when import completes',
                'is_public' => true,
                'is_editable' => true,
            ],
            [
                'key' => 'notify_on_export',
                'group' => 'notifications',
                'value' => json_encode(true),
                'type' => 'boolean',
                'display_name' => 'Notify on Export',
                'description' => 'Send notification when export completes',
                'is_public' => true,
                'is_editable' => true,
            ],
            [
                'key' => 'notify_on_scan',
                'group' => 'notifications',
                'value' => json_encode(true),
                'type' => 'boolean',
                'display_name' => 'Notify on Scan',
                'description' => 'Send notification when scan completes',
                'is_public' => true,
                'is_editable' => true,
            ],
            [
                'key' => 'notify_contributors',
                'group' => 'notifications',
                'value' => json_encode(true),
                'type' => 'boolean',
                'display_name' => 'Notify Contributors',
                'description' => 'Send notifications to contributors on translation changes',
                'is_public' => false,
                'is_editable' => true,
            ],
            
            // Permission settings
            [
                'key' => 'require_approval',
                'group' => 'permissions',
                'value' => json_encode(false),
                'type' => 'boolean',
                'display_name' => 'Require Approval',
                'description' => 'Require approval for translation changes',
                'is_public' => false,
                'is_editable' => true,
            ],
            [
                'key' => 'allow_guest_suggestions',
                'group' => 'permissions',
                'value' => json_encode(false),
                'type' => 'boolean',
                'display_name' => 'Allow Guest Suggestions',
                'description' => 'Allow guests to suggest translations',
                'is_public' => false,
                'is_editable' => true,
            ],
            
            // API settings
            [
                'key' => 'api_enabled',
                'group' => 'api',
                'value' => json_encode(false),
                'type' => 'boolean',
                'display_name' => 'API Enabled',
                'description' => 'Enable REST API endpoints',
                'is_public' => false,
                'is_editable' => true,
            ],
            [
                'key' => 'api_rate_limit',
                'group' => 'api',
                'value' => json_encode(60),
                'type' => 'integer',
                'display_name' => 'API Rate Limit',
                'description' => 'API requests per minute',
                'is_public' => false,
                'is_editable' => true,
            ],
        ];
    }
}