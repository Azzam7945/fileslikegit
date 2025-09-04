<?php

namespace Database\Seeders;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolesPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {


        $adminRole = Role::firstOrCreate(['name' => 'admin']);
        $ownergroupRole  = Role::firstOrCreate(['name' => 'ownergroup']);
        $memberRole = Role::firstOrCreate(['name' => 'member']);
        $member2Role = Role::firstOrCreate(['name' => 'member2']);
        $ownerfileRole = Role::firstOrCreate(['name' => 'ownerfile']);

        $permissions = [
            'view files',
            'edit files',
            'delete files',
            'add files',
            'delete group',
            'all users in group',
            'all users',
            'all files',
            'all groups',
            'block user',
            'accept file'
        ];


        foreach ($permissions as $permissionName) {
            Permission::firstOrCreate(['name' => $permissionName, 'guard_name' => 'web']);
        }

        $adminRole->syncPermissions($permissions);
        $memberRole->givePermissionTo(['view files','edit files','add files','all groups']);
        $member2Role->givePermissionTo(['view files', 'add files','edit files','all groups']);

        $ownergroupRole->givePermissionTo(['view files',
            'edit files',
            'delete files',
            'add files',
            'delete group',
            'all groups',
            'all users in group',
            'accept file']);

        $ownerfileRole->givePermissionTo(['view files',
            'edit files',
            'all groups',
            'delete files',
            'add files']);

        $adminUser = User::create([
            'name' => 'bilal',
            'email' => 'bilal.dev@rbs.com',
            'phone' => '0969616331',
            'password' => Hash::make('developer123'),
            'email_verified_at' => Carbon::now(),
            'image' => null,
        ]);
        $adminUser->assignRole($adminRole);
        $permissions = $adminRole->permissions()->pluck(column: 'name')->toArray();
        $adminUser->givePermissionTo($permissions);

        // Create a client user and assign the client role
        $memberUser = User::create([
            'name' => 'client_user',
            'email' => 'client@example.com',
            'phone' => '1234567890',
            'password' => Hash::make('client123'),
            'email_verified_at' => Carbon::now(),
            'image' => null,
        ]);
        $memberUser->assignRole($memberRole);
        $permissions = $memberRole->permissions()->pluck(column: 'name')->toArray();
        $memberUser->givePermissionTo($permissions);
    }
}
