<?php

namespace Database\Seeders;

use App\Models\Pharmacy;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $pharmacy = Pharmacy::query()->firstOrCreate(
            ['code' => 'MAIN'],
            ['name' => 'Default Pharmacy', 'is_active' => true]
        );

        $roles = [
            'Owner' => null,
            'Cashier' => null,
            'Inventory' => null,
        ];

        foreach ($roles as $name => $_) {
            $role = Role::query()->firstOrCreate(
                ['name' => $name, 'guard_name' => 'web'],
                ['description' => $name . ' role']
            );
            $roles[$name] = $role;
        }

        $users = [
            [
                'name' => 'Owner',
                'email' => 'owner@test.com',
                'password' => 'test1234',
                'role' => 'Owner',
            ],
            [
                'name' => 'Cashier',
                'email' => 'cashier@test.com',
                'password' => 'test1234',
                'role' => 'Cashier',
            ],
            [
                'name' => 'Inventory Manager',
                'email' => 'inventory@test.com',
                'password' => 'test1234',
                'role' => 'Inventory',
            ],
        ];

        foreach ($users as $data) {
            $user = User::query()->firstOrCreate(
                ['email' => $data['email']],
                [
                    'pharmacy_id' => $pharmacy->id,
                    'name' => $data['name'],
                    'password' => $data['password'],
                ]
            );

            $role = $roles[$data['role']] ?? null;
            if ($role) {
                $user->roles()->syncWithoutDetaching([$role->id]);
            }
        }
    }
}

