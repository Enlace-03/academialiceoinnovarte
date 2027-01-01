<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Agrega los permisos de la biblioteca a los roles que ya existen. No usa el seeder:
 * syncPermissions quitaría los ajustes hechos a mano en los roles.
 */
return new class extends Migration
{
    private const ROLES = [
        'library.upload' => ['super_admin', 'rector', 'coordinator', 'teacher'],
        'library.review' => ['super_admin', 'rector', 'coordinator', 'teacher'],
        'library.delete.all' => ['super_admin', 'rector', 'coordinator'],
        'library.official.manage' => ['super_admin', 'rector', 'coordinator'],
    ];

    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::ROLES as $name => $roles) {
            $permission = Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);

            Role::query()->whereIn('name', $roles)->where('guard_name', 'web')->get()
                ->each(fn (Role $role) => $role->givePermissionTo($permission));
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::query()->whereIn('name', array_keys(self::ROLES))->get()->each->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
