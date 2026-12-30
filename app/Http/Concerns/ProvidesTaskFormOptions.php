<?php

namespace App\Http\Concerns;

use App\Models\Client;
use App\Models\User;
use Illuminate\Http\Request;

trait ProvidesTaskFormOptions
{
    /**
     * Единый набор справочников для форм задач (index / show).
     */
    protected function taskFormOptions(Request $request): array
    {
        $currentUser = $request->user();

        return [
            'availableUsers' => User::select('id', 'name')
                ->orderBy('name')
                ->get(),
            'availableClients' => Client::visibleTo($currentUser)
                ->select('id', 'name')
                ->orderBy('name')
                ->get(),
        ];
    }
}
