<?php

namespace App\Models;

use App\Enums\TaskStatus;
use App\Models\Traits\Loggable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Task extends Model implements HasMedia
{
    use InteractsWithMedia, LogsActivity, Loggable;

    protected $fillable = [
        'title',
        'description',
        'status',
        'is_active',
        'creator_id',
        'creator_name',
        'assignee_id',
        'assigned_at',
        'deadline',
    ];

    protected $casts = [
        'status' => TaskStatus::class,
        'is_active' => 'boolean',
        'assigned_at' => 'datetime',
        'deadline' => 'date',
    ];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('attachments');
    }

    /**
     * @return \Spatie\Activitylog\Support\LogOptions
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['title', 'status', 'assignee_id', 'deadline', 'is_active'])
            ->logOnlyDirty()
            ->useLogName('tasks')
            ->setDescriptionForEvent(fn (string $eventName) => "Задача \"{$this->title}\" была {$this->getActionLabel($eventName)}");
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany
     */
    public function observers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'task_observer');
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany
     */
    public function clients(): BelongsToMany
    {
        return $this->belongsToMany(Client::class, 'task_client');
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function comments(): HasMany
    {
        return $this->hasMany(TaskComment::class)->oldest();
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function worklogs(): HasMany
    {
        return $this->hasMany(TaskWorklog::class)->orderByDesc('date');
    }

    /**
     * @param User $user
     * @return boolean
     */
    public function isCreatedBy(User $user): bool
    {
        return $this->creator_id === $user->id;
    }

    /**
     * @param User $user
     * @return boolean
     */
    public function isAssignedTo(User $user): bool
    {
        return $this->assignee_id === $user->id;
    }

    /**
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
