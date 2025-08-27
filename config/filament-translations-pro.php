<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Base Language
    |--------------------------------------------------------------------------
    |
    | Define the base language of your application. This is the language
    | that will be used as the source for translations.
    |
    */
    'base_locale' => env('FTP_BASE_LOCALE', config('app.locale', 'en')),

    /*
    |--------------------------------------------------------------------------
    | Fallback Language
    |--------------------------------------------------------------------------
    |
    | Define the fallback language when a translation is not available.
    |
    */
    'fallback_locale' => env('FTP_FALLBACK_LOCALE', config('app.fallback_locale', 'en')),

    /*
    |--------------------------------------------------------------------------
    | Supported Languages
    |--------------------------------------------------------------------------
    |
    | Define all languages that your application supports.
    | The key is the locale code and the value is the display name.
    |
    */
    'supported_locales' => [
        'en' => 'English',
        'es' => 'Spanish',
        'fr' => 'French',
        'de' => 'German',
        'it' => 'Italian',
        'pt' => 'Portuguese',
        'nl' => 'Dutch',
        'ru' => 'Russian',
        'zh' => 'Chinese',
        'ja' => 'Japanese',
        'ar' => 'Arabic',
        'hi' => 'Hindi',
    ],

    /*
    |--------------------------------------------------------------------------
    | Translation Paths
    |--------------------------------------------------------------------------
    |
    | Define the paths where translation files are stored.
    |
    */
    'paths' => [
        'lang' => lang_path(),
        'vendor' => base_path('vendor'),
    ],

    /*
    |--------------------------------------------------------------------------
    | File Types
    |--------------------------------------------------------------------------
    |
    | Define which file types should be scanned for translations.
    |
    */
    'file_types' => [
        'php',
        'json',
    ],

    /*
    |--------------------------------------------------------------------------
    | Google Translate
    |--------------------------------------------------------------------------
    |
    | Configuration for Google Translate API integration.
    |
    */
    'google_translate' => [
        'enabled' => env('FTP_GOOGLE_TRANSLATE_ENABLED', false),
        'api_key' => env('FTP_GOOGLE_TRANSLATE_API_KEY'),
        'default_source_locale' => env('FTP_GOOGLE_SOURCE_LOCALE', 'en'),
        'rate_limit' => 100, // requests per minute
        'timeout' => 30, // seconds
    ],

    /*
    |--------------------------------------------------------------------------
    | Contributor System
    |--------------------------------------------------------------------------
    |
    | Enable/disable and configure the contributor system.
    |
    */
    'contributors' => [
        'enabled' => env('FTP_CONTRIBUTORS_ENABLED', true),
        'require_approval' => env('FTP_REQUIRE_APPROVAL', false),
        'allow_self_registration' => env('FTP_ALLOW_SELF_REGISTRATION', false),
        'default_role' => 'viewer', // viewer, editor, reviewer
        'invitation_expiry' => 7, // days
    ],

    /*
    |--------------------------------------------------------------------------
    | Database Tables
    |--------------------------------------------------------------------------
    |
    | Define the database table names. You can customize these if needed.
    |
    */
    'tables' => [
        'translations' => 'translations',
        'translation_groups' => 'translation_groups',
        'contributors' => 'translation_contributors',
        'translation_history' => 'translation_history',
        'translation_imports' => 'translation_imports',
        'translation_scan_results' => 'translation_scan_results',
        'translation_settings' => 'translation_settings',
    ],

    /*
    |--------------------------------------------------------------------------
    | Cache
    |--------------------------------------------------------------------------
    |
    | Cache configuration for translations.
    |
    */
    'cache' => [
        'enabled' => env('FTP_CACHE_ENABLED', true),
        'store' => env('FTP_CACHE_STORE', config('cache.default')),
        'key_prefix' => 'filament_translations_pro',
        'ttl' => env('FTP_CACHE_TTL', 60 * 60 * 24), // 24 hours in seconds
        'tags' => ['translations'], // Cache tags if supported
    ],

    /*
    |--------------------------------------------------------------------------
    | Export Settings
    |--------------------------------------------------------------------------
    |
    | Configure how translations are exported.
    |
    */
    'export' => [
        'include_vendor' => env('FTP_EXPORT_VENDOR', false),
        'format' => env('FTP_EXPORT_FORMAT', 'array'), // array or json
        'sort_keys' => env('FTP_EXPORT_SORT_KEYS', true),
        'inline_arrays' => false, // For PHP array exports
        'pretty_print' => true, // For JSON exports
        'preserve_comments' => true, // Try to preserve PHP comments
    ],

    /*
    |--------------------------------------------------------------------------
    | Import Settings
    |--------------------------------------------------------------------------
    |
    | Configure how translations are imported.
    |
    */
    'import' => [
        'overwrite' => env('FTP_IMPORT_OVERWRITE', false),
        'include_vendor' => env('FTP_IMPORT_VENDOR', false),
        'detect_missing' => true,
        'preserve_metadata' => true,
        'batch_size' => 100, // For chunked imports
    ],

    /*
    |--------------------------------------------------------------------------
    | Scan Settings
    |--------------------------------------------------------------------------
    |
    | Configure the translation scanner.
    |
    */
    'scan' => [
        'enabled' => env('FTP_SCAN_ENABLED', true),
        'paths' => [
            app_path(),
            resource_path('views'),
            resource_path('js'),
        ],
        'exclude_paths' => [
            'vendor',
            'node_modules',
            'storage',
            'tests',
        ],
        'extensions' => [
            'php',
            'blade.php',
            'vue',
            'js',
            'jsx',
            'ts',
            'tsx',
        ],
        'functions' => [
            '__',
            'trans',
            'trans_choice',
            '@lang',
            '@choice',
            'Lang::get',
            'Lang::choice',
            'Lang::has',
            '__t',
            '$t',
        ],
        'regex_patterns' => [
            // Additional regex patterns for custom translation functions
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | API Settings
    |--------------------------------------------------------------------------
    |
    | Configure the REST API endpoints.
    |
    */
    'api' => [
        'enabled' => env('FTP_API_ENABLED', false),
        'prefix' => 'api/translations',
        'middleware' => ['api', 'auth:sanctum'],
        'rate_limit' => env('FTP_API_RATE_LIMIT', 60), // requests per minute
        'include_metadata' => false,
    ],

    /*
    |--------------------------------------------------------------------------
    | UI Settings
    |--------------------------------------------------------------------------
    |
    | Configure the user interface settings.
    |
    */
    'ui' => [
        'items_per_page' => env('FTP_ITEMS_PER_PAGE', 25),
        'max_items_per_page' => 100,
        'highlight_missing' => true,
        'highlight_outdated' => true,
        'enable_inline_edit' => true,
        'show_translation_hints' => true,
        'show_usage_stats' => true,
        'enable_markdown' => false, // Support Markdown in translations
        'enable_rich_text' => false, // Support rich text editor
    ],

    /*
    |--------------------------------------------------------------------------
    | Notification Settings
    |--------------------------------------------------------------------------
    |
    | Configure notifications and alerts.
    |
    */
    'notifications' => [
        'enabled' => env('FTP_NOTIFICATIONS_ENABLED', true),
        'channels' => ['database', 'mail'], // Notification channels
        'events' => [
            'import_completed' => true,
            'export_completed' => true,
            'scan_completed' => true,
            'translation_approved' => true,
            'translation_rejected' => true,
            'contributor_added' => true,
        ],
        'digest' => [
            'enabled' => false,
            'frequency' => 'daily', // daily, weekly, monthly
            'time' => '09:00',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Queue Settings
    |--------------------------------------------------------------------------
    |
    | Configure queue usage for heavy operations.
    |
    */
    'queue' => [
        'enabled' => env('FTP_QUEUE_ENABLED', true),
        'connection' => env('FTP_QUEUE_CONNECTION', config('queue.default')),
        'queue_name' => 'translations',
        'operations' => [
            'import' => true,
            'export' => true,
            'scan' => true,
            'auto_translate' => true,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Security Settings
    |--------------------------------------------------------------------------
    |
    | Security and permission settings.
    |
    */
    'security' => [
        'require_authentication' => true,
        'permission_prefix' => 'translations',
        'rate_limiting' => [
            'enabled' => true,
            'max_attempts' => 60,
            'decay_minutes' => 1,
        ],
        'sanitize_html' => true,
        'allowed_html_tags' => ['b', 'i', 'u', 'strong', 'em', 'br'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Backup Settings
    |--------------------------------------------------------------------------
    |
    | Configure automatic backups before operations.
    |
    */
    'backup' => [
        'enabled' => env('FTP_BACKUP_ENABLED', true),
        'path' => storage_path('app/translations-backup'),
        'before_import' => true,
        'before_export' => false,
        'retention_days' => 30,
    ],

    /*
    |--------------------------------------------------------------------------
    | Advanced Settings
    |--------------------------------------------------------------------------
    |
    | Advanced configuration options.
    |
    */
    'advanced' => [
        'use_database_translations' => true, // Use database as primary source
        'fallback_to_files' => true, // Fallback to file translations if not in DB
        'auto_sync' => false, // Auto-sync file changes to database
        'sync_interval' => 3600, // Sync check interval in seconds
        'enable_machine_learning' => false, // Enable ML suggestions
        'enable_translation_memory' => false, // Enable translation memory
        'max_translation_length' => 10000, // Maximum characters per translation
        'enable_pluralization' => true, // Support Laravel's pluralization
        'enable_placeholders' => true, // Support :placeholder syntax
        'placeholder_validation' => true, // Validate placeholders match
    ],
];