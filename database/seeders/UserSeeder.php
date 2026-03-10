<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $roleNames = [
            'Owner',
            'Manager',
            'Cashier',
            'Pharmacist',
            'Inventory Manager',
        ];

        foreach ($roleNames as $name) {
            Role::query()->firstOrCreate(
                ['name' => $name],
                [
                    'guard_name' => 'web',
                    'description' => $name . ' role',
                ]
            );
        }

        $users = [
            [
                'name' => 'Test Owner',
                'email' => 'owner@test.com',
                'password' => 'test1234',
                'role' => 'Owner',
            ],
            [
                'name' => 'Test Cashier',
                'email' => 'cashier@test.com',
                'password' => 'test1234',
                'role' => 'Cashier',
            ],
            [
                'name' => 'Test Inventory',
                'email' => 'inventory@test.com',
                'password' => 'test1234',
                'role' => 'Inventory Manager',
            ],
        ];

        foreach ($users as $data) {
            $user = User::query()->firstOrCreate(
                ['email' => $data['email']],
                [
                    'pharmacy_id' => 1,
                    'name' => $data['name'],
                    'password' => $data['password'],
                ]
            );

            $roleId = Role::query()->where('name', $data['role'])->value('id');
            if ($roleId) {
                $user->roles()->syncWithoutDetaching([$roleId]);
            }
        }
    }
}