<?php

declare(strict_types=1);

namespace App\Actions\Experts;

use App\Models\Expert;

final readonly class UpdateSkillsAction
{
    /**
     * Sync expert skills.
     *
     * @param array{skill_ids: array<int, int>} $data
     */
    public function handle(array $data, Expert $expert): void
    {
        $expert->skills()->sync($data['skill_ids']);
    }
}
