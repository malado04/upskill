<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Cycle;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Cycles et classes du système éducatif sénégalais, du préscolaire à l'université,
 * plus la formation professionnelle (catalogue historique de la Mairie).
 */
class SchoolSeeder extends Seeder
{
    public const CYCLES = [
        ['Préscolaire', 'Maternelle', '3 à 5 ans', '#F2C46D', ['Petite section', 'Moyenne section', 'Grande section']],
        ['Élémentaire', 'Primaire', '6 à 11 ans', '#A9D27C', ['CI', 'CP', 'CE1', 'CE2', 'CM1', 'CM2']],
        ['Moyen', 'Collège', '12 à 15 ans', '#9DB8E6', ['6e', '5e', '4e', '3e']],
        ['Secondaire', 'Lycée', '16 à 18 ans', '#B9A6DB', ['Seconde', 'Première', 'Terminale']],
        ['Supérieur', 'Université', '18 ans et plus', '#E9A08A', ['Licence 1', 'Licence 2', 'Licence 3', 'Master 1', 'Master 2']],
        ['Formation professionnelle', 'Métiers et compétences', 'Adultes', '#8FC7AE', []],
    ];

    public function run(): void
    {
        foreach (self::CYCLES as $i => [$name, $short, $ages, $color, $grades]) {
            $cycle = Cycle::create([
                'name' => $name,
                'slug' => Str::slug($name),
                'short' => $short,
                'ages' => $ages,
                'color' => $color,
                'position' => $i + 1,
            ]);

            foreach ($grades as $g => $grade) {
                $cycle->grades()->create(['name' => $grade, 'slug' => Str::slug($grade), 'position' => $g + 1]);
            }
        }

        $start = now()->month >= 10 ? now()->year : now()->year - 1;
        AcademicYear::create([
            'name' => $start.'-'.($start + 1),
            'starts_on' => "{$start}-10-01",
            'ends_on' => ($start + 1).'-07-31',
            'is_current' => true,
        ]);
    }
}
