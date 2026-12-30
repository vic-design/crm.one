<?php

namespace App\Http\Concerns;

use App\Enums\ContactType;
use App\Models\Role;
use App\Models\Tag;
use Illuminate\Http\Request;

trait ProvidesUserFormOptions
{
    /**
     * Unified set of references for user's form
     */
    protected function userFormOptions(): array
    {
        return [
            'availableRoles' => Role::select('id', 'name')->get(),
            'availableTags' => Tag::select('id', 'name', 'color')->get(),
            'availableContactTypes' => ContactType::all(),
        ];
    }
}
