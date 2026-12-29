<?php

namespace App\Http\Concerns;

use App\Enums\ClientType;
use App\Enums\ContactType;
use App\Models\Client;
use App\Models\ClientDetailType;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Http\Request;

trait ProvidesClientFormOptions
{
    /**
     * Unified set of references for client's form
     */
    protected function clientFormOptions(Request $request, ?Client $client = null): array
    {
        $user = $request->user();

        return [
            'availableTypes' => ClientType::options(),
            'availableContactTypes' => ContactType::all(),
            'availableDetailTypes' => ClientDetailType::all(),
            'availableCompanies' => Client::where('type', ClientType::LEGAL)
                ->when($client, fn ($q) => $q->where('id', '!=', $client->id))
                ->visibleTo($user)->select('id', 'name')->get(),
            'availableOwners' => User::whereDoesntHave('roles', fn ($q) => $q->where('name', 'admin'))
                ->select('id', 'name')->orderBy('name')->get(),
            'availableUsers' => User::select('id', 'name')->orderBy('name')->get(),
            'availableTags' => Tag::select('id', 'name', 'color')->get(),
        ];
    }
}
