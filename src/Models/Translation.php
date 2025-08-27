<?php

namespace Syriable\FilamentTranslationsPro\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;
use Syriable\FilamentTranslationsPro\Database\Factories\TranslationFactory;
use Syriable\FilamentTranslationsPro\Enums\TranslationStatus;

class Translation extends Model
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
        'group',
        'key',
        'locale',
        'value',
        'original_value',
        'metadata',
        'is_vendor',
        'vendor_namespace',
        'is_json',
        'is_reviewed',
        'is_locked',
        'status',
        'is_auto_translated',
        'auto_translate_provider',
        'auto_translated_at',
        'usage_count',
        'last_used_at',
        'created_by',
        'updated_by',
        'reviewed_by',
        'reviewed_at',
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
        'is_reviewed' => 'boolean',
        'is_locked' => 'boolean',
        'is_auto_translated' => 'boolean',
        'usage_count' => 'integer',
        'auto_translated_at' => 'datetime',
        'last_used_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'status' => TranslationStatus::class,
    ];

    /**
     * The model's default values for attributes.
     *
     * @var array
     */
    protected $attributes = [
        'status' => TranslationStatus::PENDING,
        'is_vendor' => false,
        'is_json' => false,
        'is_reviewed' => false,
        'is_locked' => false,
        'is_auto_translated' => false,
        'usage_count' => 0,
    ];

    /**
     * Get the table associated with the model.
     *
     * @return string
     */
    public function getTable(): string
    {
        return $this->table ?? config('filament-translations-pro.tables.translations', 'translations');
    }

    /**
     * Create a new factory instance for the model.
     *
     * @return \Illuminate\Database\Eloquent\Factories\Factory
     */
    protected static function newFactory()
    {
        return TranslationFactory::new();
    }

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        static::saving(function (Translation $translation) {
            // Clear cache when translation is saved
            $translation->clearCache();
        });

        static::deleted(function (Translation $translation) {
            // Clear cache when translation is deleted
            $translation->clearCache();
        });
    }

    /**
     * Get the user who created the translation.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model'), 'created_by');
    }

    /**
     * Get the user who last updated the translation.
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model'), 'updated_by');
    }

    /**
     * Get the user who reviewed the translation.
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model'), 'reviewed_by');
    }

    /**
     * Get the translation group.
     */
    public function translationGroup(): BelongsTo
    {
        return $this->belongsTo(TranslationGroup::class, 'group', 'name');
    }

    /**
     * Get the translation history.
     */
    public function history(): HasMany
    {
        return $this->hasMany(TranslationHistory::class)->orderBy('created_at', 'desc');
    }

    /**
     * Get the full translation key (group.key).
     */
    protected function fullKey(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->is_json ? $this->key : "{$this->group}.{$this->key}",
        );
    }

    /**
     * Get the display name for the translation.
     */
    protected function displayName(): Attribute
    {
        return Attribute::make(
            get: fn () => str($this->key)
                ->replace('_', ' ')
                ->replace('-', ' ')
                ->title()
                ->toString(),
        );
    }

    /**
     * Check if the translation is missing (no value).
     */
    protected function isMissing(): Attribute
    {
        return Attribute::make(
            get: fn () => is_null($this->value) || $this->value === '',
        );
    }

    /**
     * Check if the translation is pending.
     */
    protected function isPending(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->status === TranslationStatus::PENDING,
        );
    }

    /**
     * Check if the translation is approved.
     */
    protected function isApproved(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->status === TranslationStatus::APPROVED,
        );
    }

    /**
     * Check if the translation is rejected.
     */
    protected function isRejected(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->status === TranslationStatus::REJECTED,
        );
    }

    /**
     * Check if the translation needs review.
     */
    protected function needsReview(): Attribute
    {
        return Attribute::make(
            get: fn () => !$this->is_reviewed && $this->value !== null && $this->value !== '',
        );
    }

    /**
     * Scope a query to only include translations for a specific locale.
     */
    public function scopeForLocale(Builder $query, string $locale): Builder
    {
        return $query->where('locale', $locale);
    }

    /**
     * Scope a query to only include translations for a specific group.
     */
    public function scopeForGroup(Builder $query, string $group): Builder
    {
        return $query->where('group', $group);
    }

    /**
     * Scope a query to only include vendor translations.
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
     * Scope a query to exclude vendor translations.
     */
    public function scopeNotVendor(Builder $query): Builder
    {
        return $query->where('is_vendor', false);
    }

    /**
     * Scope a query to only include JSON translations.
     */
    public function scopeJson(Builder $query): Builder
    {
        return $query->where('is_json', true);
    }

    /**
     * Scope a query to exclude JSON translations.
     */
    public function scopeNotJson(Builder $query): Builder
    {
        return $query->where('is_json', false);
    }

    /**
     * Scope a query to only include missing translations.
     */
    public function scopeMissing(Builder $query): Builder
    {
        return $query->where(function ($q) {
            $q->whereNull('value')
                ->orWhere('value', '');
        });
    }

    /**
     * Scope a query to only include filled translations.
     */
    public function scopeFilled(Builder $query): Builder
    {
        return $query->where(function ($q) {
            $q->whereNotNull('value')
                ->where('value', '!=', '');
        });
    }

    /**
     * Scope a query to only include reviewed translations.
     */
    public function scopeReviewed(Builder $query): Builder
    {
        return $query->where('is_reviewed', true);
    }

    /**
     * Scope a query to only include unreviewed translations.
     */
    public function scopeUnreviewed(Builder $query): Builder
    {
        return $query->where('is_reviewed', false);
    }

    /**
     * Scope a query to only include locked translations.
     */
    public function scopeLocked(Builder $query): Builder
    {
        return $query->where('is_locked', true);
    }

    /**
     * Scope a query to only include unlocked translations.
     */
    public function scopeUnlocked(Builder $query): Builder
    {
        return $query->where('is_locked', false);
    }

    /**
     * Scope a query to only include auto-translated translations.
     */
    public function scopeAutoTranslated(Builder $query): Builder
    {
        return $query->where('is_auto_translated', true);
    }

    /**
     * Scope a query to only include manually translated translations.
     */
    public function scopeManuallyTranslated(Builder $query): Builder
    {
        return $query->where('is_auto_translated', false);
    }

    /**
     * Scope a query to filter by status.
     */
    public function scopeStatus(Builder $query, TranslationStatus|string $status): Builder
    {
        if (is_string($status)) {
            $status = TranslationStatus::from($status);
        }

        return $query->where('status', $status);
    }

    /**
     * Scope a query to search translations.
     */
    public function scopeSearch(Builder $query, string $search): Builder
    {
        return $query->where(function ($q) use ($search) {
            $q->where('key', 'like', "%{$search}%")
                ->orWhere('value', 'like', "%{$search}%")
                ->orWhere('group', 'like', "%{$search}%");
        });
    }

    /**
     * Mark the translation as reviewed.
     */
    public function markAsReviewed(?int $userId = null): void
    {
        $this->update([
            'is_reviewed' => true,
            'reviewed_by' => $userId ?? auth()->id(),
            'reviewed_at' => now(),
            'status' => TranslationStatus::APPROVED,
        ]);
    }

    /**
     * Mark the translation as approved.
     */
    public function approve(?int $userId = null): void
    {
        $this->update([
            'status' => TranslationStatus::APPROVED,
            'is_reviewed' => true,
            'reviewed_by' => $userId ?? auth()->id(),
            'reviewed_at' => now(),
        ]);
    }

    /**
     * Mark the translation as rejected.
     */
    public function reject(?int $userId = null): void
    {
        $this->update([
            'status' => TranslationStatus::REJECTED,
            'reviewed_by' => $userId ?? auth()->id(),
            'reviewed_at' => now(),
        ]);
    }

    /**
     * Lock the translation.
     */
    public function lock(): void
    {
        $this->update(['is_locked' => true]);
    }

    /**
     * Unlock the translation.
     */
    public function unlock(): void
    {
        $this->update(['is_locked' => false]);
    }

    /**
     * Increment the usage count.
     */
    public function incrementUsage(): void
    {
        $this->increment('usage_count');
        $this->update(['last_used_at' => now()]);
    }

    /**
     * Get the cache key for the translation.
     */
    public function getCacheKey(): string
    {
        return sprintf(
            'translation.%s.%s.%s',
            $this->locale,
            $this->group,
            $this->key
        );
    }

    /**
     * Cache the translation.
     */
    public function cache(): void
    {
        if (config('filament-translations-pro.cache.enabled')) {
            Cache::put(
                $this->getCacheKey(),
                $this->value,
                config('filament-translations-pro.cache.ttl')
            );
        }
    }

    /**
     * Clear the translation cache.
     */
    public function clearCache(): void
    {
        Cache::forget($this->getCacheKey());
        Cache::forget("translations.{$this->locale}");
        Cache::forget("translations.{$this->locale}.{$this->group}");
    }

    /**
     * Create a history record for the translation.
     */
    public function createHistory(string $action, ?string $oldValue = null, ?string $comment = null): void
    {
        $this->history()->create([
            'group' => $this->group,
            'key' => $this->key,
            'locale' => $this->locale,
            'old_value' => $oldValue ?? $this->getOriginal('value'),
            'new_value' => $this->value,
            'action' => $action,
            'comment' => $comment,
            'source' => request()->is('api/*') ? 'api' : 'ui',
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'user_id' => auth()->id(),
            'user_name' => auth()->user()?->name,
        ]);
    }
}