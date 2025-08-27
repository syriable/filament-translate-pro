<?php

namespace Syriable\FilamentTranslationsPro\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Syriable\FilamentTranslationsPro\Enums\ContributorRole;

class Contributor extends Model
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
        'user_id',
        'role',
        'permissions',
        'allowed_locales',
        'allowed_groups',
        'display_name',
        'bio',
        'avatar_url',
        'language_expertise',
        'total_translations',
        'approved_translations',
        'rejected_translations',
        'pending_translations',
        'approval_rate',
        'contribution_stats',
        'last_activity_at',
        'last_login_at',
        'login_count',
        'last_ip_address',
        'preferences',
        'preferred_locale',
        'email_notifications',
        'notification_settings',
        'is_active',
        'suspended_at',
        'suspension_reason',
        'invited_at',
        'accepted_at',
        'invitation_token',
        'api_access',
        'api_token',
        'api_token_expires_at',
        'created_by',
        'updated_by',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'role' => ContributorRole::class,
        'permissions' => 'array',
        'allowed_locales' => 'array',
        'allowed_groups' => 'array',
        'contribution_stats' => 'array',
        'preferences' => 'array',
        'notification_settings' => 'array',
        'is_active' => 'boolean',
        'email_notifications' => 'boolean',
        'api_access' => 'boolean',
        'last_activity_at' => 'datetime',
        'last_login_at' => 'datetime',
        'suspended_at' => 'datetime',
        'invited_at' => 'datetime',
        'accepted_at' => 'datetime',
        'api_token_expires_at' => 'datetime',
        'login_count' => 'integer',
        'total_translations' => 'integer',
        'approved_translations' => 'integer',
        'rejected_translations' => 'integer',
        'pending_translations' => 'integer',
        'approval_rate' => 'float',
    ];

    /**
     * The model's default values for attributes.
     *
     * @var array
     */
    protected $attributes = [
        'role' => ContributorRole::VIEWER,
        'is_active' => true,
        'email_notifications' => true,
        'api_access' => false,
        'login_count' => 0,
        'total_translations' => 0,
        'approved_translations' => 0,
        'rejected_translations' => 0,
        'pending_translations' => 0,
        'approval_rate' => 0.0,
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array<string>
     */
    protected $hidden = [
        'api_token',
        'invitation_token',
    ];

    /**
     * Get the table associated with the model.
     *
     * @return string
     */
    public function getTable(): string
    {
        return $this->table ?? config('filament-translations-pro.tables.contributors', 'translation_contributors');
    }

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function (Contributor $contributor) {
            if (!$contributor->invitation_token) {
                $contributor->invitation_token = Str::random(32);
            }
            
            if (!$contributor->invited_at) {
                $contributor->invited_at = now();
            }
        });
    }

    /**
     * Get the user associated with the contributor.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model'));
    }

    /**
     * Get the user who created the contributor.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model'), 'created_by');
    }

    /**
     * Get the user who last updated the contributor.
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model'), 'updated_by');
    }

    /**
     * Get translations created by this contributor.
     */
    public function createdTranslations(): HasMany
    {
        return $this->hasMany(Translation::class, 'created_by', 'user_id');
    }

    /**
     * Get translations updated by this contributor.
     */
    public function updatedTranslations(): HasMany
    {
        return $this->hasMany(Translation::class, 'updated_by', 'user_id');
    }

    /**
     * Get translations reviewed by this contributor.
     */
    public function reviewedTranslations(): HasMany
    {
        return $this->hasMany(Translation::class, 'reviewed_by', 'user_id');
    }

    /**
     * Get the contributor's name (display name or user name).
     */
    protected function name(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->display_name ?? $this->user?->name ?? 'Unknown',
        );
    }

    /**
     * Get the contributor's email.
     */
    protected function email(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->user?->email ?? null,
        );
    }

    /**
     * Check if the contributor is an owner.
     */
    protected function isOwner(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->role === ContributorRole::OWNER,
        );
    }

    /**
     * Check if the contributor is an admin.
     */
    protected function isAdmin(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->role === ContributorRole::ADMIN,
        );
    }

    /**
     * Check if the contributor is an editor.
     */
    protected function isEditor(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->role === ContributorRole::EDITOR,
        );
    }

    /**
     * Check if the contributor is a reviewer.
     */
    protected function isReviewer(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->role === ContributorRole::REVIEWER,
        );
    }

    /**
     * Check if the contributor is a viewer.
     */
    protected function isViewer(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->role === ContributorRole::VIEWER,
        );
    }

    /**
     * Check if the contributor is suspended.
     */
    protected function isSuspended(): Attribute
    {
        return Attribute::make(
            get: fn () => !is_null($this->suspended_at),
        );
    }

    /**
     * Check if the contributor has accepted the invitation.
     */
    protected function hasAccepted(): Attribute
    {
        return Attribute::make(
            get: fn () => !is_null($this->accepted_at),
        );
    }

    /**
     * Scope a query to only include active contributors.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->whereNull('suspended_at');
    }

    /**
     * Scope a query to only include suspended contributors.
     */
    public function scopeSuspended(Builder $query): Builder
    {
        return $query->whereNotNull('suspended_at');
    }

    /**
     * Scope a query to filter by role.
     */
    public function scopeRole(Builder $query, ContributorRole|string $role): Builder
    {
        if (is_string($role)) {
            $role = ContributorRole::from($role);
        }

        return $query->where('role', $role);
    }

    /**
     * Scope a query to search contributors.
     */
    public function scopeSearch(Builder $query, string $search): Builder
    {
        return $query->where(function ($q) use ($search) {
            $q->where('display_name', 'like', "%{$search}%")
                ->orWhere('bio', 'like', "%{$search}%")
                ->orWhere('language_expertise', 'like', "%{$search}%")
                ->orWhereHas('user', function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
        });
    }

    /**
     * Check if the contributor has permission to perform an action.
     */
    public function hasPermission(string $permission): bool
    {
        // Owners have all permissions
        if ($this->role === ContributorRole::OWNER) {
            return true;
        }

        // Check specific permissions
        $permissions = $this->permissions ?? [];
        
        if (isset($permissions[$permission])) {
            return $permissions[$permission] === true;
        }

        // Default permissions based on role
        return match ($this->role) {
            ContributorRole::ADMIN => in_array($permission, [
                'manage_translations',
                'manage_groups',
                'import',
                'export',
                'scan',
                'auto_translate',
                'review',
            ]),
            ContributorRole::EDITOR => in_array($permission, [
                'manage_translations',
                'import',
                'export',
            ]),
            ContributorRole::REVIEWER => in_array($permission, [
                'manage_translations',
                'review',
            ]),
            ContributorRole::VIEWER => in_array($permission, [
                'view_translations',
            ]),
            default => false,
        };
    }

    /**
     * Check if the contributor can manage a specific locale.
     */
    public function canManageLocale(string $locale): bool
    {
        // Owners and admins can manage all locales
        if (in_array($this->role, [ContributorRole::OWNER, ContributorRole::ADMIN])) {
            return true;
        }

        // Check allowed locales
        $allowedLocales = $this->allowed_locales ?? [];
        
        // If no specific locales are set, allow all
        if (empty($allowedLocales)) {
            return true;
        }

        return in_array($locale, $allowedLocales);
    }

    /**
     * Check if the contributor can manage a specific group.
     */
    public function canManageGroup(string $group): bool
    {
        // Owners and admins can manage all groups
        if (in_array($this->role, [ContributorRole::OWNER, ContributorRole::ADMIN])) {
            return true;
        }

        // Check allowed groups
        $allowedGroups = $this->allowed_groups ?? [];
        
        // If no specific groups are set, allow all
        if (empty($allowedGroups)) {
            return true;
        }

        return in_array($group, $allowedGroups);
    }

    /**
     * Update activity timestamp.
     */
    public function updateActivity(): void
    {
        $this->update(['last_activity_at' => now()]);
    }

    /**
     * Record a login.
     */
    public function recordLogin(?string $ipAddress = null): void
    {
        $this->update([
            'last_login_at' => now(),
            'login_count' => $this->login_count + 1,
            'last_ip_address' => $ipAddress ?? request()->ip(),
        ]);
    }

    /**
     * Accept the invitation.
     */
    public function acceptInvitation(): void
    {
        $this->update([
            'accepted_at' => now(),
            'invitation_token' => null,
        ]);
    }

    /**
     * Suspend the contributor.
     */
    public function suspend(?string $reason = null): void
    {
        $this->update([
            'is_active' => false,
            'suspended_at' => now(),
            'suspension_reason' => $reason,
        ]);
    }

    /**
     * Unsuspend the contributor.
     */
    public function unsuspend(): void
    {
        $this->update([
            'is_active' => true,
            'suspended_at' => null,
            'suspension_reason' => null,
        ]);
    }

    /**
     * Generate a new API token.
     */
    public function generateApiToken(?int $expiresInDays = 365): string
    {
        $token = Str::random(60);
        
        $this->update([
            'api_token' => hash('sha256', $token),
            'api_token_expires_at' => now()->addDays($expiresInDays),
        ]);

        return $token;
    }

    /**
     * Revoke the API token.
     */
    public function revokeApiToken(): void
    {
        $this->update([
            'api_token' => null,
            'api_token_expires_at' => null,
        ]);
    }

    /**
     * Update contribution statistics.
     */
    public function updateStatistics(): void
    {
        $stats = [
            'total' => $this->createdTranslations()->count() + $this->updatedTranslations()->count(),
            'approved' => $this->createdTranslations()->approved()->count(),
            'rejected' => $this->createdTranslations()->rejected()->count(),
            'pending' => $this->createdTranslations()->pending()->count(),
        ];

        $approvalRate = $stats['total'] > 0
            ? round(($stats['approved'] / $stats['total']) * 100, 2)
            : 0;

        $this->update([
            'total_translations' => $stats['total'],
            'approved_translations' => $stats['approved'],
            'rejected_translations' => $stats['rejected'],
            'pending_translations' => $stats['pending'],
            'approval_rate' => $approvalRate,
        ]);
    }
}