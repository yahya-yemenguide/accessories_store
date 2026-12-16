<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Reference data only: never create an administrator from a seeder.
        $this->call(DarAlKurdiFoundationSeeder::class);
    }
}
