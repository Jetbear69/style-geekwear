<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $table = 'settings';

    protected $fillable = [
        'config_key',
        'config_value',
        'description',
    ];

    /**
     * Get a setting value by key
     */
    public static function get(string $key, $default = null)
    {
        $setting = self::where('config_key', $key)->first();
        return $setting ? $setting->config_value : $default;
    }

    /**
     * Set a setting value
     */
    public static function set(string $key, $value, ?string $description = null): void
    {
        self::updateOrCreate(
            ['config_key' => $key],
            [
                'config_value' => $value,
                'description' => $description,
            ]
        );
    }
}
