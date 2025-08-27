<?php

namespace Syriable\FilamentTranslationsPro\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TranslationGroupsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $groups = $this->getDefaultGroups();

        foreach ($groups as $group) {
            DB::table(config('filament-translations-pro.tables.translation_groups', 'translation_groups'))
                ->updateOrInsert(
                    ['name' => $group['name']],
                    array_merge($group, [
                        'created_at' => now(),
                        'updated_at' => now(),
                    ])
                );
        }
    }

    /**
     * Get default translation groups.
     *
     * @return array
     */
    protected function getDefaultGroups(): array
    {
        return [
            // System groups
            [
                'name' => 'auth',
                'display_name' => 'Authentication',
                'description' => 'Authentication related translations (login, register, passwords)',
                'category' => 'system',
                'order' => 1,
                'is_vendor' => false,
                'is_json' => false,
                'is_locked' => false,
                'auto_translate_enabled' => true,
            ],
            [
                'name' => 'pagination',
                'display_name' => 'Pagination',
                'description' => 'Pagination related translations',
                'category' => 'system',
                'order' => 2,
                'is_vendor' => false,
                'is_json' => false,
                'is_locked' => false,
                'auto_translate_enabled' => true,
            ],
            [
                'name' => 'passwords',
                'display_name' => 'Passwords',
                'description' => 'Password reset and management translations',
                'category' => 'system',
                'order' => 3,
                'is_vendor' => false,
                'is_json' => false,
                'is_locked' => false,
                'auto_translate_enabled' => true,
            ],
            [
                'name' => 'validation',
                'display_name' => 'Validation',
                'description' => 'Form validation messages',
                'category' => 'system',
                'order' => 4,
                'is_vendor' => false,
                'is_json' => false,
                'is_locked' => false,
                'auto_translate_enabled' => true,
            ],
            
            // Common application groups
            [
                'name' => 'app',
                'display_name' => 'Application',
                'description' => 'General application translations',
                'category' => 'application',
                'order' => 10,
                'is_vendor' => false,
                'is_json' => false,
                'is_locked' => false,
                'auto_translate_enabled' => true,
            ],
            [
                'name' => 'messages',
                'display_name' => 'Messages',
                'description' => 'System messages and notifications',
                'category' => 'application',
                'order' => 11,
                'is_vendor' => false,
                'is_json' => false,
                'is_locked' => false,
                'auto_translate_enabled' => true,
            ],
            [
                'name' => 'errors',
                'display_name' => 'Errors',
                'description' => 'Error messages and error pages',
                'category' => 'application',
                'order' => 12,
                'is_vendor' => false,
                'is_json' => false,
                'is_locked' => false,
                'auto_translate_enabled' => true,
            ],
            [
                'name' => 'emails',
                'display_name' => 'Emails',
                'description' => 'Email templates and messages',
                'category' => 'application',
                'order' => 13,
                'is_vendor' => false,
                'is_json' => false,
                'is_locked' => false,
                'auto_translate_enabled' => true,
            ],
            
            // JSON translations
            [
                'name' => '_json',
                'display_name' => 'JSON Translations',
                'description' => 'Translations from JSON files',
                'category' => 'json',
                'order' => 20,
                'is_vendor' => false,
                'is_json' => true,
                'is_locked' => false,
                'auto_translate_enabled' => true,
            ],
            
            // Filament specific
            [
                'name' => 'filament',
                'display_name' => 'Filament',
                'description' => 'FilamentPHP admin panel translations',
                'category' => 'vendor',
                'order' => 30,
                'is_vendor' => true,
                'vendor_namespace' => 'filament',
                'is_json' => false,
                'is_locked' => false,
                'auto_translate_enabled' => true,
            ],
            [
                'name' => 'filament-panels',
                'display_name' => 'Filament Panels',
                'description' => 'FilamentPHP panels translations',
                'category' => 'vendor',
                'order' => 31,
                'is_vendor' => true,
                'vendor_namespace' => 'filament-panels',
                'is_json' => false,
                'is_locked' => false,
                'auto_translate_enabled' => true,
            ],
            [
                'name' => 'filament-forms',
                'display_name' => 'Filament Forms',
                'description' => 'FilamentPHP forms translations',
                'category' => 'vendor',
                'order' => 32,
                'is_vendor' => true,
                'vendor_namespace' => 'filament-forms',
                'is_json' => false,
                'is_locked' => false,
                'auto_translate_enabled' => true,
            ],
            [
                'name' => 'filament-tables',
                'display_name' => 'Filament Tables',
                'description' => 'FilamentPHP tables translations',
                'category' => 'vendor',
                'order' => 33,
                'is_vendor' => true,
                'vendor_namespace' => 'filament-tables',
                'is_json' => false,
                'is_locked' => false,
                'auto_translate_enabled' => true,
            ],
            [
                'name' => 'filament-notifications',
                'display_name' => 'Filament Notifications',
                'description' => 'FilamentPHP notifications translations',
                'category' => 'vendor',
                'order' => 34,
                'is_vendor' => true,
                'vendor_namespace' => 'filament-notifications',
                'is_json' => false,
                'is_locked' => false,
                'auto_translate_enabled' => true,
            ],
            [
                'name' => 'filament-actions',
                'display_name' => 'Filament Actions',
                'description' => 'FilamentPHP actions translations',
                'category' => 'vendor',
                'order' => 35,
                'is_vendor' => true,
                'vendor_namespace' => 'filament-actions',
                'is_json' => false,
                'is_locked' => false,
                'auto_translate_enabled' => true,
            ],
            
            // Package specific
            [
                'name' => 'filament-translations-pro',
                'display_name' => 'Translations Pro',
                'description' => 'Filament Translations Pro package translations',
                'category' => 'package',
                'order' => 40,
                'is_vendor' => true,
                'vendor_namespace' => 'filament-translations-pro',
                'is_json' => false,
                'is_locked' => true, // Lock our own translations
                'auto_translate_enabled' => false,
            ],
        ];
    }
}