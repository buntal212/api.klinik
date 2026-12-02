<?php

namespace Database\Seeders;

use App\Models\User;
use Database\Seeders\Master\MasterDaerahSubmenuSeeder;
use Database\Seeders\Master\MasterKepegawaianSeeder;
use Database\Seeders\Master\MasterPoliSubmenuSeeder;
use Database\Seeders\Master\MasterSistemBayarSubmenuSeeder;
use Database\Seeders\Master\MasterSubmenuSeeder;
use Database\Seeders\Pengaturan\AdminMenuSeeder;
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
        $this->call([
            AdminMenuSeeder::class,
            MasterSubmenuSeeder::class,
            MasterPoliSubmenuSeeder::class,
            MasterSistemBayarSubmenuSeeder::class,
            MasterDaerahSubmenuSeeder::class,
            MasterKepegawaianSeeder::class,
        ]);

        User::query()
            ->where('email', 'sasa@udumbara-informatika.local')
            ->update(['username' => 'sa']);

        User::query()->updateOrCreate(['username' => 'sa'], [
            'name' => 'Sasa',
            'email' => 'sasa@udumbara-informatika.local',
            'email_verified_at' => now(),
            'password' => Hash::make('sasa0102'),
        ]);
    }
}
