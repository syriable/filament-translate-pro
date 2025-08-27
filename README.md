# Filament Translations Pro

[![Latest Version on Packagist](https://img.shields.io/packagist/v/syriable/filament-translations-pro.svg?style=flat-square)](https://packagist.org/packages/syriable/filament-translations-pro)
[![Total Downloads](https://img.shields.io/packagist/dt/syriable/filament-translations-pro.svg?style=flat-square)](https://packagist.org/packages/syriable/filament-translations-pro)
[![PHP Version](https://img.shields.io/packagist/php-v/syriable/filament-translations-pro.svg?style=flat-square)](https://packagist.org/packages/syriable/filament-translations-pro)
[![License](https://img.shields.io/packagist/l/syriable/filament-translations-pro.svg?style=flat-square)](https://packagist.org/packages/syriable/filament-translations-pro)

A professional translation management package for FilamentPHP 4 with advanced features like Google Translate integration, contributor system, and comprehensive UI for managing Laravel translations.

## Features

-   🌍 **Complete Translation Management**: Full CRUD operations for translations with bulk editing
-   📁 **Import/Export System**: Seamlessly import existing Laravel translations and export changes
-   🔍 **Smart Translation Scanner**: Automatically find missing translation keys in your codebase
-   🤖 **Google Translate Integration**: Auto-translate missing translations with one click
-   👥 **Contributor System**: Manage translation contributors with roles and permissions
-   📊 **Dashboard Widgets**: Monitor translation progress and statistics
-   🎨 **Beautiful FilamentPHP UI**: Native Filament resources, pages, and components
-   ⚡ **Performance Optimized**: Built-in caching and queue support for large datasets
-   🔐 **Permission System**: Fine-grained control over who can manage translations
-   📱 **API Support**: Optional REST API endpoints for external access

## Requirements

-   PHP 8.2 or higher
-   Laravel 11.0 or higher
-   FilamentPHP 4.0 or higher

## Installation

You can install the package via composer:

```bash
composer require syriable/filament-translations-pro
```

## Setup

### 1. Run the Installation Command

After installing the package, run the installation command:

```bash
php artisan filament-translations-pro:install
```

This command will:

-   Publish the configuration file
-   Run the database migrations
-   Publish the package assets

### 2. Register the Plugin

Register the plugin in your FilamentPHP panel provider (e.g., `app/Providers/Filament/AdminPanelProvider.php`):

```php
use Syriable\FilamentTranslationsPro\FilamentTranslationsProPlugin;
use Filament\Panel;

public function panel(Panel $panel): Panel
{
    return $panel
        // ... other panel configuration
        ->plugin(
            FilamentTranslationsProPlugin::make()
                ->googleTranslate() // Enable Google Translate integration
                ->supportedLocales(['en', 'es', 'fr', 'de', 'ar']) // Set supported languages
                ->contributorSystem() // Enable contributor management
                ->apiEndpoints() // Enable API endpoints (optional)
        );
}
```

### 3. Import Existing Translations

Import your existing Laravel translation files:

```bash
php artisan filament-translations-pro:import
```

To import and overwrite all previous translations:

```bash
php artisan filament-translations-pro:import --fresh
```

### 4. Create a Contributor (Optional)

If you're using the contributor system, create the first contributor:

```bash
php artisan filament-translations-pro:contributor
```

This will prompt you for the user's details and create an owner-level contributor.

## Configuration

Publish the configuration file:

```bash
php artisan vendor:publish --tag="filament-translations-pro-config"
```

Key configuration options:

```php
return [
    // Base language of your application
    'base_locale' => 'en',

    // Supported languages
    'supported_locales' => [
        'en' => 'English',
        'es' => 'Spanish',
        'fr' => 'French',
        // ...
    ],

    // Google Translate API
    'google_translate' => [
        'enabled' => true,
        'api_key' => env('GOOGLE_TRANSLATE_API_KEY'),
    ],

    // Contributor system settings
    'contributors' => [
        'enabled' => true,
        'require_approval' => false, // Require approval for translations
    ],

    // Cache settings
    'cache' => [
        'enabled' => true,
        'ttl' => 60 * 60 * 24, // 24 hours
    ],
];
```

## Usage

### Accessing the Translation Manager

Once installed, you can access the translation manager through your Filament admin panel. The package adds the following to your panel:

1. **Translation Resource**: Manage all translations with advanced filtering and search
2. **Translation Groups**: Organize translations by groups/files
3. **Contributors**: Manage users who can edit translations
4. **Import/Export Page**: Bulk import and export translations
5. **Settings Page**: Configure translation settings

### Managing Translations

#### Via UI

Navigate to the Translations section in your Filament panel to:

-   View all translations in a table format
-   Filter by language, group, or translation status
-   Edit translations inline or through forms
-   Bulk edit multiple translations at once
-   Search for specific translation keys or values

#### Via Artisan Commands

Export translations back to language files:

```bash
php artisan filament-translations-pro:export
```

Scan for missing translations:

```bash
php artisan filament-translations-pro:scan
```

Clean up unused translations:

```bash
php artisan filament-translations-pro:clean
```

### Using Google Translate

If you've enabled Google Translate integration:

1. Set your Google Translate API key in the `.env` file:

    ```env
    GOOGLE_TRANSLATE_API_KEY=your-api-key-here
    ```

2. In the UI, use the "Auto-Translate" action to translate:
    - Individual missing translations
    - All missing translations for a specific language
    - Bulk translate selected items

### Contributor System

The contributor system allows you to manage who can edit translations:

1. **Owner**: Full access to all translations and settings
2. **Editor**: Can edit translations but not change settings
3. **Viewer**: Read-only access to translations

Assign roles through the Contributors resource in your panel.

### API Access (Optional)

If you've enabled API endpoints, you can access translations programmatically:

```http
GET /api/translations
GET /api/translations/{locale}
GET /api/translations/{locale}/{group}
POST /api/translations
PUT /api/translations/{id}
DELETE /api/translations/{id}
```

## Advanced Features

### Translation Scanner

The translation scanner analyzes your codebase to find translation keys that are used but not yet defined:

```bash
php artisan filament-translations-pro:scan
```

Configure scan paths in the configuration file:

```php
'scan' => [
    'paths' => [
        app_path(),
        resource_path('views'),
    ],
    'extensions' => ['php', 'blade.php', 'vue', 'js'],
    'functions' => ['__', 'trans', 'trans_choice', '@lang'],
],
```

### Caching

The package automatically caches translations for better performance. Clear the cache when needed:

```bash
php artisan cache:clear
```

Or specifically for translations:

```bash
php artisan filament-translations-pro:cache-clear
```

### Queue Support

For large import/export operations, the package uses Laravel queues. Make sure your queue workers are running:

```bash
php artisan queue:work
```

## Testing

Run the tests with:

```bash
composer test
```

Run tests with coverage:

```bash
composer test-coverage
```

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Contributing

Please see [CONTRIBUTING](CONTRIBUTING.md) for details.

## Security

If you discover any security-related issues, please email security@syriable.com instead of using the issue tracker.

## Credits

-   [Syriable](https://github.com/syriable)
-   [All Contributors](../../contributors)

This package is inspired by [MohmmedAshraf/laravel-translations](https://github.com/MohmmedAshraf/laravel-translations) but rebuilt specifically for FilamentPHP 4 with extended features.

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.

## Support

For support, please create an issue on [GitHub](https://github.com/syriable/filament-translations-pro/issues).

## Roadmap

-   [ ] Translation versioning and history
-   [ ] AI-powered translation suggestions (OpenAI, Claude)
-   [ ] Multi-tenant support
-   [ ] Translation memory system
-   [ ] Collaborative real-time editing
-   [ ] Advanced analytics and reporting
-   [ ] Webhook support for translation events
-   [ ] Translation marketplace integration
