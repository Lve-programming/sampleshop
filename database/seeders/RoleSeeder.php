<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Role;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'name' => 'admin',
                'title' => 'مدیر',
            ],
            [
                'name' => 'customer',
                'title' => 'مشتری',
            ],
            [
                'name' => 'operator',
                'title' => 'اپراتور',
            ],
            [
                'name' => 'warehouse',
                'title' => 'انباردار',
            ],
        ];

        foreach ($roles as $role) {
            Role::firstOrCreate(
                ['name' => $role['name']],
                ['title' => $role['title']]
            );
        }
    }
}
