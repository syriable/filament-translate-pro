<?php

namespace Syriable\FilamentTranslationsPro\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum TranslationStatus: string implements HasLabel, HasColor, HasIcon
{
    case PENDING = 'pending';
    case TRANSLATED = 'translated';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';

    /**
     * Get the label for the status.
     */
    public function getLabel(): string
    {
        return match ($this) {
            self::PENDING => __('filament-translations-pro::translations.status.pending'),
            self::TRANSLATED => __('filament-translations-pro::translations.status.translated'),
            self::APPROVED => __('filament-translations-pro::translations.status.approved'),
            self::REJECTED => __('filament-translations-pro::translations.status.rejected'),
        };
    }

    /**
     * Get the color for the status.
     */
    public function getColor(): string
    {
        return match ($this) {
            self::PENDING => 'gray',
            self::TRANSLATED => 'info',
            self::APPROVED => 'success',
            self::REJECTED => 'danger',
        };
    }

    /**
     * Get the icon for the status.
     */
    public function getIcon(): string
    {
        return match ($this) {
            self::PENDING => 'heroicon-o-clock',
            self::TRANSLATED => 'heroicon-o-language',
            self::APPROVED => 'heroicon-o-check-circle',
            self::REJECTED => 'heroicon-o-x-circle',
        };
    }

    /**
     * Get all status values.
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
        return collect(self::cases())->mapWithKeys(fn ($status) => [
            $status->value => $status->getLabel(),
        ])->toArray();
    }

    /**
     * Check if the status is pending.
     */
    public function isPending(): bool
    {
        return $this === self::PENDING;
    }

    /**
     * Check if the status is translated.
     */
    public function isTranslated(): bool
    {
        return $this === self::TRANSLATED;
    }

    /**
     * Check if the status is approved.
     */
    public function isApproved(): bool
    {
        return $this === self::APPROVED;
    }

    /**
     * Check if the status is rejected.
     */
    public function isRejected(): bool
    {
        return $this === self::REJECTED;
    }

    /**
     * Check if the status needs review.
     */
    public function needsReview(): bool
    {
        return in_array($this, [self::PENDING, self::TRANSLATED]);
    }
}