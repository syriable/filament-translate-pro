<?php

namespace Syriable\FilamentTranslationsPro\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum ContributorRole: string implements HasLabel, HasColor, HasIcon, HasDescription
{
    case OWNER = 'owner';
    case ADMIN = 'admin';
    case EDITOR = 'editor';
    case REVIEWER = 'reviewer';
    case VIEWER = 'viewer';

    /**
     * Get the label for the role.
     */
    public function getLabel(): string
    {
        return match ($this) {
            self::OWNER => __('filament-translations-pro::translations.roles.owner'),
            self::ADMIN => __('filament-translations-pro::translations.roles.admin'),
            self::EDITOR => __('filament-translations-pro::translations.roles.editor'),
            self::REVIEWER => __('filament-translations-pro::translations.roles.reviewer'),
            self::VIEWER => __('filament-translations-pro::translations.roles.viewer'),
        };
    }

    /**
     * Get the description for the role.
     */
    public function getDescription(): string
    {
        return match ($this) {
            self::OWNER => __('filament-translations-pro::translations.roles.owner_description'),
            self::ADMIN => __('filament-translations-pro::translations.roles.admin_description'),
            self::EDITOR => __('filament-translations-pro::translations.roles.editor_description'),
            self::REVIEWER => __('filament-translations-pro::translations.roles.reviewer_description'),
            self::VIEWER => __('filament-translations-pro::translations.roles.viewer_description'),
        };
    }

    /**
     * Get the color for the role.
     */
    public function getColor(): string
    {
        return match ($this) {
            self::OWNER => 'danger',
            self::ADMIN => 'warning',
            self::EDITOR => 'primary',
            self::REVIEWER => 'info',
            self::VIEWER => 'gray',
        };
    }

    /**
     * Get the icon for the role.
     */
    public function getIcon(): string
    {
        return match ($this) {
            self::OWNER => 'heroicon-o-key',
            self::ADMIN => 'heroicon-o-shield-check',
            self::EDITOR => 'heroicon-o-pencil-square',
            self::REVIEWER => 'heroicon-o-eye',
            self::VIEWER => 'heroicon-o-eye',
        };
    }

    /**
     * Get all role values.
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Get options for select fields.
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn ($role) => [
            $role->value => $role->getLabel(),
        ])->toArray();
    }

    /**
     * Get options with descriptions for select fields.
     */
    public static function optionsWithDescriptions(): array
    {
        return collect(self::cases())->mapWithKeys(fn ($role) => [
            $role->value => [
                'label' => $role->getLabel(),
                'description' => $role->getDescription(),
            ],
        ])->toArray();
    }

    /**
     * Get the default permissions for the role.
     */
    public function getDefaultPermissions(): array
    {
        return match ($this) {
            self::OWNER => [
                'manage_translations' => true,
                'manage_groups' => true,
                'manage_contributors' => true,
                'manage_settings' => true,
                'import' => true,
                'export' => true,
                'scan' => true,
                'auto_translate' => true,
                'review' => true,
                'delete' => true,
                'api_access' => true,
            ],
            self::ADMIN => [
                'manage_translations' => true,
                'manage_groups' => true,
                'manage_contributors' => false,
                'manage_settings' => false,
                'import' => true,
                'export' => true,
                'scan' => true,
                'auto_translate' => true,
                'review' => true,
                'delete' => true,
                'api_access' => true,
            ],
            self::EDITOR => [
                'manage_translations' => true,
                'manage_groups' => false,
                'manage_contributors' => false,
                'manage_settings' => false,
                'import' => true,
                'export' => true,
                'scan' => false,
                'auto_translate' => false,
                'review' => false,
                'delete' => false,
                'api_access' => false,
            ],
            self::REVIEWER => [
                'manage_translations' => true,
                'manage_groups' => false,
                'manage_contributors' => false,
                'manage_settings' => false,
                'import' => false,
                'export' => false,
                'scan' => false,
                'auto_translate' => false,
                'review' => true,
                'delete' => false,
                'api_access' => false,
            ],
            self::VIEWER => [
                'view_translations' => true,
                'manage_translations' => false,
                'manage_groups' => false,
                'manage_contributors' => false,
                'manage_settings' => false,
                'import' => false,
                'export' => false,
                'scan' => false,
                'auto_translate' => false,
                'review' => false,
                'delete' => false,
                'api_access' => false,
            ],
        };
    }

    /**
     * Check if the role has higher privileges than another role.
     */
    public function hasHigherPrivilegesThan(self $role): bool
    {
        $hierarchy = [
            self::VIEWER->value => 0,
            self::REVIEWER->value => 1,
            self::EDITOR->value => 2,
            self::ADMIN->value => 3,
            self::OWNER->value => 4,
        ];

        return $hierarchy[$this->value] > $hierarchy[$role->value];
    }

    /**
     * Check if the role can manage other roles.
     */
    public function canManageRole(self $role): bool
    {
        // Only owners can manage other owners
        if ($role === self::OWNER) {
            return $this === self::OWNER;
        }

        // Admins can manage editors, reviewers, and viewers
        if ($this === self::ADMIN) {
            return in_array($role, [self::EDITOR, self::REVIEWER, self::VIEWER]);
        }

        // Owners can manage everyone
        return $this === self::OWNER;
    }
}