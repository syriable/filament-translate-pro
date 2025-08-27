<?php

use Illuminate\Support\Facades\Cache;
use Syriable\FilamentTranslationsPro\Models\Translation;
use Syriable\FilamentTranslationsPro\Services\TranslationManager;

if (!function_exists('translation_manager')) {
    /**
     * Get the translation manager instance.
     *
     * @return TranslationManager
     */
    function translation_manager(): TranslationManager
    {
        return app(TranslationManager::class);
    }
}

if (!function_exists('trans_db')) {
    /**
     * Translate a string using database translations.
     *
     * @param string $key
     * @param array $replace
     * @param string|null $locale
     * @return string
     */
    function trans_db(string $key, array $replace = [], ?string $locale = null): string
    {
        $locale = $locale ?? app()->getLocale();
        
        // Parse the key
        $segments = explode('.', $key);
        if (count($segments) < 2) {
            return $key;
        }
        
        $group = $segments[0];
        $item = implode('.', array_slice($segments, 1));
        
        // Check cache first
        $cacheKey = "translation.{$locale}.{$group}.{$item}";
        if (config('filament-translations-pro.cache.enabled')) {
            $cached = Cache::get($cacheKey);
            if ($cached !== null) {
                return __replace_placeholders($cached, $replace);
            }
        }
        
        // Get from database
        $translation = Translation::where('group', $group)
            ->where('key', $item)
            ->where('locale', $locale)
            ->first();
        
        if ($translation && $translation->value) {
            // Cache the translation
            if (config('filament-translations-pro.cache.enabled')) {
                Cache::put(
                    $cacheKey,
                    $translation->value,
                    config('filament-translations-pro.cache.ttl')
                );
            }
            
            // Increment usage count
            $translation->incrementUsage();
            
            return __replace_placeholders($translation->value, $replace);
        }
        
        // Fallback to file translation
        if (config('filament-translations-pro.advanced.fallback_to_files')) {
            return trans($key, $replace, $locale);
        }
        
        // Return the key if no translation found
        return $key;
    }
}

if (!function_exists('trans_choice_db')) {
    /**
     * Translate a string with pluralization using database translations.
     *
     * @param string $key
     * @param \Countable|int|array $number
     * @param array $replace
     * @param string|null $locale
     * @return string
     */
    function trans_choice_db(string $key, $number, array $replace = [], ?string $locale = null): string
    {
        $locale = $locale ?? app()->getLocale();
        
        // Get the translation
        $translation = trans_db($key, [], $locale);
        
        // If translation not found, fallback to Laravel's trans_choice
        if ($translation === $key) {
            return trans_choice($key, $number, $replace, $locale);
        }
        
        // Handle pluralization
        $segments = explode('|', $translation);
        $count = is_countable($number) ? count($number) : $number;
        
        // Simple pluralization (singular|plural)
        if (count($segments) === 2) {
            $translation = $count === 1 ? $segments[0] : $segments[1];
        }
        // Advanced pluralization {0} none|[1,19] some|[20,*] many
        else {
            $translation = __select_plural_form($segments, $count);
        }
        
        // Replace :count placeholder
        $replace['count'] = $count;
        
        return __replace_placeholders($translation, $replace);
    }
}

if (!function_exists('has_translation')) {
    /**
     * Check if a translation exists in the database.
     *
     * @param string $key
     * @param string|null $locale
     * @return bool
     */
    function has_translation(string $key, ?string $locale = null): bool
    {
        $locale = $locale ?? app()->getLocale();
        
        // Parse the key
        $segments = explode('.', $key);
        if (count($segments) < 2) {
            return false;
        }
        
        $group = $segments[0];
        $item = implode('.', array_slice($segments, 1));
        
        return Translation::where('group', $group)
            ->where('key', $item)
            ->where('locale', $locale)
            ->whereNotNull('value')
            ->where('value', '!=', '')
            ->exists();
    }
}

