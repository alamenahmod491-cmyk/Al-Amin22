<?php

namespace App\Policies;

use App\Models\User;
use App\Models\VisaCase;

class CasePolicy
{
    public function view(User $u, VisaCase $case): bool
    {
        return $u->is_active && VisaCase::query()->visibleTo($u)->whereKey($case->id)->exists();
    }

    /** Clients may read their case but not change it. */
    public function update(User $u, VisaCase $case): bool
    {
        return !$u->isClient() && $this->view($u, $case);
    }

    public function assign(User $u): bool { return $u->isSuperAdmin(); }

    public function addInternalNote(User $u, VisaCase $case): bool { return ($u->isSuperAdmin() || $u->isStaff()) && $this->view($u, $case); }
}
