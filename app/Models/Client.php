<?php

namespace App\Models;

use App\Enums\ClientType;
use App\Models\Traits\Loggable;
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
    use HasFactory, SoftDeletes, LogsActivity, Loggable, InteractsWithMedia;

    protected $fillable = ['name', 'type', 'parent_id', 'is_active'];

    protected $casts = [
        'type' => ClientType::class,
        'is_active' => 'boolean',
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
     * Summary of parent
     * @return BelongsTo<Client, Client>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'parent_id');
    }

    /**
     * Summary of children
     * @return HasMany<Client>
     */
    public function children(): HasMany
    {
        return $this->hasMany(Client::class, 'parent_id');
    }

    /**
     * Summary of profile
     * @return HasOne<ClientProfile>
     */
    public function profile(): HasOne
    {
        return $this->hasOne(ClientProfile::class);
    }

    /**
     * Summary of managers
     * @return BelongsToMany<User>
     */
    public function managers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'client_user')
            ->withPivot('role')
            ->withTimestamps();
    }

    /**
     * Summary of details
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
     * Summary of registerMediaCollections
     * @return void
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('avatars')->singleFile();
    }
}
