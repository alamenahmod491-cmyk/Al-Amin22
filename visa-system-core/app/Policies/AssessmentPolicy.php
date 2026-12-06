<?php

namespace App\Policies;

use App\Models\Assessment;
use App\Models\Client;
use App\Models\User;

class AssessmentPolicy
{
    public function view(User $u, Assessment $a): bool
    {
        return $u->is_active && Assessment::query()->visibleTo($u)->whereKey($a->id)->exists();
    }

    /** Agencies and clients may request; only admin/staff on assigned clients may run or re-run directly. */
    public function run(User $u, Client $c): bool
    {
        return $u->is_active && ($u->isSuperAdmin() || ($u->isStaff() && Client::query()->visibleTo($u)->whereKey($c->id)->exists()));
    }

    public function request(User $u, Client $c): bool
    {
        return $u->is_active && Client::query()->visibleTo($u)->whereKey($c->id)->exists();
    }

    public function publish(User $u, Assessment $a): bool
    {
        return ($u->isSuperAdmin() || $u->isStaff()) && $this->view($u, $a);
    }
}
