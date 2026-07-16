<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

final readonly class ExpertSelectedSubCategory implements ValidationRule
{
    public function __construct(private int $expertId) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_numeric($value)) {
            return;
        }

        $isSelected = DB::table('expert_skills')
            ->join('skills', 'expert_skills.skill_id', '=', 'skills.id')
            ->where('expert_skills.expert_id', $this->expertId)
            ->where('skills.sub_category_id', (int) $value)
            ->exists();

        if (! $isSelected) {
            $fail('Pilih subkategori layanan yang sesuai dengan keahlian Anda.');
        }
    }
}
