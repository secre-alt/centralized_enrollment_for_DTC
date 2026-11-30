<?php

namespace App\Support;

use Illuminate\Http\Request;

class PromotionReviewContext
{
    public static function filters(Request $request): array
    {
        $filters = $request->input('candidates', []);
        if (!is_array($filters)) return [];
        return array_filter(array_intersect_key($filters, array_flip([
            'q', 'program_id', 'academic_status', 'year', 'school_year', 'per_page', 'page',
        ])), fn ($value) => is_scalar($value) && strlen((string) $value) <= 200);
    }

    public static function url(Request $request): string
    {
        return route('registrar.students.index', self::filters($request) + ['type' => 'students', 'promotion_eligible' => 1]);
    }
}
