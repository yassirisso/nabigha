<?php

namespace Database\Seeders;

use App\Models\Semester;
use Illuminate\Database\Seeder;

class SemesterSeeder extends Seeder
{
    public function run(): void
    {
        Semester::updateOrCreate(
            ['number' => 1],
            [
                'name_fr' => 'Semestre 1',
                'name_ar' => 'الدورة الأولى',
            ]
        );

        Semester::updateOrCreate(
            ['number' => 2],
            [
                'name_fr' => 'Semestre 2',
                'name_ar' => 'الدورة الثانية',
            ]
        );
    }
}
