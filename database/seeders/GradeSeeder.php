<?php

namespace Database\Seeders;

use App\Models\Grade;
use Illuminate\Database\Seeder;

class GradeSeeder extends Seeder
{
    public function run(): void
    {
        $grades = [
            [1, '1ère année primaire', 'الأولى ابتدائي', 'primary'],
            [2, '2ème année primaire', 'الثانية ابتدائي', 'primary'],
            [3, '3ème année primaire', 'الثالثة ابتدائي', 'primary'],
            [4, '4ème année primaire', 'الرابعة ابتدائي', 'primary'],
            [5, '5ème année primaire', 'الخامسة ابتدائي', 'primary'],
            [6, '6ème année primaire', 'السادسة ابتدائي', 'primary'],

            [7, '1ère année collège', 'الأولى إعدادي', 'middle'],
            [8, '2ème année collège', 'الثانية إعدادي', 'middle'],
            [9, '3ème année collège', 'الثالثة إعدادي', 'middle'],

            [10, 'Tronc commun', 'الجذع المشترك', 'high'],
            [11, '1ère Baccalauréat', 'الأولى بكالوريا', 'high'],
            [12, '2ème Baccalauréat', 'الثانية بكالوريا', 'high'],
        ];

        foreach ($grades as $grade) {
            Grade::upsert(
                [
                    [
                        'grade_number' => $grade[0],
                        'name_fr' => $grade[1],
                        'name_ar' => $grade[2],
                        'stage' => $grade[3],
                        'slug' => 'grade-' . $grade[0],
                    ]
                ],
                ['grade_number'],
                ['name_fr', 'name_ar', 'stage', 'slug']
            );
        }
    }
}
