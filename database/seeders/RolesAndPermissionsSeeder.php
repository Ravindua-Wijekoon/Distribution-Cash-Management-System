<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    /** Capability map straight out of spec §12. */
    public const PERMISSIONS = [
        'manage master data',     // dealerships / routes / shops / vehicles
        'manage users',           // create / edit / delete system users
        'upload cash form',
        'enter payments',
        'update cheque status',
        'view dashboard',
        'edit reconciled forms',
    ];

    public const ROLES = [
        'admin' => self::PERMISSIONS,
        'office_clerk' => [
            'upload cash form',
            'enter payments',
            'update cheque status',
            'view dashboard',
        ],
        'viewer' => [
            'view dashboard',
        ],
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        // Refresh the cache so the just-created permissions are resolvable below.
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::ROLES as $roleName => $permissions) {
            $role = Role::findOrCreate($roleName, 'web');
            $role->syncPermissions($permissions);
        }
    }
}
