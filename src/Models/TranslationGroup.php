<?php

namespace Syriable\FilamentTranslationsPro\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

class TranslationGroup extends Model
{
    use HasFactory;
    use SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string|null
     */
    protected $table = null;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'name',
        'display_name',
        'description',
        'category',
        'order',
        'metadata',
        'is_vendor',
        'vendor_namespace',
        'is_json',
        'file_path',
        'total_keys',
        'translation_progress',
        'last_import_at',
        'last_export_at',
        'is_locked',
        'auto_translate_enabled',
        'excluded_locales',
        'created_by',
        'updated_by',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'metadata' => 'array',
        'is_vendor' => 'boolean',
        'is_json' => 'boolean',
        'is_locked' => 'boolean',
        'auto_translate_enabled' => 'boolean',
        'translation_progress' => 'array',
        'excluded_locales' => 'array',
        'last_import_at' => 'datetime',
        'last_export_at' => 'datetime',
        'order' => 'integer',
        'total_keys' => 'integer',
    ];

    /**
     * The model's default values for attributes.
     *
     * @var array
     */
    protected $attributes = [
        'order' => 0,
        'total_keys' => 0,
        'is_vendor' => false,
        'is_json' => false,
        'is_locked' => false,
        'auto_translate_enabled' => true,
    ];

    /**
     * Get the table associated with the model.
     *
     * @return string
     */
    public function getTable(): string
    {
        return $this->table ?? config('filament-translations-pro.tables.translation_groups', 'translation_groups');
    }

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        static::deleting(function (TranslationGroup $group) {
            if ($group->isForceDeleting()) {
                // Delete all translations when group is force deleted
                $group->translations()->forceDelete();
            }
        });
    }

    /**
     * Get the translations for the group.
     */
    public function translations(): HasMany
    {
        return $this->hasMany(Translation::class, 'group', 'name');
    }

    /**
     * Get the user who created the group.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model'), 'created_by');
    }

    /**
     * Get the user who last updated the group.
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model'), 'updated_by');
    }

    /**
     * Get the full name including vendor namespace.
     */
    protected function fullName(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->is_vendor && $this->vendor_namespace
                ? "{$this->vendor_namespace}::{$this->name}"
                : $this->name,
        );
    }

    /**
     * Get the file extension.
     */
    protected function fileExtension(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->is_json ? 'json' : 'php',
        );
    }

    /**
     * Check if the group has missing translations.
     */
    protected function hasMissingTranslations(): Attribute
    {
        return Attribute::make(
            get: function () {
                $progress = $this->translation_progress ?? [];
                
                foreach ($progress as $locale => $percentage) {
                    if ($percentage < 100) {
                        return true;
                    }
                }
                
                return false;
            },
        );
    }

    /**
     * Get the average translation progress.
     */
    protected function averageProgress(): Attribute
    {
        return Attribute::make(
            get: function () {
                $progress = $this->translation_progress ?? [];
                
                if (empty($progress)) {
                    return 0;
                }
                
                return round(array_sum($progress) / count($progress), 2);
            },
        );
    }

    /**
     * Scope a query to only include vendor groups.
     */
    public function scopeVendor(Builder $query, ?string $namespace = null): Builder
    {
        $query->where('is_vendor', true);

        if ($namespace) {
            $query->where('vendor_namespace', $namespace);
        }

        return $query;
    }

    /**
     * Scope a query to exclude vendor groups.
     */
    public function scopeNotVendor(Builder $query): Builder
    {
        return $query->where('is_vendor', false);
    }

    /**
     * Scope a query to only include JSON groups.
     */
    public function scopeJson(Builder $query): Builder
    {
        return $query->where('is_json', true);
    }

    /**
     * Scope a query to exclude JSON groups.
     */
    public function scopeNotJson(Builder $query): Builder
    {
        return $query->where('is_json', false);
    }

    /**
     * Scope a query to only include locked groups.
     */
    public function scopeLocked(Builder $query): Builder
    {
        return $query->where('is_locked', true);
    }

    /**
     * Scope a query to only include unlocked groups.
     */
    public function scopeUnlocked(Builder $query): Builder
    {
        return $query->where('is_locked', false);
    }

    /**
     * Scope a query to filter by category.
     */
    public function scopeCategory(Builder $query, string $category): Builder
    {
        return $query->where('category', $category);
    }

    /**
     * Scope a query to search groups.
     */
    public function scopeSearch(Builder $query, string $search): Builder
    {
        return $query->where(function ($q) use ($search) {
            $q->where('name', 'like', "%{$search}%")
                ->orWhere('display_name', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")
                ->orWhere('vendor_namespace', 'like', "%{$search}%");
        });
    }

    /**
     * Scope a query to order by the order column.
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('order')->orderBy('name');
    }

    /**
     * Lock the group.
     */
    public function lock(): void
    {
        $this->update(['is_locked' => true]);
    }

    /**
     * Unlock the group.
     */
    public function unlock(): void
    {
        $this->update(['is_locked' => false]);
    }

    /**
     * Enable auto-translation for the group.
     */
    public function enableAutoTranslate(): void
    {
        $this->update(['auto_translate_enabled' => true]);
    }

    /**
     * Disable auto-translation for the group.
     */
    public function disableAutoTranslate(): void
    {
        $this->update(['auto_translate_enabled' => false]);
    }

    /**
     * Mark the group as imported.
     */
    public function markAsImported(): void
    {
        $this->update(['last_import_at' => now()]);
    }

    /**
     * Mark the group as exported.
     */
    public function markAsExported(): void
    {
        $this->update(['last_export_at' => now()]);
    }

    /**
     * Update the translation progress for the group.
     */
    public function updateProgress(?array $locales = null): void
    {
        $locales = $locales ?? config('filament-translations-pro.supported_locales', ['en']);
        $progress = [];

        foreach ($locales as $locale => $name) {
            if (is_numeric($locale)) {
                $locale = $name;
            }

            $total = $this->translations()->forLocale($locale)->count();
            $filled = $this->translations()->forLocale($locale)->filled()->count();

            $progress[$locale] = $total > 0 ? round(($filled / $total) * 100, 2) : 0;
        }

        $this->update([
            'translation_progress' => $progress,
            'total_keys' => $this->translations()->distinct('key')->count(),
        ]);
    }

    /**
     * Get all unique keys in the group.
     */
    public function getUniqueKeys(): Collection
    {
        return $this->translations()
            ->distinct('key')
            ->pluck('key');
    }

    /**
     * Get missing translations for a locale.
     */
    public function getMissingTranslations(string $locale): Collection
    {
        return $this->translations()
            ->forLocale($locale)
            ->missing()
            ->get();
    }

    /**
     * Get filled translations for a locale.
     */
    public function getFilledTranslations(string $locale): Collection
    {
        return $this->translations()
            ->forLocale($locale)
            ->filled()
            ->get();
    }

    /**
     * Check if a locale is excluded from the group.
     */
    public function isLocaleExcluded(string $locale): bool
    {
        return in_array($locale, $this->excluded_locales ?? []);
    }

    /**
     * Add a locale to the excluded list.
     */
    public function excludeLocale(string $locale): void
    {
        $excluded = $this->excluded_locales ?? [];
        
        if (!in_array($locale, $excluded)) {
            $excluded[] = $locale;
            $this->update(['excluded_locales' => $excluded]);
        }
    }

    /**
     * Remove a locale from the excluded list.
     */
    public function includeLocale(string $locale): void
    {
        $excluded = $this->excluded_locales ?? [];
        $excluded = array_values(array_diff($excluded, [$locale]));
        
        $this->update(['excluded_locales' => $excluded]);
    }
}