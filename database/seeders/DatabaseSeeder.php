<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(SimpajakdaSeeder::class);

        $adminRole = Role::query()->where('kode_role', 'ADMIN')->firstOrFail();

        User::query()->updateOrCreate(
            ['email' => 'admin@simpajakda.test'],
            [
                'role_id' => $adminRole->id,
                'name' => 'Admin SIM-PAJAKDA',
                'password' => Hash::make('password'),
                'status' => 'AKTIF',
            ],
        );
    }
}
