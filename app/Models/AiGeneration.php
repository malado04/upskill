<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiGeneration extends Model
{
    protected $fillable = ['user_id', 'mode', 'model', 'input_tokens', 'output_tokens', 'cost_usd'];

    protected function casts(): array
    {
        return ['cost_usd' => 'float'];
    }

    public static function spentThisMonth(): float
    {
        return (float) static::where('created_at', '>=', now()->startOfMonth())->sum('cost_usd');
    }
}
