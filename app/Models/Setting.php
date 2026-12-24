<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Réglages modifiables par l'administrateur, qui remplacent les valeurs du .env.
 * Les clés et secrets (API, base de données) restent dans le .env, jamais ici.
 */
class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    /** Réglages proposés dans l'administration, avec leur type. */
    public const FIELDS = [
        'contact_address' => 'text',
        'contact_phone' => 'text',
        'contact_email' => 'text',
        'banner' => 'text',
        'registration_open' => 'bool',
        'whatsapp_country' => 'text',
        'ai_enabled' => 'bool',
        'ai_monthly_budget_usd' => 'number',
        'legal_conditions' => 'longtext',
        'legal_confidentialite' => 'longtext',
        'legal_cookies' => 'longtext',
    ];

    /** @return array<string, string|null> */
    public static function allValues(): array
    {
        return Cache::rememberForever('lms.settings', function () {
            try {
                return Schema::hasTable('settings') ? self::query()->pluck('value', 'key')->all() : [];
            } catch (\Throwable) {
                return [];
            }
        });
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $value = self::allValues()[$key] ?? null;

        return $value === null || $value === '' ? $default : $value;
    }

    /** @param  array<string, mixed>  $values */
    public static function put(array $values): void
    {
        foreach ($values as $key => $value) {
            self::updateOrCreate(['key' => $key], ['value' => is_bool($value) ? ($value ? '1' : '0') : $value]);
        }
        Cache::forget('lms.settings');
        self::applyToConfig();
    }

    /** Applique les réglages enregistrés par-dessus la configuration (.env). */
    public static function applyToConfig(): void
    {
        $s = self::allValues();
        $map = [
            'contact_address' => 'lms.contact.address',
            'contact_phone' => 'lms.contact.phone',
            'contact_email' => 'lms.contact.email',
            'whatsapp_country' => 'lms.whatsapp_country',
            'ai_monthly_budget_usd' => 'lms.ai.monthly_budget_usd',
        ];
        foreach ($map as $key => $config) {
            if (isset($s[$key]) && $s[$key] !== '') {
                config([$config => $s[$key]]);
            }
        }
        if (isset($s['ai_enabled'])) {
            config(['lms.ai.enabled' => $s['ai_enabled'] === '1']);
        }
    }
}
