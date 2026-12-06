<?php

namespace App\Policies;

use App\Models\User;

class RequirementPolicy
{
    public function viewAny(User $u): bool { return $u->is_active && ($u->isSuperAdmin() || $u->isStaff()); }
    public function manage(User $u): bool { return $u->is_active && $u->isSuperAdmin(); }
    public function approve(User $u): bool { return $u->is_active && $u->isSuperAdmin() && $u->hasPermission('requirements.publish'); }
}
