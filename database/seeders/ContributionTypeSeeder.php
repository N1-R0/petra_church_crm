<?php

namespace Database\Seeders;

use App\Models\ContributionType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ContributionTypeSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('contribution_types')) {
            return;
        }

        foreach (ContributionType::DEFAULT_TYPES as $name) {
            ContributionType::withoutEvents(fn () => ContributionType::updateOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'name' => $name,
                    'description' => "{$name} contributions recorded in Nigerian Naira (NGN).",
                    'is_active' => true,
                ]
            ));
        }
    }
}
