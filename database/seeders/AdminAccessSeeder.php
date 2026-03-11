<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AdminAccessSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $role = Role::query()->withoutGlobalScopes()->updateOrCreate(
                ['slug' => 'admin'],
                [
                    'name' => 'Administrator',
                    'is_active' => 'Y',
                    'remark' => 'System administrator role',
                ]
            );

            $permissions = collect($this->permissions())
                ->map(fn (array $permission) => Permission::query()->withoutGlobalScopes()->updateOrCreate(
                    ['key' => $permission['key']],
                    [
                        'name' => $permission['name'],
                        'url' => $permission['url'],
                        'remark' => $permission['remark'],
                        'is_active' => 'Y',
                        'parent_id' => null,
                    ]
                ));

            $role->permissions()->sync($permissions->pluck('id')->all());

            User::query()->withoutGlobalScopes()->updateOrCreate(
                ['email' => 'admin@example.com'],
                [
                    'name' => 'System Administrator',
                    'username' => 'admin',
                    'password' => 'password',
                    'role_id' => $role->id,
                    'is_active' => 'Y',
                    'email_verified_at' => now(),
                ]
            );
        });
    }

    protected function permissions(): array
    {
        return [
            ['key' => 'dashboard.view', 'name' => 'View Dashboard', 'url' => '/dashboard', 'remark' => 'Access dashboard'],
            ['key' => 'users.view', 'name' => 'View Users', 'url' => '/users', 'remark' => 'List users'],
            ['key' => 'users.create', 'name' => 'Create Users', 'url' => '/users/create', 'remark' => 'Create user'],
            ['key' => 'users.update', 'name' => 'Update Users', 'url' => '/users/update', 'remark' => 'Update user'],
            ['key' => 'users.delete', 'name' => 'Delete Users', 'url' => '/users/delete', 'remark' => 'Delete user'],
            ['key' => 'roles.view', 'name' => 'View Roles', 'url' => '/roles', 'remark' => 'List roles'],
            ['key' => 'roles.create', 'name' => 'Create Roles', 'url' => '/roles/create', 'remark' => 'Create role'],
            ['key' => 'roles.update', 'name' => 'Update Roles', 'url' => '/roles/update', 'remark' => 'Update role'],
            ['key' => 'roles.delete', 'name' => 'Delete Roles', 'url' => '/roles/delete', 'remark' => 'Delete role'],
            ['key' => 'permissions.view', 'name' => 'View Permissions', 'url' => '/permissions', 'remark' => 'List permissions'],
            ['key' => 'permissions.create', 'name' => 'Create Permissions', 'url' => '/permissions/create', 'remark' => 'Create permission'],
            ['key' => 'permissions.update', 'name' => 'Update Permissions', 'url' => '/permissions/update', 'remark' => 'Update permission'],
            ['key' => 'permissions.delete', 'name' => 'Delete Permissions', 'url' => '/permissions/delete', 'remark' => 'Delete permission'],
        ];
    }
}
