<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class GrowthOwnershipPolicy
{
    public function manage(User $user, Model $record): bool
    {
        return (int) $record->getAttribute('user_id') === (int) $user->id;
    }
}
