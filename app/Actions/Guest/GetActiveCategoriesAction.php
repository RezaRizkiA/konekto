<?php

declare(strict_types=1);

namespace App\Actions\Guest;

use App\Models\Category;
use Illuminate\Support\Collection;

final class GetActiveCategoriesAction
{
    /**
     * @return Collection<int, array{id: int, name: string, slug: string, icon: string|null}>
     */
    public function execute(): Collection
    {
        return Category::query()
            ->active()
            ->ordered()
            ->select(['id', 'name', 'slug', 'icon'])
            ->get();
    }
}
