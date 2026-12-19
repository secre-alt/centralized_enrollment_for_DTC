<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    public const ACADEMIC_KEYS = ['current_school_year', 'current_semester', 'enrollment_open', 'semester_starts_on', 'semester_ends_on', 'registrar_name'];

    public static function academicSettings(bool $lock = false): array
    {
        $query = static::whereIn('key', self::ACADEMIC_KEYS)->orderBy('key');
        if ($lock) {
            // Hold one current snapshot until the term-sensitive write commits.
            $query->sharedLock();
        }

        return $query->pluck('value', 'key')->all();
    }

    /**
     * Get a setting value by key, with an optional default.
     *
     * Usage: Setting::get('institution_name', 'DTC')
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $setting = static::where('key', $key)->first();

        return $setting ? $setting->value : $default;
    }

    /**
     * Set (upsert) a single setting value by key.
     *
     * Usage: Setting::set('maintenance_mode', '1')
     */
    public static function set(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }
}
