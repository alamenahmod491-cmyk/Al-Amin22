<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $roles = ['super_admin' => 'Super Admin', 'staff' => 'Staff / Consultant', 'partner_agency' => 'Partner Agency', 'client' => 'Client'];
        foreach ($roles as $name => $label) {
            Role::updateOrCreate(['name' => $name], ['label' => $label]);
        }
        $perms = [
            'requirements.view' => ['staff'], 'requirements.manage' => [], 'requirements.publish' => [],
            'clients.manage' => ['staff', 'partner_agency'], 'cases.manage' => ['staff', 'partner_agency'],
            'documents.verify' => ['staff'], 'assessments.run' => ['staff'], 'assessments.request' => ['partner_agency', 'client'],
            'reports.view' => ['staff', 'partner_agency'], 'users.manage' => [], 'settings.manage' => [], 'audit.view' => [],
        ];
        foreach ($perms as $key => $roleNames) {
            $p = Permission::updateOrCreate(['key' => $key], ['description' => ucfirst(str_replace('.', ' ', $key))]);
            foreach ($roleNames as $rn) {
                Role::where('name', $rn)->first()->permissions()->syncWithoutDetaching([$p->id]);
            }
        }
    }
}
