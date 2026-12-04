<?php

namespace Database\Seeders;

use App\Services\Attendance\RosterImportMappingService;
use Illuminate\Database\Seeder;

class RosterImportSettingsSeeder extends Seeder
{
    public function run(): void
    {
        $count = (new RosterImportMappingService)->seedKeetaDefaults();

        if ($this->command) {
            $this->command->info("Seeded roster import settings for {$count} Keeta project(s).");
        }
    }
}
