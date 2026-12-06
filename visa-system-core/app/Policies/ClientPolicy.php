<?php

namespace App\Policies;

use App\Models\Client;
use App\Models\User;

class ClientPolicy
{
    public function viewAny(User $u): bool { return $u->is_active; }

    public function view(User $u, Client $c): bool
    {
        return $u->is_active && Client::query()->visibleTo($u)->whereKey($c->id)->exists();
    }

    public function create(User $u): bool { return $u->is_active && ($u->isSuperAdmin() || $u->isStaff() || ($u->isAgency() && $u->agency?->isApproved())); }

    public function update(User $u, Client $c): bool { return $this->view($u, $c); }

    public function delete(User $u, Client $c): bool { return $u->isSuperAdmin(); }
}
