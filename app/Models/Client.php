<?php

namespace App\Models;

use App\Enums\ClientType;
use App\Enums\ClientUserRole;
use App\Models\Traits\HasTags;
use App\Models\Traits\Loggable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Client extends Model implements HasMedia
{
    use HasFactory, SoftDeletes, LogsActivity, Loggable, InteractsWithMedia, HasTags;

    protected $fillable = ['name', 'type', 'parent_id', 'is_active'];

    protected $casts = [
        'type' => ClientType::class,
        'is_active' => 'boolean',
        'can_view' => 'boolean',
    ];

    protected $appends = ['avatar_url'];

    /**
     * @return string|null
     */
    public function getAvatarUrlAttribute(): ?string
    {
        return $this->getFirstMediaUrl('avatars') ?: null;
    }

    /**
     * Настройки логирования для Spatie
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'type', 'parent_id', 'is_active'])
            ->logOnlyDirty()
            ->useLogName('clients')
            ->setDescriptionForEvent(fn(string $eventName) => "Клиент {$this->name} был {$this->getActionLabel($eventName)}");
    }

    /**
     * @return BelongsTo<Client, Client>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'parent_id');
    }

    /**
     * @return HasMany<Client>
     */
    public function children(): HasMany
    {
        return $this->hasMany(Client::class, 'parent_id');
    }

    /**
     * @return HasOne<ClientProfile>
     */
    public function profile(): HasOne
    {
        return $this->hasOne(ClientProfile::class);
    }

    /**
     * @return BelongsToMany<User>
     */
    public function managers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'client_user')
            ->withPivot('role')
            ->withTimestamps();
    }

    /**
     * @return HasManyThrough<ClientProfileDetail, ClientProfile>
     */
    public function details(): HasManyThrough
    {
        return $this->hasManyThrough(
            ClientProfileDetail::class,
            ClientProfile::class,
            'client_id',
            'client_profile_id'
        );
    }

    /**
     * @return HasMany<ClientComment>
     */
    public function comments(): HasMany
    {
        return $this->hasMany(ClientComment::class);
    }

    /**
     * @return void
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('avatars')->singleFile();
        $this->addMediaCollection('attachments');
    }

    /**
     * Clinet's creator
     * @return User|null
     */
    public function creator(): ?User
    {
        return $this->managers->firstWhere('pivot.role', ClientUserRole::CREATOR->value);
    }

    /**
     * Point of truth: is owner, or creator
     * @return User|null
     */
    public function effectiveOwner(): ?User
    {
        return $this->managers->firstWhere('pivot.role', ClientUserRole::OWNER->value)
            ?? $this->creator();
    }

    /**
     * Who can manage client's managers
     * @param User $user
     * @return boolean
     */
    public function isManagedBy(User $user): bool
    {
        $manager = $this->managers->firstWhere('id', $user->id);

        return $manager !== null && in_array(
            $manager->pivot->role,
            [ClientUserRole::CREATOR->value, ClientUserRole::OWNER->value],
            true
        );
    }

    /**
     * Clients visibility
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param User $user
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->hasRole('admin')) {
            return $query;
        }

        return $query->whereHas(
            'managers',
            fn ($q) => $q->where('users.id', $user->id)
        );
    }

    /**
     * Visible to whom?
     * @param User $user
     * @return boolean
     */
    public function isVisibleTo(User $user): bool
    {
        return $user->hasRole('admin')
            || $this->managers->contains('id', $user->id);
    }
}
