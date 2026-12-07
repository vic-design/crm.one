<?php

namespace App\Models;

use App\Enums\ContactType;
use App\Models\Traits\Loggable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class ClientProfile extends Model
{
    use HasFactory, LogsActivity, Loggable;

    protected $fillable = ['client_id', 'bio'];

    protected $appends = ['primary_phone', 'primary_telegram'];

    /**
     * Настройки логирования для Spatie
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['bio'])
            ->logOnlyDirty()
            ->useLogName('client_profiles')
            ->setDescriptionForEvent(fn(string $eventName) => "Профиль клиента был {$this->getActionLabel($eventName)}");
    }

    /**
     * Summary of client
     * @return BelongsTo<Client, ClientProfile>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * Summary of details
     * @return HasMany<ClientProfileDetail>
     */
    public function details(): HasMany
    {
        return $this->hasMany(ClientProfileDetail::class);
    }

    /**
     * Summary of contacts
     * @return MorphMany
     */
    public function contacts(): MorphMany
    {
        return $this->morphMany(Contact::class, 'contactable');
    }

    /**
     * Summary of syncContacts
     * @param array $contactsData
     * @return void
     */
    public function syncContacts(array $contactsData): void
    {
        $existingContacts = $this->contacts->keyBy(function ($contact) {
            return $contact->type->value . '|' . $contact->value;
        });

        $newContacts = collect($contactsData)
            ->filter(fn($c) => !empty($c['type']) && !empty($c['value']))
            ->keyBy(fn($c) => $c['type'] . '|' . $c['value']);

        foreach ($existingContacts as $key => $contact) {
            if (!$newContacts->has($key)) {
                $contact->delete();
            }
        }

        foreach ($newContacts as $key => $contactData) {
            if ($existingContacts->has($key)) {
                $existing = $existingContacts->get($key);
                if ($existing->description !== ($contactData['description'] ?? null)) {
                    $existing->update([
                        'description' => $contactData['description'] ?? null,
                    ]);
                }
            } else {
                $this->contacts()->create([
                    'type' => $contactData['type'],
                    'value' => $contactData['value'],
                    'description' => $contactData['description'] ?? null,
                ]);
            }
        }
    }

    /**
     * Summary of getPrimaryPhoneAttribute
     * @return string|null
     */
    public function getPrimaryPhoneAttribute(): ?string
    {
        return $this->contacts->where('type', ContactType::PHONE)->first()?->value;
    }

    /**
     * Summary of getPrimaryTelegramAttribute
     * @return string|null
     */
    public function getPrimaryTelegramAttribute(): ?string
    {
        return $this->contacts->where('type', ContactType::TELEGRAM)->first()?->value;
    }
}
