<?php

namespace App\Models;

use App\Models\Traits\Loggable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class ClientProfileDetail extends Model
{
    use HasFactory, LogsActivity, Loggable;

    protected $fillable = [
        'client_profile_id',
        'client_detail_type_id',
        'custom_type_name',
        'value',
        'details',
    ];

    /**
     * Настройки логирования для Spatie
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['client_detail_type_id', 'custom_type_name', 'value', 'details'])
            ->logOnlyDirty()
            ->useLogName('client_profile_details')
            ->setDescriptionForEvent(fn(string $eventName) => "Деталь клиента была {$this->getActionLabel($eventName)}");
    }

    /**
     * Summary of profile
     * @return BelongsTo<ClientProfile, ClientProfileDetail>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(ClientProfile::class, 'client_profile_id');
    }

    /**
     * Summary of type
     * @return BelongsTo<ClientDetailType, ClientProfileDetail>
     */
    public function type(): BelongsTo
    {
        return $this->belongsTo(ClientDetailType::class, 'client_detail_type_id');
    }
}
