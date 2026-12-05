<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //Create permissions
        $permissions = [
            'create posts',
            'edit own posts',
            'edit all posts',
            'delete own posts',
            'delete all posts',
            'publish posts',
            'manage users',
            'manage roles',
        ];

        foreach ($permissions as $permission) {
            Permission::create(attributes: ['name' => $permission]);
        }

        // create roles
        $authorRole = Role::create(attributes: ['name' => 'author']);
        $authorRole->givePermissionTo(permissions: [
            'create posts',
            'edit own posts',
            'delete own posts',
        ]);

        $subscriberRole = Role::create(attributes: ['name' => 'subscriber']);
        $subscriberRole->givePermissionTo(permissions: [
            // subscriber permissions if any
        ]);

        $adminRole = Role::create(attributes: ['name' => 'admin']);
        $adminRole->givePermissionTo(Permission::all());
    }
}