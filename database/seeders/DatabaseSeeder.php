<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Populează baza de date: conturi de test, apoi catalogul magazinului.
     */
    public function run(): void
    {
        User::factory()->admin()->create([
            'name' => 'Administrator',
            'email' => 'admin@magazin.md',
            'phone' => '069000000',
        ]);

        User::factory()->create([
            'name' => 'Ion Popescu',
            'email' => 'client@magazin.md',
            'phone' => '069123456',
        ]);

        $this->call([
            CategorySeeder::class,
            BrandSeeder::class,
            DeviceModelSeeder::class,
            ProductSeeder::class,
        ]);
    }
}