if (!function_exists('missing_translations')) {
    /**
     * Get missing translations for a locale.
     *
     * @param string|null $locale
     * @param string|null $group
     * @return \Illuminate\Support\Collection
     */
    function missing_translations(?string $locale = null, ?string $group = null): \Illuminate\Support\Collection
    {
        $locale = $locale ?? app()->getLocale();
        
        $query = Translation::where('locale', $locale)
            ->where(function ($q) {
                $q->whereNull('value')
                    ->orWhere('value', '');
            });
        
        if ($group) {
            $query->where('group', $group);
        }
        
        return $query->get();
    }
}

if (!function_exists('translation_progress')) {
    /**
     * Get translation progress for a locale.
     *
     * @param string|null $locale
     * @param string|null $group
     * @return array
     */
    function translation_progress(?string $locale = null, ?string $group = null): array
    {
        $locale = $locale ?? app()->getLocale();
        
        $query = Translation::where('locale', $locale);
        
        if ($group) {
            $query->where('group', $group);
        }
        
        $total = $query->count();
        $translated = $query->whereNotNull('value')
            ->where('value', '!=', '')
            ->count();
        
        $percentage = $total > 0 ? round(($translated / $total) * 100, 2) : 0;
        
        return [
            'total' => $total,
            'translated' => $translated,
            'missing' => $total - $translated,
            'percentage' => $percentage,
        ];
    }
}

if (!function_exists('supported_locales')) {
    /**
     * Get supported locales.
     *
     * @return array
     */
    function supported_locales(): array
    {
        return config('filament-translations-pro.supported_locales', []);
    }
}

if (!function_exists('is_locale_supported')) {
    /**
     * Check if a locale is supported.
     *
     * @param string $locale
     * @return bool
     */
    function is_locale_supported(string $locale): bool
    {
        return array_key_exists($locale, supported_locales());
    }
}

if (!function_exists('locale_name')) {
    /**
     * Get the display name for a locale.
     *
     * @param string $locale
     * @return string
     */
    function locale_name(string $locale): string
    {
        $locales = supported_locales();
        
        return $locales[$locale] ?? $locale;
    }
}

if (!function_exists('clear_translation_cache')) {
    /**
     * Clear translation cache.
     *
     * @param string|null $locale
     * @param string|null $group
     * @return void
     */
    function clear_translation_cache(?string $locale = null, ?string $group = null): void
    {
        if ($locale && $group) {
            Cache::forget("translations.{$locale}.{$group}");
        } elseif ($locale) {
            Cache::forget("translations.{$locale}");
        } else {
            Cache::flush(); // Clear all cache
        }
    }
}

// Internal helper functions

if (!function_exists('__replace_placeholders')) {
    /**
     * Replace placeholders in a translation string.
     *
     * @param string $translation
     * @param array $replace
     * @return string
     */
    function __replace_placeholders(string $translation, array $replace): string
    {
        if (empty($replace)) {
            return $translation;
        }
        
        foreach ($replace as $key => $value) {
            $translation = str_replace(
                [':' . $key, ':' . strtoupper($key), ':' . ucfirst($key)],
                [$value, strtoupper((string) $value), ucfirst((string) $value)],
                $translation
            );
        }
        
        return $translation;
    }
}

if (!function_exists('__select_plural_form')) {
    /**
     * Select the correct plural form based on count.
     *
     * @param array $forms
     * @param int $count
     * @return string
     */
    function __select_plural_form(array $forms, int $count): string
    {
        foreach ($forms as $form) {
            // Check for exact match {0}
            if (preg_match('/^\{(\d+)\}(.*)/', $form, $matches)) {
                if ($count == $matches[1]) {
                    return trim($matches[2]);
                }
            }
            // Check for range [1,19]
            elseif (preg_match('/^\[(\d+),(\d+)\](.*)/', $form, $matches)) {
                if ($count >= $matches[1] && $count <= $matches[2]) {
                    return trim($matches[3]);
                }
            }
            // Check for open range [20,*]
            elseif (preg_match('/^\[(\d+),\*\](.*)/', $form, $matches)) {
                if ($count >= $matches[1]) {
                    return trim($matches[2]);
                }
            }
            // Default form without conditions
            else {
                return trim($form);
            }
        }
        
        return $forms[0] ?? '';
    }
}