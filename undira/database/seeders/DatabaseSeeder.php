<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Product;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // \App\Models\User::factory(10)->create();

        // \App\Models\User::factory()->create([
        //     'name' => 'Test User',
        //     'email' => 'test@example.com',
        // ]);

       $users = [
            [
                'name' => 'Admin Utama',
                'email' => 'admin@example.com',
                'password' => Hash::make('password123'),

            ],
            [
                'name' => 'Budi Santoso',
                'email' => 'budi@example.com',
                'password' => Hash::make('password123'),
            ],
            [
                'name' => 'Siti Rahma',
                'email' => 'siti@example.com',
                'password' => Hash::make('password123'),
            ],
        ];

        foreach ($users as $user) {
            User::create($user);
        }

        // --- SEEDER UNTUK PRODUCTS ---
        $products = [
            [
                'name' => 'Laptop Lenovo ThinkPad X1',
                'description' => 'Laptop bisnis premium dengan performa tinggi dan desain ringan.',
                'price' => 24500000.00,
            ],
            [
                'name' => 'Monitor LG UltraWide 29"',
                'description' => 'Monitor layar lebar cocok untuk multitasking dan editing video.',
                'price' => 3750000.00,
            ],
            [
                'name' => 'Keyboard Mechanical Keychron K6',
                'description' => 'Keyboard wireless mekanikal dengan switch red dan body aluminium.',
                'price' => 1250000.00,
            ],
        ];

        foreach ($products as $product) {
            Product::create($product);
        }
    }
}
