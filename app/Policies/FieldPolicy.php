<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Field;
use App\Models\User;

final class FieldPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->role === Role::Petani;
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function view(User $user, Field $field): bool
    {
        return $this->viewAny($user) && $field->user_id === $user->id;
    }

    public function update(User $user, Field $field): bool
    {
        return $this->view($user, $field);
    }

    public function delete(User $user, Field $field): bool
    {
        return $this->view($user, $field);
    }
}
