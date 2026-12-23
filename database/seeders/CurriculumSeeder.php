<?php

namespace Database\Seeders;

use App\Models\Grade;
use App\Models\Subject;
use App\Models\Specialization;
use Illuminate\Database\Seeder;

class CurriculumSeeder extends Seeder
{
    public function run(): void
    {
        $subjects = [
            ['mathematics', 'Mathématiques', 'الرياضيات'],
            ['arabic', 'Arabe', 'اللغة العربية'],
            ['french', 'Français', 'اللغة الفرنسية'],
            ['english', 'Anglais', 'اللغة الإنجليزية'],
            ['islamic', 'Éducation islamique', 'التربية الإسلامية'],
            ['history-geography', 'Histoire et géographie', 'الاجتماعيات'],
            ['science', 'Éveil scientifique', 'النشاط العلمي'],
            ['physics', 'Physique et chimie', 'الفيزياء والكيمياء'],
            ['svt', 'Sciences de la vie et de la Terre', 'علوم الحياة والأرض'],
            ['philosophy', 'Philosophie', 'الفلسفة'],
            ['computer-science', 'Informatique', 'المعلوميات'],
            ['technology', 'Technologie', 'التكنولوجيا'],
            ['economics', 'Économie', 'الاقتصاد'],
            ['accounting', 'Comptabilité', 'المحاسبة'],
            ['engineering', 'Sciences de l’ingénieur', 'علوم المهندس'],
            ['physical-education', 'Éducation physique', 'التربية البدنية'],
        ];

        foreach ($subjects as [$slug, $fr, $ar]) {
            Subject::updateOrCreate(
                ['slug' => $slug],
                [
                    'name_fr' => $fr,
                    'name_ar' => $ar,
                ]
            );
        }

        // Primary and middle school
        for ($number = 1; $number <= 9; $number++) {
            $grade = Grade::where(
                'grade_number',
                $number
            )->firstOrFail();

            $specialization = Specialization::updateOrCreate(
                [
                    'grade_id' => $grade->id,
                    'slug' => 'general',
                ],
                [
                    'name_fr' => 'Général',
                    'name_ar' => 'عام',
                ]
            );

            $this->attachSubjects($specialization, [
                'mathematics',
                'arabic',
                'french',
            ]);
        }

        // High school specializations
        $specializations = [

            // Tronc commun
            10 => [
                ['science', 'Sciences', 'علوم'],
                ['literature', 'Lettres et sciences humaines', 'آداب وعلوم إنسانية'],
                ['technology', 'Technologies', 'تكنولوجيا'],
            ],

            // 1ère Baccalauréat
            11 => [
                ['experimental-sciences', 'Sciences expérimentales', 'علوم تجريبية'],
                ['mathematical-sciences', 'Sciences mathématiques', 'علوم رياضية'],
                ['economics-management', 'Sciences économiques et gestion', 'علوم اقتصادية وتدبير'],
                ['electrical-technology', 'Sciences et technologies électriques', 'علوم وتكنولوجيات كهربائية'],
                ['mechanical-technology', 'Sciences et technologies mécaniques', 'علوم وتكنولوجيات ميكانيكية'],
                ['literature-humanities', 'Lettres et sciences humaines', 'آداب وعلوم إنسانية'],
            ],

            // 2ème Baccalauréat
            12 => [
                ['physical-sciences', 'Sciences physiques', 'علوم فيزيائية'],
                ['svt', 'Sciences de la vie et de la Terre', 'علوم الحياة والأرض'],
                ['mathematics-a', 'Sciences mathématiques A', 'علوم رياضية أ'],
                ['mathematics-b', 'Sciences mathématiques B', 'علوم رياضية ب'],
                ['agronomic-sciences', 'Sciences agronomiques', 'علوم زراعية'],
                ['economics', 'Sciences économiques', 'علوم اقتصادية'],
                ['accounting-management', 'Sciences de gestion comptable', 'علوم التدبير المحاسباتي'],
                ['electrical-technology', 'Sciences et technologies électriques', 'علوم وتكنولوجيات كهربائية'],
                ['mechanical-technology', 'Sciences et technologies mécaniques', 'علوم وتكنولوجيات ميكانيكية'],
                ['literature', 'Lettres', 'آداب'],
                ['humanities', 'Sciences humaines', 'علوم إنسانية'],
            ],
        ];

        foreach ($specializations as $number => $streams) {
            $grade = Grade::where(
                'grade_number',
                $number
            )->firstOrFail();

            foreach ($streams as [$slug, $fr, $ar]) {
                Specialization::updateOrCreate(
                    [
                        'grade_id' => $grade->id,
                        'slug' => $slug,
                    ],
                    [
                        'name_fr' => $fr,
                        'name_ar' => $ar,
                    ]
                );
            }
        }

        // Example: 2ème Bac Sciences physiques
        $grade = Grade::where(
            'grade_number',
            12
        )->firstOrFail();

        $specialization = Specialization::where(
            'grade_id',
            $grade->id
        )->where(
            'slug',
            'physical-sciences'
        )->firstOrFail();

        $this->attachSubjects($specialization, [
            'mathematics',
            'physics',
            'svt',
            'english',
            'philosophy',
        ]);
    }

    private function attachSubjects(
        Specialization $specialization,
        array $slugs
    ): void {
        $subjectIds = Subject::whereIn(
            'slug',
            $slugs
        )->pluck('id')->all();

        $specialization->subjects()
            ->syncWithoutDetaching($subjectIds);
    }
}
