<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            $this->call(RolePermissionSeeder::class);
            $this->call(LmsMasterDataSeeder::class);

            if ($this->shouldSeedDemoData()) {
                $this->call(InitialDemoDataSeeder::class);
                $this->call(LmsJapaneseClassSeeder::class);
                $this->call(LmsAdvancedJapaneseClassSeeder::class);
            }
        }, 3);
    }

    private function shouldSeedDemoData(): bool
    {
        return app()->environment(['local', 'testing']);
    }
}
