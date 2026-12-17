<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cycle extends Model
{
    protected $fillable = ['name', 'slug', 'short', 'ages', 'color', 'position'];

    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class)->orderBy('position');
    }

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }
}
