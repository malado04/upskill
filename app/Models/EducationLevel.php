<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Niveau d'un cours ou d'un élève : Préscolaire, Primaire, Collège, Lycée,
 * Université, Formation professionnelle.
 */
class EducationLevel extends Model
{
    protected $fillable = ['name', 'slug', 'ages', 'color', 'position'];

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public static function ordered()
    {
        return static::orderBy('position')->get(['id', 'name', 'slug', 'ages', 'color']);
    }
}
