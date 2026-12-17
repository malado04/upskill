<?php

namespace Database\Seeders;

use App\Models\EducationLevel;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Niveaux du préscolaire à l'université, plus la formation professionnelle.
 */
class LevelSeeder extends Seeder
{
    public const LEVELS = [
        ['Préscolaire', '3 à 5 ans', '#F2C46D'],
        ['Primaire', '6 à 11 ans', '#A9D27C'],
        ['Collège', '12 à 15 ans', '#9DB8E6'],
        ['Lycée', '16 à 18 ans', '#B9A6DB'],
        ['Université', '18 ans et plus', '#E9A08A'],
        ['Formation professionnelle', 'Adultes', '#8FC7AE'],
    ];

    public function run(): void
    {
        foreach (self::LEVELS as $i => [$name, $ages, $color]) {
            EducationLevel::create(['name' => $name, 'slug' => Str::slug($name), 'ages' => $ages, 'color' => $color, 'position' => $i + 1]);
        }
    }
}
