<?php

namespace App\Models;

use App\Enums\ClientDetailTypeScope;
use App\Models\Traits\Loggable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class ClientDetailType extends Model
{
    use HasFactory, LogsActivity, Loggable;

    protected $fillable = [
        'name',
        'client_types',
        'is_system',
    ];

    protected $casts = [
        'client_types' => 'array',
        'is_system' => 'boolean',
    ];

    /**
     * Настройки логирования для Spatie
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'client_types', 'is_system'])
            ->logOnlyDirty()
            ->useLogName('client_detail_types')
            ->setDescriptionForEvent(fn(string $eventName) => "Тип детали \"{$this->name}\" был {$this->getActionLabel($eventName)}");
    }

    /**
     * Summary of details
     * @return HasMany<ClientProfileDetail>
     */
    public function details(): HasMany
    {
        return $this->hasMany(ClientProfileDetail::class, 'client_detail_type_id');
    }
}
