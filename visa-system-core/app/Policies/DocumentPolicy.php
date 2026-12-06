<?php

namespace App\Policies;

use App\Models\Client;
use App\Models\ClientDocument;
use App\Models\User;

class DocumentPolicy
{
    public function view(User $u, ClientDocument $d): bool
    {
        return $u->is_active && Client::query()->visibleTo($u)->whereKey($d->client_id)->exists();
    }

    public function upload(User $u, Client $c): bool
    {
        return $u->is_active && Client::query()->visibleTo($u)->whereKey($c->id)->exists();
    }

    public function verify(User $u, ClientDocument $d): bool
    {
        return ($u->isSuperAdmin() || $u->isStaff()) && $this->view($u, $d);
    }
}
