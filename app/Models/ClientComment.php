<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClientComment extends Model
{
    protected $fillable = ['client_id', 'user_id', 'parent_id', 'body'];

    /**
     * @return BelongsTo<Client>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * @return BelongsTo<User>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<ClientComment>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(ClientComment::class, 'parent_id');
    }

    /**
     * @return HasMany<ClientComment>
     */
    public function children(): HasMany
    {
        return $this->hasMany(ClientComment::class, 'parent_id')->oldest();
    }
}
